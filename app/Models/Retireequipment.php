<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Retireequipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';

    protected $guarded = [];
    protected $casts   = [
        'manufacture_date'   => 'date',
        'install_date'       => 'date',
        'install_date1'      => 'date',
        'warranty_end_date'  => 'date',
        'warranty_end_date1' => 'date',
        'purchase_date'      => 'date',
        'retire_date'        => 'date',

    ];

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function functiongroup(): BelongsTo
    {
        return $this->belongsTo(Functiongroup::class);
    }

    public function equipname(): BelongsTo
    {
        return $this->belongsTo(Equipname::class);
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function workorders(): HasMany
    {
        return $this->hasMany(Workorder::class, 'equipment_id');

    }

    public function allworkorders(): HasMany
    {
        return $this->hasMany(Allworkorder::class, 'equipment_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function ppm(): HasOne
    {
        return $this->hasOne(Ppm::class);
    }

    public function purchaseorders(): HasMany
    {
        return $this->hasMany(Purchaseorder::class);
    }

    public function subcontracts(): BelongsToMany
    {
        return $this->belongsToMany(Subcontract::class)->withPivot('price', 'ppmno');
    }
    public function engineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class);
    }
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }
}
