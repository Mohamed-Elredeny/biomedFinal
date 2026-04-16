<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CalibrationDueNotification extends Notification
{
    use Queueable;

    protected $equipment;
    protected $daysUntilExpiry;

    public function __construct($equipment, $daysUntilExpiry)
    {
        $this->equipment = $equipment;
        $this->daysUntilExpiry = $daysUntilExpiry;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $status = $this->daysUntilExpiry <= 0 ? 'EXPIRED' : 'EXPIRING SOON';

        return [
            'title' => "Calibration {$status}",
            'message' => "Equipment {$this->equipment->code}: Calibration "
                . ($this->daysUntilExpiry <= 0
                    ? 'has expired!'
                    : "expires in {$this->daysUntilExpiry} days."),
            'equipment_id' => $this->equipment->id,
            'equipment_code' => $this->equipment->code,
            'days_until_expiry' => $this->daysUntilExpiry,
            'type' => 'calibration_alert',
        ];
    }
}
