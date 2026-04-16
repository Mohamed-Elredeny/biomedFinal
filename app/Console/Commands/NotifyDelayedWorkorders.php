<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Workorder;
use App\Notifications\WorkorderDelayNotification;
use Illuminate\Console\Command;

class NotifyDelayedWorkorders extends Command
{
                protected $signature = 'workorders:notify-delayed';
                protected $description = 'Send notifications for workorders open longer than 24 hours';

                public function handle()
                {
                                $delayedWOs = Workorder::whereIn('wo_status', ['New', 'In Process'])
                                                ->where('created_at', '<=', now()->subHours(24))
                                                ->whereNull('closed_at')
                                                ->get();

                                $count = 0;

                                foreach ($delayedWOs as $wo) {
                                                // Don't send duplicate notifications — check if already notified today
                                                $alreadyNotified = \Illuminate\Notifications\DatabaseNotification::where('notifiable_id', $wo->user_id)
                                                                ->where('type', WorkorderDelayNotification::class)
                                                                ->where('created_at', '>=', now()->startOfDay())
                                                                ->whereJsonContains('data->workorder_id', $wo->id)
                                                                ->exists();

                                                if ($alreadyNotified) {
                                                                continue;
                                                }

                                                // Notify the WO creator
                                                if ($wo->user) {
                                                                $wo->user->notify(new WorkorderDelayNotification($wo));
                                                                $count++;
                                                }

                                                // Also notify assigned engineer if any
                                                if ($wo->engineer && $wo->engineer->user) {
                                                                $wo->engineer->user->notify(new WorkorderDelayNotification($wo));
                                                }
                                }

                                $this->info("Sent {$count} delay notifications for workorders open > 24 hours.");
                }
}
