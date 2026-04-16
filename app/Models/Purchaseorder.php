<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchaseorder extends Model
{
    use HasFactory;
    protected $guarded = [];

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

    public function spareparts()
    {
        return $this->belongsToMany(Sparepart::class)->withPivot('po_qty', 'po_price');
    }
}
