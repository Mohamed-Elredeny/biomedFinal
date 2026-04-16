<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Allworkorder extends Model
{
    use HasFactory;
    protected $table = 'workorders';

    protected $guarded = [];

    protected $casts = [
        'wo_date'      => 'datetime',
        'wo_start'     => 'datetime',
        'wo_finish'    => 'datetime',
        'date_eng'     => 'date',
        'date_user'    => 'date',
        'date_manager' => 'date',
        'req_date_user' => 'date',
        'req_date_manager' => 'date',
       

    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // public function engineer(): BelongsTo
    // {
    //     return $this->belongsTo(Engineer::class);
    // }

    public function engineer(): BelongsTo
    {

        return $this->belongsTo(Engineer::class);

    }

    public function enggroup(): BelongsTo
    {
        return $this->belongsTo(Enggroup::class);
    }

    // public function spareparts():BelongsToMany
    // {
    //     return $this->belongsToMany(Sparepart::class, 'sparepart_takepart','sparepart_id','workorder_id')->withPivot('qty','price','takepart_id');
    // }

    // public function spareparts()
    // {
    //     return $this->hasManyThrough(Sparepart::class, Part::class, 'takepart_id', 'id');
    // }

    // public function spareparts()
    // {
    //     return    $this->hasOne(Takepart::class)->hasMany(Sparepart::class);
    // }

    public function takepart(): HasOne
    {
        return $this->hasOne(Takepart::class, 'workorder_id');

    }
 public function returnpart(): HasOne
    {
        return $this->hasOne(Returnpart::class, 'workorder_id');

    }

     public function takesupply(): HasOne
    {
        return $this->hasOne(Takesupply::class ,'workorder_id');

    }
    // public function spareparts()
    // {
    //     return $this->hasManyThrough(Sparepart::class,Takepart::class);

    // }

    public function purchaseorder(): HasOne
    {
        return $this->hasOne(Purchaseorder::class, 'workorder_id');

    }
    public function failurecode(): BelongsTo
    {
        return $this->belongsTo(Failurecode::class);
    }
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

      public function spareparts(): HasMany
    {
        return $this->HasMany(SparepartTakepart::class ,'workorder_id');
    }

     public function supplies(): HasMany
    {
        return $this->HasMany(SupplyTakesupply::class ,'workorder_id');
    }

  public function usedparts(): HasMany
    {
        return $this->HasMany(Usedpart::class,'workorder_id') ;
    }
    public function usedsupplies(): HasMany
    {
        return $this->HasMany(Usedsupply::class ,'workorder_id') ;
    }
    ////general

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function techdep(): BelongsTo
    {
        return $this->belongsTo(Techdep::class);
    }

    public function subtechdep(): BelongsTo
    {
        return $this->belongsTo(Subtechdep::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function subdepartment(): BelongsTo
    {
        return $this->belongsTo(Subdepartment::class);
    }

     public function needparts(): HasMany
    {
        return $this->hasMany(Needpart::class ,'workorder_id');
    }
}
