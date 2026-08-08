<?php

namespace App\Notifications;

use App\Models\PpmCycle;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PpmPendingRemindNotification extends Notification
{
    use Queueable;

    protected int $pendingCount;
    protected PpmCycle $cycle;
    protected ?string $note;

    public function __construct(PpmCycle $cycle, int $pendingCount, ?string $note = null)
    {
        $this->cycle        = $cycle;
        $this->pendingCount = $pendingCount;
        $this->note         = $note;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $base = __('Reminder: :count PPM device(s) still pending for :label.', [
            'count' => $this->pendingCount,
            'label' => $this->cycle->label,
        ]);

        return [
            'title'    => __('PPM Reminder — :label', ['label' => $this->cycle->label]),
            'message'  => $this->note ? $base . "\n\n" . $this->note : $base,
            'count'    => $this->pendingCount,
            'cycle_id' => $this->cycle->id,
            'url'      => '/resources/ppm-cycle-items',
            'kind'     => 'ppm_pending_reminder',
        ];
    }
}
