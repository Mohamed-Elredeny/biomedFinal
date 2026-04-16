<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngineerPerformance extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'details' => 'array',
        'attendance_score' => 'decimal:2',
        'completion_rate' => 'decimal:2',
        'repair_speed' => 'decimal:2',
        'ppm_compliance' => 'decimal:2',
        'overall_score' => 'decimal:2',
    ];

    public function engineer()
    {
        return $this->belongsTo(Engineer::class);
    }
}
