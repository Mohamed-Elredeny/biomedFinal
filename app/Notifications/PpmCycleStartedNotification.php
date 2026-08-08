<?php

namespace App\Notifications;

use App\Models\PpmCycle;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PpmCycleStartedNotification extends Notification
{
    use Queueable;

    protected PpmCycle $cycle;
    protected int $count;

    public function __construct(PpmCycle $cycle, int $count)
    {
        $this->cycle = $cycle;
        $this->count = $count;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        // Every engineer is notified at month start, including those with no
        // device scheduled — so the copy has to make sense at a count of 0.
        $message = $this->count > 0
            ? __(':count equipment require PPM this month. Open the PPM cycle to confirm each one.', [
                'count' => $this->count,
            ])
            : __('The PPM cycle for this month has started. No equipment is currently assigned to you — open the PPM cycle to review.');

        return [
            'title'    => __('PPM — :label', ['label' => $this->cycle->label]),
            'message'  => $message,
            'count'    => $this->count,
            'cycle_id' => $this->cycle->id,
            'url'      => '/resources/ppm-cycles/' . $this->cycle->id,
            'kind'     => 'ppm_cycle_started',
        ];
    }
}
