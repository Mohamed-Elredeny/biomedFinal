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

        static::saving(function ($report) {
            // Engineers create reports for themselves — auto-assign their engineer.
            $user = auth()->user();
            if (! $report->exists && empty($report->engineer_id) && $user && $user->engineer) {
                $report->engineer_id = $user->engineer->id;
            }

            // Tag the report with the engineer's region so the per-region
            // "ملخص إنجاز العمل" rollup can aggregate completion rates by site.
            // Only fills when blank — an admin may set/override the region.
            if (empty($report->site_id) && $report->engineer_id) {
                $engineer = Engineer::find($report->engineer_id);
                if ($engineer && $engineer->site_id) {
                    $report->site_id = $engineer->site_id;
                }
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
