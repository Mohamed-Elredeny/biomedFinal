<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalibrationDevice extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'calibration_date' => 'date',
        'expiry_date'      => 'date',
    ];

    protected static function booted(): void
    {
        // If the EM sets calibration_date but forgets expiry_date,
        // auto-fill expiry_date = calibration_date + 1 year (the validity window).
        static::saving(function (CalibrationDevice $row) {
            if ($row->calibration_date && !$row->expiry_date) {
                $row->expiry_date = $row->calibration_date->copy()->addYear();
            }
        });
    }

    public function calibration(): BelongsTo
    {
        return $this->belongsTo(Calibration::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function auxiliaryInstrument(): BelongsTo
    {
        return $this->belongsTo(AuxiliaryInstrument::class);
    }

    /**
     * Unified display label — works for both analysis (equipment) and
     * auxiliary (lookup) rows.
     */
    public function getLabelAttribute(): string
    {
        if ($this->auxiliary_instrument_id) {
            $aux = $this->auxiliaryInstrument;
            return $aux ? $aux->instrument_name . ' (qty ' . $aux->quantity . ')' : '—';
        }
        if ($this->equipment_id) {
            $eq = $this->equipment;
            return $eq ? ($eq->code . ' — ' . ($eq->equipname?->name_en ?? $eq->name_en ?? '-')) : '—';
        }
        return '—';
    }

    /**
     * Per-device calibration validity status — drives the color badge.
     * Mirrors the Calibration model (#13 logic) but per-row.
     *   1–7 months elapsed   → 'Valid'         (green)
     *   8–11 months elapsed  → 'Expiring Soon' (yellow)
     *   ≥12 months elapsed   → 'Expired'       (red)
     *   no date yet          → 'Pending'       (gray)
     */
    public function getCalibrationStatusAttribute(): string
    {
        if (!$this->calibration_date) return 'Pending';

        $months = (int) $this->calibration_date->diffInMonths(now(), false);
        if ($months < 0)  return 'Valid';
        if ($months >= 11) return 'Expired';
        if ($months >= 7)  return 'Expiring Soon';
        return 'Valid';
    }
}
