<?php

namespace App\Notifications;

use App\Models\Calibration;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CalibrationStatusNotification extends Notification
{
    use Queueable;

    protected Calibration $calibration;
    protected string $event;

    public function __construct(Calibration $calibration, string $event)
    {
        $this->calibration = $calibration;
        $this->event       = $event;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $deviceCount = $this->calibration->devices()->count();
        $typeLabel   = $this->calibration->type === 'auxiliary'
            ? __('Auxiliary Devices')
            : __('Analysis Devices');

        return [
            'title'          => $this->titleFor($this->event, $typeLabel),
            'message'        => $this->messageFor($this->event, $deviceCount, $typeLabel),
            'kind'           => 'calibration_' . $this->event,
            'calibration_id' => $this->calibration->id,
            'url'            => '/resources/calibration-resources/' . $this->calibration->id,
        ];
    }

    protected function titleFor(string $event, string $typeLabel): string
    {
        return match ($event) {
            'manager_approved' => __('Calibration request approved by Manager — :type', ['type' => $typeLabel]),
            'rejected_manager' => __('Calibration request rejected by Manager'),
            'em_accepted'      => __('Calibration request accepted — waiting for company'),
            'rejected_em'      => __('Calibration request rejected by Engineer Manager'),
            'completed'        => __('Calibration request completed'),
            default            => __('Calibration update'),
        };
    }

    protected function messageFor(string $event, int $deviceCount, string $typeLabel): string
    {
        return match ($event) {
            'manager_approved' => __(':count device(s) — :type. Waiting for Engineer Manager review.', ['count' => $deviceCount, 'type' => $typeLabel]),
            'rejected_manager' => $this->calibration->manager_rejection_note ?? __('Request rejected.'),
            'em_accepted'      => __(':count device(s) on hold pending company assignment.', ['count' => $deviceCount]),
            'rejected_em'      => $this->calibration->em_rejection_note ?? __('Request rejected.'),
            'completed'        => __('Company: :company. :count device(s) certified.', [
                                    'company' => $this->calibration->calibration_company_name ?? '-',
                                    'count'   => $deviceCount,
                                ]),
            default            => '-',
        };
    }
}
