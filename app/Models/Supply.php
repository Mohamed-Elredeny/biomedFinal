<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supply extends Model
{
    protected $guarded = [];

    // V1-013: Stock status accessor for dashboard/alerts
    public function getStockStatusAttribute()
    {
        if ($this->qty <= 0)
            return 'Out of Stock';
        if ($this->qty <= $this->min_qty)
            return 'Low Stock';
        return 'In Stock';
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
