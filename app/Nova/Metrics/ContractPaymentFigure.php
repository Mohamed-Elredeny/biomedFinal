<?php

namespace App\Nova\Metrics;

use App\Models\ContractPayment;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

/** One figure of the contract summary (see ContractPayment::summary()). */
class ContractPaymentFigure extends Value
{
    public $refreshWhenActionRuns = true;

    private const LABELS = [
        'contract'    => 'قيمة العقد / Contract value',
        'claimed'     => 'إجمالي المستخلصات / Claimed',
        'received'    => 'المصروف من الوزارة / Received',
        'outstanding' => 'مستحق لم يُصرف / Outstanding',
        'remaining'   => 'المتبقي من العقد / Remaining',
        'deducted'    => 'الحسميات / Deductions',
    ];

    public function __construct(private string $figure = 'contract')
    {
        parent::__construct();
    }

    public function calculate(NovaRequest $request)
    {
        return $this->result(ContractPayment::summary()[$this->figure] ?? 0)->format('0,0.00')->suffix('SAR');
    }

    public function name()
    {
        return self::LABELS[$this->figure] ?? $this->figure;
    }

    public function uriKey()
    {
        return 'contract-payment-' . $this->figure;
    }
}
