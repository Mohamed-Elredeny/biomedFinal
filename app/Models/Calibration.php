<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A calibration *request* — covers one or more equipment items.
 * Workflow: pending_manager → manager_approved → em_accepted/on_hold →
 *           company_assigned → completed.
 */
class Calibration extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Transient: device picks captured from the request by the `saving` hook
     * (see booted()). Declared as a real PHP property so Eloquent's __set
     * magic doesn't promote it into the attributes array and try to persist
     * it as a column.
     */
    public ?array $selectedDevicePicks = null;

    protected $casts = [
        // Legacy (single-equipment) — kept nullable for backward compatibility:
        'calibration_date'        => 'date',
        'expiry_date'             => 'date',

        // Workflow:
        'manager_approved_at'     => 'datetime',
        'em_action_at'            => 'datetime',
        'hold_started_at'         => 'datetime',
        'hold_resumed_at'         => 'datetime',
    ];

    public const STATUS_PENDING_MANAGER  = 'pending_manager';
    public const STATUS_MANAGER_APPROVED = 'manager_approved';
    public const STATUS_REJECTED_MANAGER = 'rejected_manager';
    public const STATUS_EM_ACCEPTED      = 'em_accepted';     // overlaps with on_hold logically
    public const STATUS_REJECTED_EM      = 'rejected_em';
    public const STATUS_ON_HOLD          = 'on_hold';
    public const STATUS_COMPANY_ASSIGNED = 'company_assigned';
    public const STATUS_COMPLETED        = 'completed';

    public const TYPE_ANALYSIS  = 'analysis';
    public const TYPE_AUXILIARY = 'auxiliary';

    protected static function booted(): void
    {
        // Initial state: when a user/engineer creates a request,
        // stamp requested_by_user_id and the starting status.
        static::creating(function (Calibration $c) {
            if (auth()->check()) {
                $c->requested_by_user_id = $c->requested_by_user_id ?: auth()->id();
                $c->created_by = $c->created_by ?: auth()->id();
            }
            $c->status = $c->status ?: self::STATUS_PENDING_MANAGER;
        });

        // The requester picks devices via the dynamic picker UI on the create
        // form (see public/js/calibration-devices.js). The picker writes a
        // JSON array to the hidden `selected_devices_json` field which the
        // `saving` hook below reads — runs on create AND update.
        static::saving(function (Calibration $c) {
            if (app()->runningInConsole()) return;
            $request = request();
            if (!$request) return;
            $json = $request->input('selected_devices_json');
            if ($json === null) return;

            $decoded = is_array($json) ? $json : (json_decode($json, true) ?: []);
            $c->selectedDevicePicks = collect($decoded)
                ->map(fn($row) => [
                    'id'  => (int) ($row['id'] ?? 0),
                    'qty' => max(1, (int) ($row['qty'] ?? 1)),
                ])
                ->filter(fn($row) => $row['id'] > 0)
                ->values()
                ->all();
        });

        static::created(function (Calibration $c) {
            self::syncAttachedDevices($c);
        });

        // Re-sync on edit when the type, specialty, or device selection changes.
        static::updated(function (Calibration $c) {
            $structureChanged = $c->wasChanged('type') || $c->wasChanged('specialty');
            $selectionGiven   = isset($c->selectedDevicePicks);

            if (!$structureChanged && !$selectionGiven) return;

            if (!$structureChanged && $selectionGiven) {
                $isAux   = $c->type === self::TYPE_AUXILIARY;
                $current = self::currentlyAttachedSignature($c);
                $next    = self::pickSignature($c->selectedDevicePicks, $isAux);
                if ($current === $next) return;
            }

            $c->devices()->delete();
            self::syncAttachedDevices($c);
        });
    }

    protected static function syncAttachedDevices(Calibration $c): void
    {
        $picks = isset($c->selectedDevicePicks) && is_array($c->selectedDevicePicks)
            ? $c->selectedDevicePicks
            : null;

        if ($c->type === self::TYPE_AUXILIARY && $c->specialty) {
            if ($picks !== null) {
                if (empty($picks)) return;
                $ids       = array_column($picks, 'id');
                $qtyById   = array_column($picks, 'qty', 'id');
                $instruments = \App\Models\AuxiliaryInstrument::where('section', $c->specialty)
                    ->whereIn('id', $ids)->get();
                foreach ($instruments as $inst) {
                    CalibrationDevice::firstOrCreate(
                        ['calibration_id' => $c->id, 'auxiliary_instrument_id' => $inst->id],
                        ['quantity' => $qtyById[$inst->id] ?? null]
                    );
                }
                return;
            }
            // Legacy fallback (seeders/commands): attach all with default qty.
            $instruments = \App\Models\AuxiliaryInstrument::where('section', $c->specialty)->get();
            foreach ($instruments as $inst) {
                CalibrationDevice::firstOrCreate([
                    'calibration_id'          => $c->id,
                    'auxiliary_instrument_id' => $inst->id,
                ]);
            }
            return;
        }

        if ($c->type === self::TYPE_ANALYSIS) {
            if ($picks !== null) {
                if (empty($picks)) return;
                $ids = array_column($picks, 'id');
                $analysisDevices = \App\Models\Equipment::whereIn('id', $ids)
                    ->where('is_central_lab', true)
                    ->where('retire', false)
                    ->where('transfer_out', false)
                    ->get();
                foreach ($analysisDevices as $eq) {
                    CalibrationDevice::firstOrCreate([
                        'calibration_id' => $c->id,
                        'equipment_id'   => $eq->id,
                    ]);
                }
                return;
            }
            // Legacy fallback: attach every Central-Lab equipment, scoped to the
            // request's specialty when one is set.
            $analysisDevices = \App\Models\Equipment::where('is_central_lab', true)
                ->where('retire', false)
                ->where('transfer_out', false)
                ->when($c->specialty, fn($q) => $q->where('lab_specialty', $c->specialty))
                ->get();
            foreach ($analysisDevices as $eq) {
                CalibrationDevice::firstOrCreate([
                    'calibration_id' => $c->id,
                    'equipment_id'   => $eq->id,
                ]);
            }
        }
    }

    protected static function currentlyAttachedSignature(Calibration $c): array
    {
        $isAux = $c->type === self::TYPE_AUXILIARY;
        $rows = $isAux
            ? $c->devices()->whereNotNull('auxiliary_instrument_id')
                ->orderBy('auxiliary_instrument_id')
                ->get(['auxiliary_instrument_id', 'quantity'])
                ->map(fn($d) => ['id' => (int) $d->auxiliary_instrument_id, 'qty' => (int) ($d->quantity ?? 0)])
            : $c->devices()->whereNotNull('equipment_id')
                ->orderBy('equipment_id')
                ->pluck('equipment_id')
                ->map(fn($v) => ['id' => (int) $v, 'qty' => 1]);
        return $rows->all();
    }

    protected static function pickSignature(array $picks, bool $isAux): array
    {
        usort($picks, fn($a, $b) => $a['id'] <=> $b['id']);
        return array_map(
            fn($p) => ['id' => (int) $p['id'], 'qty' => $isAux ? (int) ($p['qty'] ?? 0) : 1],
            $picks
        );
    }

    // ── Relationships ────────────────────────────────────────────────

    public function devices(): HasMany
    {
        return $this->hasMany(CalibrationDevice::class);
    }

    public function equipments(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'calibration_devices')
            ->withPivot(['id', 'calibration_date', 'expiry_date'])
            ->withTimestamps();
    }

    // Legacy: single-equipment direct relation (still used by older code paths).
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function managerApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_approved_by');
    }

    public function emActor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'em_action_by');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Status helpers ───────────────────────────────────────────────

    public function isPendingManager(): bool   { return $this->status === self::STATUS_PENDING_MANAGER; }
    public function isManagerApproved(): bool  { return $this->status === self::STATUS_MANAGER_APPROVED; }
    public function isOnHold(): bool           { return in_array($this->status, [self::STATUS_EM_ACCEPTED, self::STATUS_ON_HOLD], true); }
    public function isCompleted(): bool        { return $this->status === self::STATUS_COMPLETED; }
    public function isRejected(): bool         { return in_array($this->status, [self::STATUS_REJECTED_MANAGER, self::STATUS_REJECTED_EM], true); }

    /**
     * Overall validity status — used by Equipment::calibration_status badge
     * for the *latest* calibration. Falls back to the per-device dates
     * if the request is completed, else returns 'Pending'.
     */
    public function getCalibrationStatusAttribute(): string
    {
        if (!$this->isCompleted()) {
            return $this->isRejected() ? 'Rejected' : 'Pending';
        }

        // Use the EARLIEST expiry across devices as the request's overall validity.
        $earliest = $this->devices()
            ->whereNotNull('calibration_date')
            ->orderBy('calibration_date', 'asc')
            ->first();

        if (!$earliest) return 'Pending';

        $months = (int) $earliest->calibration_date->diffInMonths(now(), false);
        if ($months >= 11) return 'Expired';
        if ($months >= 7)  return 'Expiring Soon';
        return 'Valid';
    }
}
