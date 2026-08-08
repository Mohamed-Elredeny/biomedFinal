<?php

namespace App\Notifications;

use App\Models\Workorder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PpmConfirmedNotification extends Notification
{
    use Queueable;

    protected Workorder $workorder;
    protected string $engineerName;

    public function __construct(Workorder $workorder, string $engineerName)
    {
        $this->workorder = $workorder;
        $this->engineerName = $engineerName;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $equipCode = $this->workorder->equipment->code ?? '-';

        return [
            'title'         => __('PPM Completed'),
            'message'       => __(':engineer confirmed PPM maintenance for equipment :code (WO #:id).', [
                'engineer' => $this->engineerName,
                'code'     => $equipCode,
                'id'       => $this->workorder->id,
            ]),
            'workorder_id'  => $this->workorder->id,
            'equipment_id'  => $this->workorder->equipment_id,
            'equipment_code'=> $equipCode,
            'engineer'      => $this->engineerName,
            'kind'          => 'ppm_confirmed',
        ];
    }
}
