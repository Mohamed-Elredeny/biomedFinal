<?php

namespace App\Notifications;

use App\Models\Workorder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WorkorderDelayNotification extends Notification
{
                use Queueable;

                protected Workorder $workorder;

                public function __construct(Workorder $workorder)
                {
                                $this->workorder = $workorder;
                }

                public function via($notifiable): array
                {
                                return ['database'];
                }

                public function toArray($notifiable): array
                {
                                $wo = $this->workorder;
                                $hours = now()->diffInHours($wo->created_at);

                                return [
                                                'title' => __('Workorder Delayed — تأخر أمر العمل'),
                                                'message' => __('Workorder #:no has been open for :hours hours without progress. Please provide a delay reason.', [
                                                                'no' => $wo->no ?? $wo->id,
                                                                'hours' => $hours,
                                                ]),
                                                'workorder_id' => $wo->id,
                                                'workorder_type' => $wo->type,
                                                'wo_no' => $wo->no,
                                                'hours_open' => $hours,
                                                'url' => '/resources/' . $this->getResourceUri($wo->type) . '/' . $wo->id,
                                ];
                }

                private function getResourceUri(string $type): string
                {
                                return match ($type) {
                                                'Corrective' => 'corrective-workorders',
                                                'Supply' => 'supply-workorders',
                                                'Services' => 'services-workorders',
                                                'PPM' => 'p-p-m-workorders',
                                                default => 'workorders',
                                };
                }
}
