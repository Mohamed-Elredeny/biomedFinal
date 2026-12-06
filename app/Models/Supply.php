<?php

namespace App\Models;

use App\Support\Inventory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supply extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Supply $supply) {
            if (! Inventory::ready()) {
                return;
            }

            $supply->category = $supply->category ?: 'general';

            // Set once, on creation. Renaming an item later must not cut it
            // loose from the work-order lines that already resolve to it.
            if (empty($supply->item_key)) {
                $supply->item_key = Inventory::keyFor(
                    $supply->category,
                    $supply->group_name,
                    $supply->variant,
                    $supply->name_en,
                    $supply->name_ar
                );
            }
        });

        // A quantity typed straight into the Nova form still has to leave a
        // trace in the ledger. Inventory::move() mutes these hooks because it
        // writes its own, better-described movement.
        // Spare parts: the `spareparts` row follows this one (see Inventory).
        // Registered before the ledger hooks and independent of $muted.
        static::created(fn (Supply $supply) => Inventory::ready() && Inventory::mirrorToSparepart($supply));
        static::updated(function (Supply $supply) {
            if (Inventory::ready() && $supply->wasChanged('qty')) {
                Inventory::mirrorToSparepart($supply);
            }
        });

        static::created(function (Supply $supply) {
            if (Inventory::$muted || ! Inventory::ready() || (int) $supply->qty === 0) {
                return;
            }

            Inventory::record($supply, (int) $supply->qty, 'opening');
        });

        static::updated(function (Supply $supply) {
            if (Inventory::$muted || ! Inventory::ready() || ! $supply->wasChanged('qty')) {
                return;
            }

            $delta = (int) $supply->qty - (int) $supply->getOriginal('qty');
            if ($delta !== 0) {
                Inventory::record($supply, $delta, 'adjust');
            }
        });
    }

    // V1-013: Stock status accessor for dashboard/alerts
    public function getStockStatusAttribute()
    {
        if ($this->qty <= 0)
            return 'Out of Stock';
        if ($this->qty <= $this->min_qty)
            return 'Low Stock';
        return 'In Stock';
    }

    public function movements(): HasMany
    {
        return $this->hasMany(SupplyMovement::class);
    }

    public function takesupplies()
    {
        return $this->belongsToMany(Takesupply::class)
            ->using(SupplyTakesupply::class)
            ->withPivot('taken_qty', 'taken_price', 'workorder_id', 'equipment_id');
    }

    public function workOrders()
    {
        return $this->belongsToMany(WorkOrder::class, 'supply_takesupply')->withPivot('taken_qty', 'taken_price', 'takesupply_id', 'equipment_id');
    }
}
