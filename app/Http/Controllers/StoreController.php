<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityLog;
use App\Models\PosItem;
use App\Models\PosItemIngredient;
use App\Models\StoreCategory;
use App\Models\StoreItem;
use App\Models\StoreMovement;
use App\Services\KitchenStockService;
use Illuminate\Support\Facades\DB;

class StoreController extends Controller
{
    /**
     * Display the Restaurant Store, Menu Categories, Raw Materials & Kitchen Stock Manager.
     */
    public function index(Request $request)
    {
        // Auto-sync any legacy PosItems that don't yet have StoreItem / PosItemIngredient links
        $this->ensureLegacyDishesLinkedToRawMaterials();

        $categories = StoreCategory::withCount('posItems')->orderBy('name')->get();
        $rawMaterials = StoreItem::withCount('recipes')->orderBy('name')->get();

        $query = PosItem::with('ingredients.storeItem');

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('stock_status') && $request->stock_status !== 'all') {
            if ($request->stock_status === 'low_stock') {
                $query->whereColumn('available_plates', '<=', 'min_alert_plates')
                      ->where('available_plates', '>', 0);
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('available_plates', '<=', 0);
            } elseif ($request->stock_status === 'optimal') {
                $query->whereColumn('available_plates', '>', 'min_alert_plates');
            }
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%")
                  ->orWhere('ingredient_name', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhereHas('ingredients.storeItem', function ($sq) use ($s) {
                      $sq->where('name', 'like', "%{$s}%");
                  });
            });
        }

        $items = $query->orderBy('category')->orderBy('name')->get();

        $totalMenusCount = $categories->count();
        $totalItemsCount = PosItem::count();
        $totalRawCount = $rawMaterials->count();
        $totalPlatesAvailable = PosItem::sum('available_plates');
        $lowStockCount = PosItem::whereColumn('available_plates', '<=', 'min_alert_plates')
            ->where('available_plates', '>', 0)
            ->count();
        $outOfStockCount = PosItem::where('available_plates', '<=', 0)->count();
        $totalValuation = PosItem::select(DB::raw('SUM(price * available_plates) as total_val'))->value('total_val') ?? 0;
        $todayInwardCount = StoreMovement::where('type', 'IN')->whereDate('created_at', today())->count();

        $movements = StoreMovement::with(['posItem', 'storeItem'])->latest()->take(30)->get();

        return view('stores.index', compact(
            'categories',
            'rawMaterials',
            'items',
            'totalMenusCount',
            'totalItemsCount',
            'totalRawCount',
            'totalPlatesAvailable',
            'lowStockCount',
            'outOfStockCount',
            'totalValuation',
            'todayInwardCount',
            'movements'
        ));
    }

    /**
     * One-time safe sync for legacy PosItems without PosItemIngredient rows.
     */
    private function ensureLegacyDishesLinkedToRawMaterials(): void
    {
        $unlinked = PosItem::doesntHave('ingredients')
            ->whereNotNull('ingredient_name')
            ->where('ingredient_name', '!=', '')
            ->get();

        foreach ($unlinked as $dish) {
            $rawName = trim((string) $dish->ingredient_name);
            $rawUnit = $dish->raw_stock_unit ?: 'Kg';
            $stItem = StoreItem::whereRaw('LOWER(name) = ?', [strtolower($rawName)])->first();

            if (!$stItem) {
                $qty = (float) ($dish->raw_stock_qty ?? 0);
                $stItem = StoreItem::create([
                    'sku' => 'RAW-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rawName), 0, 5)) . '-' . $dish->id,
                    'name' => $rawName,
                    'unit' => $rawUnit,
                    'current_stock' => $qty,
                    'min_threshold' => 2,
                    'status' => $qty <= 0 ? 'Out of Stock' : ($qty <= 2 ? 'Low Stock Alert' : 'Optimal'),
                ]);
            }

            if ((float) $dish->per_plate_qty > 0) {
                PosItemIngredient::create([
                    'pos_item_id' => $dish->id,
                    'store_item_id' => $stItem->id,
                    'quantity_per_plate' => (float) $dish->per_plate_qty,
                    'unit' => $dish->per_plate_unit ?: 'gm',
                ]);
                KitchenStockService::recalculateDishPlates($dish);
            }
        }
    }

    // =========================================================================
    // DEDICATED PAGES (No Modals)
    // =========================================================================

    public function createCategoryPage()
    {
        return view('stores.category-form', ['category' => null]);
    }

    public function editCategoryPage(StoreCategory $category)
    {
        return view('stores.category-form', compact('category'));
    }

    public function createItemPage()
    {
        $categories = StoreCategory::orderBy('name')->get();
        $rawMaterials = StoreItem::orderBy('name')->get();
        return view('stores.item-form', ['item' => null, 'categories' => $categories, 'rawMaterials' => $rawMaterials]);
    }

    public function editItemPage(PosItem $item)
    {
        $item->load('ingredients.storeItem');
        $categories = StoreCategory::orderBy('name')->get();
        $rawMaterials = StoreItem::orderBy('name')->get();
        return view('stores.item-form', compact('item', 'categories', 'rawMaterials'));
    }

    public function rawMaterialsIndex(Request $request)
    {
        $this->ensureLegacyDishesLinkedToRawMaterials();

        $query = StoreItem::withCount('recipes');

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'low_stock') {
                $query->whereColumn('current_stock', '<=', 'min_threshold')->where('current_stock', '>', 0);
            } elseif ($request->status === 'out_of_stock') {
                $query->where('current_stock', '<=', 0);
            } elseif ($request->status === 'optimal') {
                $query->whereColumn('current_stock', '>', 'min_threshold');
            }
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('sku', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        $rawMaterials = $query->orderBy('name')->get();
        $totalCount = StoreItem::count();
        $lowCount = StoreItem::whereColumn('current_stock', '<=', 'min_threshold')->where('current_stock', '>', 0)->count();
        $outCount = StoreItem::where('current_stock', '<=', 0)->count();

        return view('stores.raw-index', compact('rawMaterials', 'totalCount', 'lowCount', 'outCount'));
    }

    public function createRawMaterialPage()
    {
        return view('stores.raw-form', ['rawMaterial' => null]);
    }

    public function editRawMaterialPage(StoreItem $rawMaterial)
    {
        return view('stores.raw-form', compact('rawMaterial'));
    }

    public function inwardPage(Request $request)
    {
        $rawMaterials = StoreItem::orderBy('name')->get();
        $selectedRawId = $request->query('raw_id');
        return view('stores.inward', compact('rawMaterials', 'selectedRawId'));
    }

    // =========================================================================
    // CATEGORY CRUD
    // =========================================================================

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:store_categories,name',
            'code' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:500',
        ]);

        $cat = StoreCategory::create($validated);

        ActivityLog::record('Store', 'category_created', "Store menu category '{$cat->name}' created.", $cat->name, $cat, null, $cat->only(['name', 'code', 'description']));

        return response()->json([
            'success' => true,
            'message' => "Menu category '{$cat->name}' created successfully.",
            'category' => $cat,
        ]);
    }

    public function updateCategory(Request $request, StoreCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:store_categories,name,' . $category->id,
            'code' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:Active,Inactive',
        ]);

        $oldVals = $category->only(['name', 'code', 'description', 'status']);
        $oldName = $category->name;
        $category->update($validated);

        if ($oldName !== $validated['name']) {
            PosItem::where('category', $oldName)->update(['category' => $validated['name']]);
        }

        ActivityLog::record('Store', 'category_updated', "Store menu category '{$oldName}' updated.", $category->name, $category, $oldVals, $category->only(['name', 'code', 'description', 'status']));

        return response()->json([
            'success' => true,
            'message' => "Menu category '{$category->name}' updated.",
            'category' => $category,
        ]);
    }

    public function deleteCategory(StoreCategory $category)
    {
        $count = PosItem::where('category', $category->name)->count();
        if ($count > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete '{$category->name}' because it still contains {$count} food dishes.",
            ], 422);
        }

        $oldVals = $category->only(['id', 'name', 'code', 'description', 'status']);
        $name = $category->name;
        $category->delete();

        ActivityLog::record('Store', 'category_deleted', "Store menu category '{$name}' deleted.", $name, null, $oldVals, null);

        return response()->json([
            'success' => true,
            'message' => "Menu category '{$name}' deleted.",
        ]);
    }

    // =========================================================================
    // FOOD ITEM + MULTI-INGREDIENT RECIPE CRUD
    // =========================================================================

    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'category' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'emoji' => 'nullable|string|max:10',
            'description' => 'nullable|string|max:500',
            'min_alert_plates' => 'required|integer|min:1',
            'ingredients' => 'required|array|min:1',
            'ingredients.*.store_item_id' => 'required|exists:store_items,id',
            'ingredients.*.quantity_per_plate' => 'required|numeric|min:0.001',
            'ingredients.*.unit' => 'required|string|max:30',
        ]);

        return DB::transaction(function () use ($validated) {
            $item = PosItem::create([
                'name' => $validated['name'],
                'code' => $validated['code'] ?? null,
                'category' => $validated['category'],
                'price' => $validated['price'],
                'emoji' => $validated['emoji'] ?? '',
                'description' => $validated['description'] ?? null,
                'min_alert_plates' => $validated['min_alert_plates'],
                'available_plates' => 0,
                'status' => 'Active',
            ]);

            foreach ($validated['ingredients'] as $ing) {
                PosItemIngredient::create([
                    'pos_item_id' => $item->id,
                    'store_item_id' => $ing['store_item_id'],
                    'quantity_per_plate' => $ing['quantity_per_plate'],
                    'unit' => $ing['unit'],
                ]);
            }

            KitchenStockService::recalculateDishPlates($item);

            ActivityLog::record('Store', 'dish_created', "Store food dish '{$item->name}' created.", $item->code ?: $item->name, $item, null, [
                'name' => $item->name,
                'category' => $item->category,
                'price' => $item->price,
                'available_plates' => $item->available_plates,
                'ingredients_count' => count($validated['ingredients']),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Food dish '{$item->name}' added! Ready plates calculated from raw stock: {$item->available_plates} plates.",
                'item' => $item,
            ]);
        });
    }

    public function getItemDetails(PosItem $item)
    {
        $item->load('ingredients.storeItem');
        $movements = StoreMovement::where('pos_item_id', $item->id)->latest()->take(10)->get();
        return response()->json([
            'success' => true,
            'item' => $item,
            'movements' => $movements,
        ]);
    }

    public function updateItem(Request $request, PosItem $item)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'category' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'emoji' => 'nullable|string|max:10',
            'description' => 'nullable|string|max:500',
            'min_alert_plates' => 'required|integer|min:1',
            'status' => 'required|in:Active,Inactive,Out of Stock',
            'ingredients' => 'required|array|min:1',
            'ingredients.*.store_item_id' => 'required|exists:store_items,id',
            'ingredients.*.quantity_per_plate' => 'required|numeric|min:0.001',
            'ingredients.*.unit' => 'required|string|max:30',
        ]);

        return DB::transaction(function () use ($validated, $item) {
            $oldVals = [
                'name' => $item->name,
                'code' => $item->code,
                'category' => $item->category,
                'price' => $item->price,
                'min_alert_plates' => $item->min_alert_plates,
                'status' => $item->status,
                'available_plates' => $item->available_plates,
            ];
            $item->update([
                'name' => $validated['name'],
                'code' => $validated['code'] ?? null,
                'category' => $validated['category'],
                'price' => $validated['price'],
                'emoji' => $validated['emoji'] ?? '',
                'description' => $validated['description'] ?? null,
                'min_alert_plates' => $validated['min_alert_plates'],
                'status' => $validated['status'],
            ]);

            PosItemIngredient::where('pos_item_id', $item->id)->delete();
            foreach ($validated['ingredients'] as $ing) {
                PosItemIngredient::create([
                    'pos_item_id' => $item->id,
                    'store_item_id' => $ing['store_item_id'],
                    'quantity_per_plate' => $ing['quantity_per_plate'],
                    'unit' => $ing['unit'],
                ]);
            }

            KitchenStockService::recalculateDishPlates($item);

            ActivityLog::record('Store', 'dish_updated', "Store food dish '{$item->name}' updated.", $item->code ?: $item->name, $item, $oldVals, [
                'name' => $item->name,
                'code' => $item->code,
                'category' => $item->category,
                'price' => $item->price,
                'min_alert_plates' => $item->min_alert_plates,
                'status' => $item->status,
                'available_plates' => $item->available_plates,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Food dish '{$item->name}' updated! Available: {$item->available_plates} plates.",
                'item' => $item,
            ]);
        });
    }

    public function deleteItem(PosItem $item)
    {
        $oldVals = $item->only(['id', 'name', 'code', 'category', 'price', 'available_plates', 'status']);
        $name = $item->name;
        PosItemIngredient::where('pos_item_id', $item->id)->delete();
        $item->delete();

        ActivityLog::record('Store', 'dish_deleted', "Store food dish '{$name}' deleted.", $name, null, $oldVals, null);

        return response()->json([
            'success' => true,
            'message' => "Item '{$name}' deleted from Restaurant Store.",
        ]);
    }

    // =========================================================================
    // RAW MATERIALS & INWARD STOCK (Pure Raw Stock — No per-plate calc here)
    // =========================================================================

    public function storeRawMaterial(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:store_items,name',
            'unit' => 'required|string|max:30',
            'current_stock' => 'required|numeric|min:0',
            'min_threshold' => 'required|numeric|min:0',
            'unit_cost' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($validated) {
            $qty = (float) $validated['current_stock'];
            $min = (float) $validated['min_threshold'];

            $raw = StoreItem::create([
                'sku' => 'RAW-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $validated['name']), 0, 5)) . '-' . rand(100, 999),
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'current_stock' => $qty,
                'min_threshold' => $min,
                'unit_cost' => $validated['unit_cost'] ?? 0,
                'description' => $validated['description'] ?? null,
                'status' => $qty <= 0 ? 'Out of Stock' : ($qty <= $min ? 'Low Stock Alert' : 'Optimal'),
            ]);

            if ($qty > 0) {
                StoreMovement::create([
                    'store_item_id' => $raw->id,
                    'type' => 'IN',
                    'quantity' => $qty,
                    'stock_before' => 0,
                    'stock_after' => $qty,
                    'reference_no' => 'INIT-' . $raw->sku,
                    'issued_to_department' => 'Restaurant Kitchen Store',
                    'unit_cost' => $validated['unit_cost'] ?? null,
                    'total_cost' => !empty($validated['unit_cost']) ? round($validated['unit_cost'] * $qty, 2) : null,
                    'remarks' => "Opening raw material stock: {$qty} {$raw->unit} of {$raw->name}",
                    'performed_by' => auth()->user()?->name ?: 'Chef / F&B Store Keeper',
                ]);
            }

            ActivityLog::record('Store', 'raw_material_created', "Raw material '{$raw->name}' ({$qty} {$raw->unit}) added.", $raw->sku, $raw, null, [
                'name' => $raw->name,
                'unit' => $raw->unit,
                'current_stock' => $raw->current_stock,
                'min_threshold' => $raw->min_threshold,
                'unit_cost' => $raw->unit_cost,
                'status' => $raw->status,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Raw material '{$raw->name}' ({$qty} {$raw->unit}) added to Kitchen Store.",
                'raw_material' => $raw,
            ]);
        });
    }

    public function updateRawMaterial(Request $request, StoreItem $rawMaterial)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:store_items,name,' . $rawMaterial->id,
            'unit' => 'required|string|max:30',
            'current_stock' => 'required|numeric|min:0',
            'min_threshold' => 'required|numeric|min:0',
            'unit_cost' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($validated, $rawMaterial) {
            $oldVals = $rawMaterial->only(['name', 'unit', 'current_stock', 'min_threshold', 'unit_cost', 'status']);
            $oldStock = (float) $rawMaterial->current_stock;
            $newStock = round((float) $validated['current_stock'], 3);
            $min = (float) $validated['min_threshold'];

            $rawMaterial->update([
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'current_stock' => $newStock,
                'min_threshold' => $min,
                'unit_cost' => $validated['unit_cost'] ?? 0,
                'description' => $validated['description'] ?? null,
                'status' => $newStock <= 0 ? 'Out of Stock' : ($newStock <= $min ? 'Low Stock Alert' : 'Optimal'),
            ]);

            if (abs($newStock - $oldStock) > 0.0001) {
                $diff = round($newStock - $oldStock, 3);
                StoreMovement::create([
                    'store_item_id' => $rawMaterial->id,
                    'type' => $diff >= 0 ? 'IN' : 'OUT',
                    'quantity' => abs($diff),
                    'stock_before' => $oldStock,
                    'stock_after' => $newStock,
                    'reference_no' => 'ADJ-' . date('Ymd-His'),
                    'issued_to_department' => 'Restaurant Kitchen Store',
                    'remarks' => "Manual stock edit for {$rawMaterial->name}: {$oldStock} -> {$newStock} {$rawMaterial->unit}",
                    'performed_by' => auth()->user()?->name ?: 'Store Manager',
                ]);
            }

            KitchenStockService::recalculateDishesForStoreItem($rawMaterial->id);

            ActivityLog::record('Store', 'raw_material_updated', "Raw material '{$rawMaterial->name}' updated (stock: {$oldStock} -> {$newStock} {$rawMaterial->unit}).", $rawMaterial->sku, $rawMaterial, $oldVals, $rawMaterial->only(['name', 'unit', 'current_stock', 'min_threshold', 'unit_cost', 'status']));

            return response()->json([
                'success' => true,
                'message' => "Raw material '{$rawMaterial->name}' updated! Current stock: {$newStock} {$rawMaterial->unit}.",
                'raw_material' => $rawMaterial,
            ]);
        });
    }

    public function deleteRawMaterial(StoreItem $rawMaterial)
    {
        $usedCount = PosItemIngredient::where('store_item_id', $rawMaterial->id)->count();
        if ($usedCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete '{$rawMaterial->name}' because it is used in {$usedCount} menu dish recipe(s).",
            ], 422);
        }

        $oldVals = $rawMaterial->only(['id', 'sku', 'name', 'unit', 'current_stock', 'unit_cost', 'status']);
        $name = $rawMaterial->name;
        $rawMaterial->delete();

        ActivityLog::record('Store', 'raw_material_deleted', "Raw material '{$name}' deleted.", $oldVals['sku'] ?? $name, null, $oldVals, null);

        return response()->json([
            'success' => true,
            'message' => "Raw material '{$name}' deleted.",
        ]);
    }

    public function inwardStock(Request $request)
    {
        $validated = $request->validate([
            'store_item_id' => 'required|exists:store_items,id',
            'inward_raw_qty' => 'required|numeric|min:0.001',
            'purchase_price' => 'nullable|numeric|min:0',
            'vendor_name' => 'nullable|string|max:150',
            'invoice_no' => 'nullable|string|max:100',
            'remarks' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($validated) {
            $raw = StoreItem::lockForUpdate()->findOrFail($validated['store_item_id']);
            $qtyIn = round((float) $validated['inward_raw_qty'], 3);
            $purchasePrice = isset($validated['purchase_price']) && is_numeric($validated['purchase_price']) ? (float) $validated['purchase_price'] : null;

            $stockBefore = (float) $raw->current_stock;
            $stockAfter = round($stockBefore + $qtyIn, 3);

            $raw->current_stock = $stockAfter;
            if ($stockAfter <= 0) {
                $raw->status = 'Out of Stock';
            } elseif ($stockAfter <= (float) $raw->min_threshold) {
                $raw->status = 'Low Stock Alert';
            } else {
                $raw->status = 'Optimal';
            }

            $unitCost = null;
            if ($purchasePrice !== null && $qtyIn > 0) {
                $unitCost = round($purchasePrice / $qtyIn, 2);
                $raw->unit_cost = $unitCost;
            }
            $raw->save();

            // Recalculate available_plates for all dishes using this raw material
            KitchenStockService::recalculateDishesForStoreItem($raw->id);

            $refNo = $validated['invoice_no'] ?: ('INWARD-' . date('Ymd-His'));
            $costInfo = $purchasePrice !== null ? " [Purchase: ₹" . number_format($purchasePrice, 2) . " (₹" . number_format($unitCost ?? 0, 2) . "/{$raw->unit})]" : '';
            $vendorInfo = !empty($validated['vendor_name']) ? " Vendor: {$validated['vendor_name']}." : '';
            $userRemarks = !empty($validated['remarks']) ? " Note: {$validated['remarks']}" : '';

            StoreMovement::create([
                'store_item_id' => $raw->id,
                'type' => 'IN',
                'quantity' => $qtyIn,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reference_no' => $refNo,
                'issued_to_department' => 'Restaurant Kitchen Store',
                'unit_cost' => $unitCost,
                'total_cost' => $purchasePrice,
                'remarks' => "Inward Raw Stock: +{$qtyIn} {$raw->unit} {$raw->name} (New Stock: {$stockAfter} {$raw->unit}).{$costInfo}{$vendorInfo}{$userRemarks}",
                'performed_by' => auth()->user()?->name ?: 'Chef / F&B Store Keeper',
            ]);

            ActivityLog::record('Store', 'stock_inward', "Stock inward +{$qtyIn} {$raw->unit} for '{$raw->name}' (Ref: {$refNo}).", $refNo, $raw, [
                'current_stock' => $stockBefore,
                'unit_cost' => $raw->getOriginal('unit_cost'),
            ], [
                'added_qty' => $qtyIn,
                'current_stock' => $stockAfter,
                'unit_cost' => $raw->unit_cost,
                'purchase_price' => $purchasePrice,
                'vendor_name' => $validated['vendor_name'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Added +{$qtyIn} {$raw->unit} of {$raw->name} (Total: {$stockAfter} {$raw->unit}). Linked menu plates updated automatically.",
                'raw_material' => $raw,
            ]);
        });
    }

    public function issueStock(Request $request)
    {
        $validated = $request->validate([
            'pos_item_id' => 'required|exists:pos_items,id',
            'quantity' => 'required|integer|min:1',
            'remarks' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($validated) {
            $item = PosItem::lockForUpdate()->findOrFail($validated['pos_item_id']);
            $oldPlates = $item->available_plates;
            $ref = 'MANUAL-' . date('Ymd-His');
            KitchenStockService::deductStockForOrderItem(
                $item,
                (int) $validated['quantity'],
                $ref,
                auth()->user()?->name ?: 'Store Manager'
            );
            $fresh = $item->fresh();

            ActivityLog::record('Store', 'stock_issue', "Issued/deducted {$validated['quantity']} plate(s) of '{$item->name}'.", $ref, $item, [
                'available_plates' => $oldPlates,
            ], [
                'issued_qty' => (int) $validated['quantity'],
                'available_plates' => $fresh?->available_plates,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Deducted {$validated['quantity']} plates of '{$item->name}' from kitchen stock.",
                'item' => $fresh,
            ]);
        });
    }
}
