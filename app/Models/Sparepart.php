<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sparepart extends Model
{
    use HasFactory;
    protected $guarded = [];

    /**
     * Spare parts are warehouse items: whatever changes here (its own screen,
     * a take-part, a purchase order) is carried to the inventory, so there is
     * one stock figure and one ledger. See App\Support\Inventory.
     */
    protected static function booted(): void
    {
        static::saved(function (Sparepart $part) {
            try {
                \App\Support\Inventory::syncSparepart($part);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Spare part ' . $part->id . ' could not be synced to the inventory: ' . $e->getMessage());
            }
        });
    }

    // public function getImagePathAttribute()
    // {
    //     return asset('uploads/sparepart_images/' . $this->image);

    // }

    // public function partrequests()
    // {
    //     return $this->belongsToMany('App\Partrequest')->withPivot('price', 'qty');
    // }

    public function purchaseorders(): BelongsToMany
    {
        return $this->belongsToMany(Purchaseorder::class)->withPivot('po_qty', 'po_price');
    }

    // public function canceledpurchaseorder()
    // {
    //     return $this->belongsToMany(Canceledpurchaseorder::class ,'purchaseorder_sparepart')->withPivot('po_qty', 'po_price');
    // }

    // public function takeparts(): BelongsToMany
    // {
    //     return $this->belongsToMany(Takepart::class)->withPivot('workorder_id','taken_qty', 'taken_price');
    // }
    public function takeparts(): BelongsToMany
    {
        return $this->belongsToMany(Takepart::class)
            ->using(SparepartTakepart::class)
            ->withPivot('taken_qty', 'taken_price', 'workorder_id', 'equipment_id');
    }

    public function returnparts(): BelongsToMany
    {
        return $this->belongsToMany(Sparepart::class)
            ->using(ReturnpartSparepart::class)
                        ->withPivot('returnpart_qty', 'returnpart_comment','returnpart_image', 'workorder_id', 'equipment_id');

    }

    public function workOrders()
    {
        return $this->belongsToMany(WorkOrder::class, 'sparepart_takepart')->withPivot('taken_qty', 'taken_price', 'takepart_id', 'equipment_id');
    }

    public function techdep()
    {
        return $this->belongsTo(Techdep::class);
    }

    public function needparts(): HasMany
    {
        return $this->hasMany(Needpart::class);
    }
}
