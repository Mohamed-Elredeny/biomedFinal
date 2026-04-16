<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Returnpart extends Model
{
    use HasFactory;
    protected $guarded = [];
     protected $casts = [
        
        'return_date'     => 'date',
            

    ];

    public function spareparts(): BelongsToMany
    {
         return $this->belongsToMany(Sparepart::class)
            ->using(ReturnpartSparepart::class)
            ->withPivot('returnpart_qty', 'returnpart_comment','returnpart_image', 'workorder_id', 'equipment_id');
    }

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);

    }
     public function allworkorder(): BelongsTo
    {
        return $this->belongsTo(Allworkorder::class ,'workorder_id');

    }

}
