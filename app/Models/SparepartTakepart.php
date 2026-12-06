<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SparepartTakepart extends Pivot
{

    public static function boot()
    {
        parent::boot();

        static::creating(function ($sparepart_takepart) {
            // A part listed in the order's needed parts is issued by the
            // inventory module (on «Parts Installed» or "issue now"). Taking it
            // here as well would deduct it twice.
            if ($sparepart_takepart->workorder_id
                && \App\Support\Inventory::ready()
                && Needpart::where('workorder_id', $sparepart_takepart->workorder_id)
                    ->where('sparepart_id', $sparepart_takepart->sparepart_id)->exists()) {
                throw ValidationException::withMessages([
                    'taken_qty' => 'هذه القطعة ضمن القطع المطلوبة لأمر العمل وتُصرف من المخزون تلقائياً — لا تُصرف من هنا مرة ثانية.',
                ]);
            }

            $sparepart = Sparepart::find($sparepart_takepart->sparepart_id);
            $sp_qty    = $sparepart->qty;
            if ($sparepart_takepart->taken_qty > $sp_qty) {
                throw ValidationException::withMessages(['taken_qty' => 'This is not valid.']);

            }
            $sparepart->qty = $sp_qty - $sparepart_takepart->taken_qty;
            $sparepart->save();
        });

        static::deleting(function ($sparepart_takepart) {
            $sparepart = Sparepart::find($sparepart_takepart->sparepart_id);
            $sp_qty    = $sparepart->qty;

            $sparepart->qty = $sp_qty + $sparepart_takepart->taken_qty;
            $sparepart->save();
        });

        static::updating(function ($sparepart_takepart) {
            $sparepart = Sparepart::find($sparepart_takepart->sparepart_id); //sparepart qty
            $sp_qty    = $sparepart->qty;

            $pivot = DB::table('sparepart_takepart') // pivot qty
                ->where('workorder_id', $sparepart_takepart->workorder_id)
                ->where('sparepart_id', $sparepart_takepart->sparepart_id)
                ->first();

            if ($pivot) {
                $oldQuantity = $pivot->taken_qty;
                $difference  = $sparepart_takepart->taken_qty - $oldQuantity;

                if ($difference > 0) {
                    if ($difference > $sp_qty) {
                        throw ValidationException::withMessages(['taken_qty' => 'This is not valid.']);

                    }
                    // $part->decrement('quantity', $difference);
                } elseif ($difference < 0) {
                    // $part->increment('quantity', abs($difference));
                }

            }
            $sparepart->qty = $sp_qty - $difference;
            $sparepart->save();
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

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class);

    }
    public function takepart(): BelongsTo
    {
        return $this->belongsTo(Takepart::class);

    }
}
