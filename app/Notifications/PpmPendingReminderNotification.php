<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PpmPendingReminderNotification extends Notification
{
    use Queueable;

    protected int $pendingCount;
    protected string $monthName;

    public function __construct(int $pendingCount, string $monthName)
    {
        $this->pendingCount = $pendingCount;
        $this->monthName = $monthName;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title'   => __('PPM Reminder — :month', ['month' => $this->monthName]),
            'message' => __('You still have :count pending PPM workorder(s) for :month. Please confirm before month-end.', [
                'count' => $this->pendingCount,
                'month' => $this->monthName,
            ]),
            'count'   => $this->pendingCount,
            'month'   => $this->monthName,
            'kind'    => 'ppm_reminder',
        ];
    }
}
