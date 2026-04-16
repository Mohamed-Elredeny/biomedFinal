<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PpmDueNotification extends Notification
{
    use Queueable;

    protected $equipment;
    protected $dueMonth;

    public function __construct($equipment, $dueMonth)
    {
        $this->equipment = $equipment;
        $this->dueMonth = $dueMonth;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'PPM Due Reminder',
            'message' => "Preventive maintenance is due for equipment {$this->equipment->code} in {$this->dueMonth}.",
            'equipment_id' => $this->equipment->id,
            'equipment_code' => $this->equipment->code,
            'due_month' => $this->dueMonth,
        ];
    }
}
