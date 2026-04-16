<?php
namespace App\Models;

use App\Models\Sparepart;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Takepart extends Model
{
    use HasFactory;
    protected $guarded = [];

    protected $casts = [
       'take_date' => 'date',

    ];

    //                  public static function boot()
    //  {
    //      parent::boot();
    //      static::creating(function($user_id){
    //      $user_id->user_id=auth()->user()->id;
    //      // $status->status="New";
    //      });
    //  }

    // public static function boot()
    // {
    //     parent::boot();

    //     static::creating(function ($takepart) {
    //         foreach ($takepart->spareparts as $sparepart) {
    //             $sparepartData = Sparepart::find($sparepart->id);
    //             $takepartQuantity = $sparepart->pivot->taken_qty;

    //             if ($sparepartData->qty < $takepartQuantity) {
    //                 throw new \Exception("Not enough stock available for product: {$sparepartData->name_en}.");
    //             }
    //         }
    //     });

    //     static::created(function ($takepart) {
    //         foreach ($takepart->spareparts as $sparepart) {
    //             $sparepartData = Sparepart::find($sparepart->id);
    //             $takepartQuantity = $sparepart->pivot->quantity;

    //             $sparepartData->qty -= $takepartQuantity;
    //             $sparepartData->save();
    //         }
    //     });
    // }

    // public function spareparts(): BelongsToMany
    // {
    //     return $this->belongsToMany(Sparepart::class)->withPivot('workorder_id','taken_qty', 'taken_price');
    // }
    public function spareparts(): BelongsToMany
    {
        return $this->belongsToMany(Sparepart::class)
            ->using(SparepartTakepart::class)
            ->withPivot('taken_qty', 'taken_price', 'workorder_id', 'equipment_id');
    }

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);

    }
}
