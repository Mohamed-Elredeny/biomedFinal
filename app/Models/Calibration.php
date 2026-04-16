<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Calibration extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'calibration_date' => 'date',
        'expiry_date' => 'date',
    ];

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getCalibrationStatusAttribute()
    {
        if (!$this->expiry_date) return 'Unknown';
        $now = now();
        $threeMonthsFromNow = now()->addMonths(3);

        if ($this->expiry_date < $now) return 'Expired';
        if ($this->expiry_date <= $threeMonthsFromNow) return 'Expiring Soon';
        return 'Valid';
    }
}
