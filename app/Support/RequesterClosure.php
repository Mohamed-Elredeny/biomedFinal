<?php

namespace App\Support;

use App\Models\Workorder;
use App\Nova\Actions\CloseByRequester;
use Illuminate\Support\Facades\Log;
use Laravel\Nova\Notifications\NovaNotification;
use Laravel\Nova\URL;

/**
 * The requester's side of closing a corrective order: telling them the work is
 * finished, reminding them, and closing for them if they never answer.
 */
class RequesterClosure
{
    /**
     * Called whenever a corrective order's status changes. Starts the wait (and
     * notifies the requester) the moment the engineering side finishes, and
     * cancels it if the order goes back into work.
     */
    public static function track(Workorder $workorder): void
    {
        if ($workorder->type !== 'Corrective') {
            return;
        }

        $finished = $workorder->wo_status !== 'Closed' && CloseByRequester::workIsFinished($workorder);

        if ($finished && $workorder->awaiting_requester_at === null) {
            $workorder->forceFill(['awaiting_requester_at' => now(), 'requester_reminded_at' => null])->saveQuietly();

            $days = (int) config('workorders.auto_close_days', 7);
            self::notify(
                $workorder,
                "تم إصلاح العطل في أمر العمل رقم {$workorder->id} — يرجى التأكد من الجهاز ثم «تأكيد الإصلاح وإغلاق الطلب»."
                . ($days > 0 ? " يُغلق تلقائياً بعد {$days} أيام." : '')
                . " / Work order #{$workorder->id} is repaired — please check and close it.",
                'check-circle',
                'success'
            );

            return;
        }

        if (! $finished && $workorder->wo_status !== 'Closed' && $workorder->awaiting_requester_at !== null) {
            // Back in work (needs parts, on hold…): the wait starts over next time.
            $workorder->forceFill(['awaiting_requester_at' => null, 'requester_reminded_at' => null])->saveQuietly();
        }
    }

    public static function remind(Workorder $workorder, int $daysLeft): void
    {
        $workorder->forceFill(['requester_reminded_at' => now()])->saveQuietly();

        self::notify(
            $workorder,
            "تذكير: أمر العمل رقم {$workorder->id} بانتظار إغلاقك — يُغلق تلقائياً بعد {$daysLeft} أيام."
            . " / Reminder: work order #{$workorder->id} is waiting for you to close it.",
            'clock',
            'warning'
        );
    }

    public static function closeAutomatically(Workorder $workorder, int $days): void
    {
        $workorder->update([
            'wo_status'      => 'Closed',
            'closed_at'      => now(),
            'auto_closed_at' => now(),
        ]);

        self::notify(
            $workorder,
            "أُغلق أمر العمل رقم {$workorder->id} تلقائياً لعدم الرد خلال {$days} أيام."
            . " / Work order #{$workorder->id} was closed automatically after {$days} days without a reply.",
            'lock-closed',
            'info'
        );
    }

    private static function notify(Workorder $workorder, string $message, string $icon, string $type): void
    {
        try {
            $requester = $workorder->user;
            if (! $requester) {
                return;
            }

            $requester->notify(
                NovaNotification::make()
                    ->message($message)
                    ->action('فتح الطلب / Open', URL::remote(url(rtrim(config('nova.path'), '/') . '/resources/corrective-workorders/' . $workorder->id)))
                    ->icon($icon)
                    ->type($type)
            );
        } catch (\Throwable $e) {
            Log::warning('RequesterClosure notification failed for WO ' . $workorder->id . ': ' . $e->getMessage());
        }
    }
}
