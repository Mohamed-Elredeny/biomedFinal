<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Monthlyreport extends Model
{
     protected $guarded = [];
    
    protected $casts = [
        'date' => 'date',
       
    ];

     public static function boot()
    {
        parent::boot();
        static::creating(function ($attendance) {

                   
            if (auth()->user()->engineer){
                 $attendance->engineer_id = auth()->user()->engineer->id ;


            }
           else {
                    throw new \Exception("No engineer related to this account");
                }
           

            

        });
    }


     public function engineer()
    {
        return $this->belongsTo(Engineer::class);
    }

     public function site()
    {
        return $this->belongsTo(Site::class);
    }
}
