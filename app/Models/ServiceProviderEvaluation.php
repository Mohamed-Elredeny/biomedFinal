<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Form-3 row: a single dated evaluation entry for a calibration/maintenance
 * service provider. The print template (resources/views/calibration-forms/
 * form3.blade.php) groups rows by `provider_name` so one provider produces
 * one bordered block with N rows.
 */
class ServiceProviderEvaluation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'record_date'      => 'date',
        'performance_date' => 'date',
        'score_dealing'    => 'integer',
        'score_quality'    => 'integer',
        'score_followup'   => 'integer',
        'score_commitment' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (ServiceProviderEvaluation $row) {
            if (auth()->check() && !$row->created_by) {
                $row->created_by = auth()->id();
            }
        });
    }

    public function getTotalScoreAttribute(): int
    {
        return (int) $this->score_dealing
             + (int) $this->score_quality
             + (int) $this->score_followup
             + (int) $this->score_commitment;
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
