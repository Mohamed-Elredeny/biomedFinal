<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Partrequest extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function spareparts()
    {
        return $this->belongsToMany('App\Sparepart')->withPivot('price', 'qty');
    }

    public function purchaseorder()
    {
        return $this->hasOne('App\Purchaseorder');
    }

    public function equipment()
    {
        return $this->belongsTo('App\Equipment');
    }
}
