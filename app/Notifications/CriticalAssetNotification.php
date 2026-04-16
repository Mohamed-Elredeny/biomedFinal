<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CriticalAssetNotification extends Notification
{
    use Queueable;

    protected $equipment;
    protected $openWorkorderCount;

    public function __construct($equipment, $openWorkorderCount)
    {
        $this->equipment = $equipment;
        $this->openWorkorderCount = $openWorkorderCount;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Critical Asset Alert',
            'message' => "Critical equipment {$this->equipment->code} has {$this->openWorkorderCount} open work order(s) requiring attention.",
            'equipment_id' => $this->equipment->id,
            'equipment_code' => $this->equipment->code,
            'open_workorders' => $this->openWorkorderCount,
            'type' => 'critical_asset',
        ];
    }
}
