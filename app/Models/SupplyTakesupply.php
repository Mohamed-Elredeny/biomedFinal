<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplyTakesupply extends Pivot
{
   public static function boot()
    {
        parent::boot();

        static::creating(function ($supply_takesupply) {
            $supply = Supply::find($supply_takesupply->supply_id);
            $sp_qty    = $supply->qty;
            if ($supply_takesupply->taken_qty > $sp_qty) {
                throw ValidationException::withMessages(['taken_qty' => 'This is not valid.']);

            }
            $supply->qty = $sp_qty - $supply_takesupply->taken_qty;
            $supply->save();
        });

        static::deleting(function ($supply_takesupply) {
            $supply = Supply::find($supply_takesupply->supply_id);
            $sp_qty    = $supply->qty;

            $supply->qty = $sp_qty + $supply_takesupply->taken_qty;
            $supply->save();
        });

        static::updating(function ($supply_takesupply) {
            $supply = Supply::find($supply_takesupply->supply_id); //sparepart qty
            $sp_qty    = $supply->qty;

            $pivot = DB::table('supply_takesupply') // pivot qty
                ->where('workorder_id', $supply_takesupply->workorder_id)
                ->where('supply_id', $supply_takesupply->supply_id)
                ->first();

            if ($pivot) {
                $oldQuantity = $pivot->taken_qty;
                $difference  = $supply_takesupply->taken_qty - $oldQuantity;

                if ($difference > 0) {
                    if ($difference > $sp_qty) {
                        throw ValidationException::withMessages(['taken_qty' => 'This is not valid.']);

                    }
                    // $part->decrement('quantity', $difference);
                } elseif ($difference < 0) {
                    // $part->increment('quantity', abs($difference));
                }

            }
            $supply->qty = $sp_qty - $difference;
            $supply->save();
        });

        //  static::updating(function ($sptp) {
        //      $sp=Sparepart::find($sptp->sparepart_id) ;
        //     $sp_qty=$sp->qty ;
        //     //  if ($sptp->taken_qty > $sp_qty) {
        //     // throw ValidationException::withMessages(['taken_qty' => 'This is not valid.']);

        //     //      }
        //     $sp->qty= $sp_qty + $sptp->taken_qty ;
        //     $sp ->save() ;
        // });
    }

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);

    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);

    }

    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);

    }
    public function takesupply(): BelongsTo
    {
        return $this->belongsTo(Takesupply::class);

    }
}
