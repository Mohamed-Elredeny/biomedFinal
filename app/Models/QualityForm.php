<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Quality-Form (1011/7) "Equipment Work Follow-up Log" request.
 *
 * Created by an admin. On creation it auto-attaches every eligible Central-Lab
 * device (one {@see QualityFormDevice} per device) — mirroring the auto-attach
 * pattern in {@see Calibration::syncDevices()}. The central engineer then fills
 * the 4-quarter evaluation matrix per device.
 */
class QualityForm extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'form_data'   => 'array',
        'approved_at' => 'datetime',
        'po_date'     => 'date',
        'po_validity' => 'date',
    ];

    /** Templates that do NOT carry Central-Lab devices. */
    private const NON_DEVICE_TEMPLATES = ['1041-2'];

    /** Picks pulled off the request in `saving`, consumed in `saved`. */
    public ?array $selectedDevicePicks = null;

    public static function boot()
    {
        parent::boot();

        static::creating(function (QualityForm $form) {
            $prefix = $form->form_type === 'calibration' ? 'QF-CAL-' : 'QF-MNT-';
            $form->form_no    = $prefix . (static::where('form_type', $form->form_type)->count() + 1);
            $form->created_by = auth()->id();
            if (empty($form->status)) {
                $form->status = 'Draft';
            }
        });

        // The admin picks devices via the card picker on the create/edit form
        // (public/js/quality-form-devices.js). The picker writes a JSON array
        // of {id} to the hidden `selected_devices_json` field which we read
        // here and sync to quality_form_devices in the `saved` hook below.
        static::saving(function (QualityForm $form) {
            if (app()->runningInConsole()) {
                return;
            }
            $request = request();
            $json = $request?->input('selected_devices_json');
            if ($json === null) {
                return; // picker not on this request (e.g. workflow action) — leave rows alone
            }

            $decoded = is_array($json) ? $json : (json_decode($json, true) ?: []);
            $form->selectedDevicePicks = collect($decoded)
                ->map(fn ($row) => (int) ($row['id'] ?? 0))
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            // Force the row dirty so `saved` fires even when only the device
            // selection changed (no other column edited).
            if ($form->exists) {
                $form->updated_at = now();
            }
        });

        static::saved(function (QualityForm $form) {
            if ($form->selectedDevicePicks !== null) {
                self::syncCentralDevices($form);
            }
        });
    }

    /**
     * Reconcile quality_form_devices against the picker selection: create a row
     * (with the Instrument Code snapshot) for every newly-picked Central-Lab
     * device, and drop de-selected rows — but only those with no evaluation
     * entered yet, so the central engineer's data is never destroyed.
     */
    protected static function syncCentralDevices(QualityForm $form): void
    {
        if (in_array($form->form_template, self::NON_DEVICE_TEMPLATES, true)) {
            return;
        }

        $ids = $form->selectedDevicePicks ?? [];

        $devices = Equipment::whereIn('id', $ids)
            ->where('is_central_lab', true)
            ->where('retire', false)
            ->where('transfer_out', false)
            ->get();

        $keep = [];
        foreach ($devices as $eq) {
            $row = QualityFormDevice::firstOrCreate(
                ['quality_form_id' => $form->id, 'equipment_id' => $eq->id],
                ['instrument_code' => $eq->code, 'form_date' => $form->created_at ?? now()]
            );
            $keep[] = $row->id;
        }

        $form->devices()
            ->when($keep, fn ($q) => $q->whereNotIn('id', $keep))
            ->whereNull('evaluated_at')
            ->delete();
    }

    /**
     * The evaluation rows — one per selected Central-Lab device.
     */
    public function devices(): HasMany
    {
        return $this->hasMany(QualityFormDevice::class);
    }

    /**
     * The selected Central-Lab equipment, through the quality_form_devices
     * pivot. Bound to the Nova AttachMany picker on the create/edit form so
     * the admin can choose all devices or a subset. Mirrors
     * Calibration::belongsToMany(Equipment, 'calibration_devices').
     */
    public function centralDevices(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'quality_form_devices')
            ->withTimestamps();
    }

    /**
     * The corrective workorders covered by a 1011/6 "Monthly Maintenance
     * Report". Bound to the Nova AttachMany picker; the report is rendered
     * live from each workorder's data (device, fault, parts, team).
     */
    public function workorders(): BelongsToMany
    {
        return $this->belongsToMany(Workorder::class, 'quality_form_workorders')
            ->withTimestamps();
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
