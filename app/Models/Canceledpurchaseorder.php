<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Canceledpurchaseorder extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected $table   = 'purchaseorders';

    protected $casts = [
        'issueDate'       => 'date',
        'expDeliveryDate' => 'date',
        'actDeliveryDate' => 'date',

    ];
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // public function partrequest()
    // {
    //     return $this->belongsTo('App\Partrequest');
    // }

    public function workorder()
    {
        return $this->belongsTo(Workorder::class);

    }

    //  public function spareparts()
    // {
    //     return $this->belongsToMany(Sparepart::class,'purchaseorder_sparepart')->withPivot('po_qty', 'po_price');
    // }

    public function spareparts()
    {
        return $this->belongsToMany(Sparepart::class, 'purchaseorder_sparepart', 'purchaseorder_id', 'sparepart_id')->withPivot('po_qty', 'po_price');
    }
}
