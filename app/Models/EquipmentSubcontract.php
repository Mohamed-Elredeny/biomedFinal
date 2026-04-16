<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class EquipmentSubcontract extends Pivot
{

    public static function boot()
    {
        parent::boot();

        static::creating(function ($equipment_subcontract) {
            $subcontract                       = Subcontract::find($equipment_subcontract->subcontract_id);
            $companyid                         = $subcontract->company->id;
            $equipment_subcontract->company_id = $companyid;

        });

        // static::deleting(function ($sparepart_takepart) {
        //      $sparepart=Sparepart::find($sparepart_takepart->sparepart_id) ;
        //     $sp_qty=$sparepart->qty ;

        //     $sparepart->qty= $sp_qty + $sparepart_takepart->taken_qty ;
        //     $sparepart ->save() ;
        // });

        // static::updating(function ($sparepart_takepart) {
        //      $sparepart=Sparepart::find($sparepart_takepart->sparepart_id) ;   //sparepart qty
        //     $sp_qty=$sparepart->qty ;

        //     $pivot = DB::table('sparepart_takepart')            // pivot qty
        //         ->where('workorder_id', $sparepart_takepart->workorder_id)
        //         ->where('sparepart_id', $sparepart_takepart->sparepart_id)
        //         ->first();

        //     if ($pivot) {
        //         $oldQuantity = $pivot->taken_qty;
        //         $difference = $sparepart_takepart->taken_qty - $oldQuantity;

        //         if ($difference > 0) {
        //             if ($difference > $sp_qty) {
        //             throw ValidationException::withMessages(['taken_qty' => 'This is not valid.']);

        //                 }
        //             // $part->decrement('quantity', $difference);
        //         } elseif ($difference < 0) {
        //             // $part->increment('quantity', abs($difference));
        //         }

        //         }
        //         $sparepart->qty= $sp_qty - $difference ;
        //         $sparepart ->save() ;
        // });

    }

    //  public function workorder(): BelongsTo
    // {
    //     return $this->belongsTo(Workorder::class);

    // }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);

    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);

    }
    public function subcontract(): BelongsTo
    {
        return $this->belongsTo(Subcontract::class);

    }
}
