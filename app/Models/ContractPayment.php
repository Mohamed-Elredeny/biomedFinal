<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A monthly payment claim against the maintenance contract (مستخلص): what was
 * claimed for the month, what was deducted, and what the ministry has paid.
 */
class ContractPayment extends Model
{
    // Money, stock requests and settings are audited like work orders are.
    use \App\Traits\LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'period_month'    => 'date',
        'received_at'     => 'date',
        'amount_claimed'  => 'float',
        'amount_deducted' => 'float',
        'amount_received' => 'float',
    ];

    public const STATUSES = [
        'pending'   => 'لم يُرفع / Not submitted',
        'submitted' => 'مرفوع — بانتظار الصرف / Submitted',
        'paid'      => 'تم الصرف / Paid',
    ];

    protected static function booted(): void
    {
        static::creating(function (ContractPayment $payment) {
            $payment->created_by = $payment->created_by ?: auth()->id();
        });
    }

    /** Claimed, less deductions, less what has already been paid. */
    public function getOutstandingAttribute(): float
    {
        return max(0, (float) $this->amount_claimed - (float) $this->amount_deducted - (float) $this->amount_received);
    }

    /**
     * The contract at a glance.
     *
     * @return array{contract:float,claimed:float,deducted:float,received:float,outstanding:float,remaining:float}
     */
    public static function summary(): array
    {
        $contract = (float) (Project::query()->value('contract_value') ?? 0);
        $claimed = (float) static::sum('amount_claimed');
        $deducted = (float) static::sum('amount_deducted');
        $received = (float) static::sum('amount_received');

        return [
            'contract'    => $contract,
            'claimed'     => $claimed,
            'deducted'    => $deducted,
            'received'    => $received,
            'outstanding' => max(0, $claimed - $deducted - $received),   // claimed but not yet paid
            'remaining'   => max(0, $contract - $claimed),               // contract value not yet claimed
        ];
    }
}
