<?php

namespace App\Services;

use App\Models\PosItem;
use App\Models\StoreItem;
use App\Models\StoreMovement;
use Illuminate\Support\Facades\DB;

class KitchenStockService
{
    /**
     * Convert quantity between compatible kitchen units (e.g. gm <-> Kg, ml <-> Liters).
     */
    public static function convertUnit(float $qty, ?string $fromUnit, ?string $toUnit): float
    {
        $from = strtolower(trim((string) $fromUnit));
        $to = strtolower(trim((string) $toUnit));

        if ($from === '' || $to === '' || $from === $to) {
            return $qty;
        }

        $grams = ['gm', 'g', 'gram', 'grams'];
        $kgs = ['kg', 'kgs', 'kilogram', 'kilograms'];
        $mls = ['ml', 'milliliter', 'milliliters'];
        $liters = ['l', 'liter', 'liters', 'litre', 'litres'];

        if (in_array($from, $grams, true) && in_array($to, $kgs, true)) {
            return $qty / 1000.0;
        }
        if (in_array($from, $kgs, true) && in_array($to, $grams, true)) {
            return $qty * 1000.0;
        }
        if (in_array($from, $mls, true) && in_array($to, $liters, true)) {
            return $qty / 1000.0;
        }
        if (in_array($from, $liters, true) && in_array($to, $mls, true)) {
            return $qty * 1000.0;
        }

        return $qty;
    }

    /**
     * Recalculate available_plates & status for a PosItem from its linked StoreItem ingredients.
     */
    public static function recalculateDishPlates(PosItem $dish): PosItem
    {
        $dish->load('ingredients.storeItem');

        if ($dish->ingredients->isNotEmpty()) {
            $minPlates = null;
            $limitingIngredient = null;

            foreach ($dish->ingredients as $recipe) {
                $st = $recipe->storeItem;
                $perPlate = (float) $recipe->quantity_per_plate;
                if (!$st || $perPlate <= 0) {
                    continue;
                }

                $availableInRecipeUnit = self::convertUnit((float) $st->current_stock, $st->unit, $recipe->unit ?: $st->unit);
                $plates = (int) floor(($availableInRecipeUnit + 1e-9) / $perPlate);

                if ($minPlates === null || $plates < $minPlates) {
                    $minPlates = $plates;
                    $limitingIngredient = $recipe;
                }
            }

            if ($minPlates !== null) {
                $dish->available_plates = max(0, $minPlates);
                if ($limitingIngredient && $limitingIngredient->storeItem) {
                    $dish->ingredient_name = $limitingIngredient->storeItem->name;
                    $dish->raw_stock_qty = round((float) $limitingIngredient->storeItem->current_stock, 3);
                    $dish->raw_stock_unit = $limitingIngredient->storeItem->unit;
                    $dish->per_plate_qty = (float) $limitingIngredient->quantity_per_plate;
                    $dish->per_plate_unit = $limitingIngredient->unit ?: $limitingIngredient->storeItem->unit;
                }
            }
        } elseif ($dish->ingredient_name && (float) $dish->per_plate_qty > 0) {
            $availableInRecipeUnit = self::convertUnit((float) $dish->raw_stock_qty, $dish->raw_stock_unit, $dish->per_plate_unit);
            $dish->available_plates = max(0, (int) floor(($availableInRecipeUnit + 1e-9) / (float) $dish->per_plate_qty));
        }

        if ($dish->available_plates <= 0) {
            $dish->status = 'Out of Stock';
        } elseif ($dish->status === 'Out of Stock') {
            $dish->status = 'Active';
        }

        $dish->save();
        return $dish;
    }

    /**
     * Recalculate all PosItems that use a given StoreItem.
     */
    public static function recalculateDishesForStoreItem(int $storeItemId): void
    {
        $dishIds = DB::table('pos_item_ingredients')
            ->where('store_item_id', $storeItemId)
            ->pluck('pos_item_id')
            ->unique();

        foreach ($dishIds as $dishId) {
            $dish = PosItem::lockForUpdate()->find($dishId);
            if ($dish) {
                self::recalculateDishPlates($dish);
            }
        }
    }

    /**
     * Deduct raw kitchen ingredients when a POS dish is ordered / settled.
     */
    public static function deductStockForOrderItem(
        PosItem $posDish,
        int $platesOrdered,
        string $orderNumber,
        string $performedBy = 'POS Auto Kitchen Deduction'
    ): void {
        if ($platesOrdered <= 0) {
            return;
        }

        $posDish->load('ingredients.storeItem', 'storeItem');

        if ($posDish->ingredients && $posDish->ingredients->isNotEmpty()) {
            $platesBefore = (int) $posDish->available_plates;

            foreach ($posDish->ingredients as $recipe) {
                $stItem = $recipe->storeItem;
                if (!$stItem || (float) $recipe->quantity_per_plate <= 0) {
                    continue;
                }

                $stLocked = StoreItem::lockForUpdate()->find($stItem->id);
                if (!$stLocked) {
                    continue;
                }

                $stockBefore = (float) $stLocked->current_stock;
                $rawUsedInRecipeUnit = (float) $recipe->quantity_per_plate * $platesOrdered;
                $deductQty = round(self::convertUnit($rawUsedInRecipeUnit, $recipe->unit ?: $stLocked->unit, $stLocked->unit), 3);
                $stockAfter = max(0, round($stockBefore - $deductQty, 3));

                $stLocked->current_stock = $stockAfter;
                if ($stockAfter <= 0) {
                    $stLocked->status = 'Out of Stock';
                } elseif ($stockAfter <= (float) $stLocked->min_threshold) {
                    $stLocked->status = 'Low Stock Alert';
                } else {
                    $stLocked->status = 'Optimal';
                }
                $stLocked->save();

                StoreMovement::create([
                    'store_item_id' => $stLocked->id,
                    'pos_item_id' => $posDish->id,
                    'type' => 'OUT',
                    'quantity' => $deductQty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'reference_no' => $orderNumber,
                    'issued_to_department' => 'Kitchen Food Production',
                    'remarks' => "Order #{$orderNumber}: {$platesOrdered}x '{$posDish->name}' - Deducted {$deductQty} {$stLocked->unit} {$stLocked->name} (Bal: {$stockAfter} {$stLocked->unit})",
                    'performed_by' => $performedBy,
                ]);

                // Recalculate available_plates for ALL dishes sharing this raw material
                self::recalculateDishesForStoreItem($stLocked->id);
            }

            $posDish->refresh();
            StoreMovement::create([
                'pos_item_id' => $posDish->id,
                'type' => 'OUT',
                'quantity' => $platesOrdered,
                'stock_before' => $platesBefore,
                'stock_after' => $posDish->available_plates,
                'reference_no' => $orderNumber,
                'issued_to_department' => 'Restaurant Dining / Room Service',
                'remarks' => "Order #{$orderNumber}: {$posDish->name} ({$platesOrdered} plates. Remaining: {$posDish->available_plates} plates)",
                'performed_by' => $performedBy,
            ]);
            return;
        }

        // Legacy fallback (no PosItemIngredient linked)
        $platesBefore = (int) $posDish->available_plates;
        $platesAfter = max(0, $platesBefore - $platesOrdered);
        $posDish->available_plates = $platesAfter;
        if ($platesAfter <= 0) {
            $posDish->status = 'Out of Stock';
        }
        if ($posDish->ingredient_name && (float) $posDish->per_plate_qty > 0) {
            $rawUsed = self::convertUnit(
                (float) $posDish->per_plate_qty * $platesOrdered,
                $posDish->per_plate_unit,
                $posDish->raw_stock_unit
            );
            $posDish->raw_stock_qty = max(0, round((float) $posDish->raw_stock_qty - $rawUsed, 3));
        }
        $posDish->save();

        StoreMovement::create([
            'pos_item_id' => $posDish->id,
            'type' => 'OUT',
            'quantity' => $platesOrdered,
            'stock_before' => $platesBefore,
            'stock_after' => $platesAfter,
            'reference_no' => $orderNumber,
            'issued_to_department' => 'Restaurant Dining / Room Service',
            'remarks' => "Order #{$orderNumber}: {$posDish->name} ({$platesOrdered} plates. Remaining: {$platesAfter} plates)",
            'performed_by' => $performedBy,
        ]);
    }

    /**
     * Restore raw kitchen ingredients when a KOT item is cancelled.
     */
    public static function restoreStockForOrderItem(
        PosItem $posDish,
        int $platesCancelled,
        string $orderNumber,
        string $performedBy = 'POS Cashier'
    ): void {
        if ($platesCancelled <= 0) {
            return;
        }

        $posDish->load('ingredients.storeItem', 'storeItem');

        if ($posDish->ingredients && $posDish->ingredients->isNotEmpty()) {
            $platesBefore = (int) $posDish->available_plates;

            foreach ($posDish->ingredients as $recipe) {
                $stItem = $recipe->storeItem;
                if (!$stItem || (float) $recipe->quantity_per_plate <= 0) {
                    continue;
                }

                $stLocked = StoreItem::lockForUpdate()->find($stItem->id);
                if (!$stLocked) {
                    continue;
                }

                $stockBefore = (float) $stLocked->current_stock;
                $rawRestoredInRecipeUnit = (float) $recipe->quantity_per_plate * $platesCancelled;
                $restoreQty = round(self::convertUnit($rawRestoredInRecipeUnit, $recipe->unit ?: $stLocked->unit, $stLocked->unit), 3);
                $stockAfter = round($stockBefore + $restoreQty, 3);

                $stLocked->current_stock = $stockAfter;
                if ($stockAfter <= 0) {
                    $stLocked->status = 'Out of Stock';
                } elseif ($stockAfter <= (float) $stLocked->min_threshold) {
                    $stLocked->status = 'Low Stock Alert';
                } else {
                    $stLocked->status = 'Optimal';
                }
                $stLocked->save();

                StoreMovement::create([
                    'store_item_id' => $stLocked->id,
                    'pos_item_id' => $posDish->id,
                    'type' => 'IN',
                    'quantity' => $restoreQty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'reference_no' => $orderNumber,
                    'issued_to_department' => 'Kitchen Return (KOT Item Cancelled)',
                    'remarks' => "Cancelled {$platesCancelled}x '{$posDish->name}' (#{$orderNumber}) - Restored {$restoreQty} {$stLocked->unit} {$stLocked->name}",
                    'performed_by' => $performedBy,
                ]);

                self::recalculateDishesForStoreItem($stLocked->id);
            }

            $posDish->refresh();
            StoreMovement::create([
                'pos_item_id' => $posDish->id,
                'type' => 'IN',
                'quantity' => $platesCancelled,
                'stock_before' => $platesBefore,
                'stock_after' => $posDish->available_plates,
                'reference_no' => $orderNumber,
                'issued_to_department' => 'Kitchen Return (KOT Item Cancelled)',
                'remarks' => "Cancelled from KOT #{$orderNumber}: {$posDish->name} (+{$platesCancelled} plates returned. Current: {$posDish->available_plates})",
                'performed_by' => $performedBy,
            ]);
            return;
        }

        // Legacy fallback
        $platesBefore = (int) $posDish->available_plates;
        $platesAfter = $platesBefore + $platesCancelled;
        $posDish->available_plates = $platesAfter;
        if ($platesAfter > 0 && $posDish->status === 'Out of Stock') {
            $posDish->status = 'Active';
        }
        if ($posDish->ingredient_name && (float) $posDish->per_plate_qty > 0) {
            $rawRestored = self::convertUnit(
                (float) $posDish->per_plate_qty * $platesCancelled,
                $posDish->per_plate_unit,
                $posDish->raw_stock_unit
            );
            $posDish->raw_stock_qty = round((float) $posDish->raw_stock_qty + $rawRestored, 3);
        }
        $posDish->save();

        StoreMovement::create([
            'pos_item_id' => $posDish->id,
            'type' => 'IN',
            'quantity' => $platesCancelled,
            'stock_before' => $platesBefore,
            'stock_after' => $platesAfter,
            'reference_no' => $orderNumber,
            'issued_to_department' => 'Kitchen Return (KOT Item Cancelled)',
            'remarks' => "Cancelled from KOT #{$orderNumber}: {$posDish->name} (+{$platesCancelled} plates returned. Current: {$platesAfter})",
            'performed_by' => $performedBy,
        ]);
    }
}
