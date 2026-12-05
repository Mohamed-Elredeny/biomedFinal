<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Needpart extends Model
{
    // Money, stock requests and settings are audited like work orders are.
    use \App\Traits\LogsActivity;

    protected $guarded = [];

    protected $fillable = ['sparepart_id', 'name_en', 'part_price', 'need_qty', 'total_part_price', 'note', 'workorder_id', 'has_tax'];

    protected $casts = ['has_tax' => 'boolean'];

    protected static function booted()
    {
        static::saving(function ($needpart) {
            // Auto-fill name and price from sparepart if selected
            if ($needpart->sparepart_id) {
                $sparepart = Sparepart::find($needpart->sparepart_id);
                if ($sparepart) {
                    if (empty($needpart->name_en)) {
                        $needpart->name_en = $sparepart->name_en;
                    }
                    if (empty($needpart->part_price)) {
                        $needpart->part_price = $sparepart->price;
                    }
                }
            }

            // Auto-calculate total if not set manually
            if (empty($needpart->total_part_price) && $needpart->part_price && $needpart->need_qty) {
                $needpart->total_part_price = $needpart->part_price * $needpart->need_qty;
            }
        });
    }

    public function workorder()
    {
        return $this->belongsTo(Workorder::class);
    }

    public function sparepart()
    {
        return $this->belongsTo(Sparepart::class);
    }

    public function allworkorder()
    {
        return $this->belongsTo(Allworkorder::class);
    }
}
