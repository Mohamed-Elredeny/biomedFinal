<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MaintenanceDelayNotification extends Notification
{
    use Queueable;

    protected $workorder;
    protected $daysOverdue;

    public function __construct($workorder, $daysOverdue)
    {
        $this->workorder = $workorder;
        $this->daysOverdue = $daysOverdue;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Maintenance Overdue',
            'message' => "Work Order #{$this->workorder->no} is overdue by {$this->daysOverdue} days. Equipment: "
                . ($this->workorder->equipment ? $this->workorder->equipment->code : 'N/A'),
            'workorder_id' => $this->workorder->id,
            'workorder_no' => $this->workorder->no,
            'days_overdue' => $this->daysOverdue,
            'type' => 'maintenance_delay',
        ];
    }
}
