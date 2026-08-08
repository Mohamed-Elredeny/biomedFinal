<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lookup of Central Lab auxiliary calibration items, grouped by section.
 * Originally seeded from "LPD Calibration list MIS.xlsx" (see
 * AuxiliaryInstrumentsSeeder) — admins can now add/edit/remove rows from the
 * "Auxiliary Devices" Nova resource or inline on the calibration request form.
 */
class AuxiliaryInstrument extends Model
{
    use HasFactory;

    protected $guarded = [];

    public const SECTIONS = [
        'chemistry'    => 'الكيمياء',
        'toxicology'   => 'السموم',
        'dna_casework' => 'الفحوص (DNA)',
        'dna_database' => 'القواعد (DNA)',
    ];

    protected static function booted(): void
    {
        // Safety net: there is no DB foreign key on
        // calibration_devices.auxiliary_instrument_id, so deleting an
        // in-use device would orphan historical certificates. Block it.
        // (The Nova resource also hides the delete button for in-use rows.)
        static::deleting(function (AuxiliaryInstrument $instrument) {
            if ($instrument->calibrationDevices()->exists()) {
                throw new \RuntimeException(
                    'Cannot delete an auxiliary device that is attached to existing calibration requests.'
                );
            }
        });
    }

    public function calibrationDevices(): HasMany
    {
        return $this->hasMany(CalibrationDevice::class);
    }

    public function isInUse(): bool
    {
        return $this->calibrationDevices()->exists();
    }

    public function getSectionLabelAttribute(): string
    {
        return self::SECTIONS[$this->section] ?? $this->section;
    }
}
