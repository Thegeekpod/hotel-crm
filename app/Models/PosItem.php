<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PosItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'category',
        'price',
        'last_purchase_price',
        'emoji',
        'description',
        'ingredient_name',
        'raw_stock_qty',
        'raw_stock_unit',
        'per_plate_qty',
        'per_plate_unit',
        'available_plates',
        'min_alert_plates',
        'status',
    ];

    /**
     * Compute current plate stock health status
     */
    public function getPlateStatusAttribute()
    {
        if ($this->available_plates <= 0) {
            return 'Out of Stock';
        }
        if ($this->available_plates <= ($this->min_alert_plates ?: 10)) {
            return 'Low Stock Alert';
        }
        return 'Optimal';
    }

    /**
     * Formatted ingredient per plate description
     */
    public function getIngredientDisplayAttribute()
    {
        if ($this->relationLoaded('ingredients') && $this->ingredients && $this->ingredients->isNotEmpty()) {
            $parts = [];
            foreach ($this->ingredients as $recipe) {
                $name = $recipe->storeItem ? trim(preg_replace('/\s*\([^)]*\)/', '', $recipe->storeItem->name)) : 'Ingredient';
                $qty = (float) $recipe->quantity_per_plate;
                $unit = $recipe->unit ?: ($recipe->storeItem ? $recipe->storeItem->unit : '');
                $parts[] = "{$name} ({$qty} {$unit})";
            }
            return implode(', ', $parts);
        }

        if ($this->ingredient_name) {
            $perPlate = (float) $this->per_plate_qty;
            $unit = $this->per_plate_unit ?: 'gm';
            return "{$this->ingredient_name} ({$perPlate} {$unit} / plate)";
        }

        return 'No ingredient configured';
    }

    /**
     * Structured ingredients list with quantities and units for badges
     */
    public function getRecipeIngredientsAttribute()
    {
        if ($this->relationLoaded('ingredients') && $this->ingredients && $this->ingredients->isNotEmpty()) {
            return $this->ingredients->map(function ($recipe) {
                $name = $recipe->storeItem ? trim(preg_replace('/\s*\([^)]*\)/', '', $recipe->storeItem->name)) : 'Ingredient';
                $fullName = $recipe->storeItem ? $recipe->storeItem->name : $name;
                $qty = (float) $recipe->quantity_per_plate;
                $unit = $recipe->unit ?: ($recipe->storeItem ? $recipe->storeItem->unit : '');
                $stock = $recipe->storeItem ? (float)$recipe->storeItem->current_stock : null;
                $stockUnit = $recipe->storeItem ? $recipe->storeItem->unit : '';
                return [
                    'name' => $name,
                    'full_name' => $fullName,
                    'qty' => $qty,
                    'unit' => $unit,
                    'stock' => $stock,
                    'stock_unit' => $stockUnit,
                ];
            });
        }

        if ($this->ingredient_name) {
            return collect([[
                'name' => $this->ingredient_name,
                'full_name' => $this->ingredient_name,
                'qty' => (float) $this->per_plate_qty,
                'unit' => $this->per_plate_unit ?: 'gm',
                'stock' => (float) $this->raw_stock_qty,
                'stock_unit' => $this->raw_stock_unit ?: 'Kg',
            ]]);
        }

        return collect();
    }

    public function orderItems()
    {
        return $this->hasMany(PosOrderItem::class, 'pos_item_id');
    }

    public function ingredients()
    {
        return $this->hasMany(PosItemIngredient::class, 'pos_item_id');
    }

    public function storeItem()
    {
        return $this->hasOne(StoreItem::class, 'pos_item_id');
    }

    /**
     * Compute maximum plates/servings that can be cooked based on store stock
     */
    public function getEstimatedPlatesAttribute()
    {
        // If directly mapped to a store item
        if ($this->storeItem) {
            return $this->storeItem->total_plates;
        }

        // If mapped via recipe ingredients
        if ($this->ingredients->isNotEmpty()) {
            $minPlates = null;
            foreach ($this->ingredients as $recipe) {
                $ing = $recipe->storeItem;
                if (!$ing || $recipe->quantity_per_plate <= 0) continue;
                $possiblePlates = (int) floor($ing->current_stock / $recipe->quantity_per_plate);
                if ($minPlates === null || $possiblePlates < $minPlates) {
                    $minPlates = $possiblePlates;
                }
            }
            return $minPlates !== null ? $minPlates : 50;
        }

        return null;
    }
}
