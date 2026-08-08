<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PpmMonthlyDigestNotification extends Notification
{
    use Queueable;

    protected int $count;
    protected string $monthName;
    protected int $year;

    public function __construct(int $count, string $monthName, int $year)
    {
        $this->count = $count;
        $this->monthName = $monthName;
        $this->year = $year;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title'   => __('PPM Schedule — :month :year', ['month' => $this->monthName, 'year' => $this->year]),
            'message' => __(':count equipment due for PPM this month. Open "My PPM — Current Month" lens to start.', [
                'count' => $this->count,
            ]),
            'count'   => $this->count,
            'month'   => $this->monthName,
            'year'    => $this->year,
            'kind'    => 'ppm_digest',
        ];
    }
}
