<?php

namespace App\Nova;

use App\Models\ContractPayment as ContractPaymentModel;
use App\Nova\Metrics\ContractPaymentFigure;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\Currency;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

/**
 * Contract payment claims (المستخلصات): one row per monthly claim, with the
 * cards above the list showing the contract value, how much has been claimed
 * and paid, and what is still pending. The contract value itself is set on the
 * Project (settings) resource. Admin only.
 */
class ContractPayment extends Resource
{
    public static $model = ContractPaymentModel::class;

    public static $title = 'claim_no';

    public static $search = ['claim_no', 'note'];

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;

    public static function label()
    {
        return 'المستخلصات / Contract payments';
    }

    public static function singularLabel()
    {
        return 'مستخلص / Payment claim';
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        if (empty($request->get('orderBy'))) {
            $query->getQuery()->orders = [];

            return $query->orderByDesc('period_month');
        }

        return $query;
    }

    private static function isAdmin(Request $request): bool
    {
        $user = $request->user();

        return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('superadmin')));
    }

    public static function authorizedToViewAny(Request $request)
    {
        return static::isAdmin($request);
    }

    public function authorizedToView(Request $request)
    {
        return static::isAdmin($request);
    }

    public static function authorizedToCreate(Request $request)
    {
        return static::isAdmin($request);
    }

    public function authorizedToUpdate(Request $request)
    {
        return static::isAdmin($request);
    }

    public function authorizedToDelete(Request $request)
    {
        return static::isAdmin($request);
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('رقم المستخلص / Claim no.', 'claim_no')->sortable()->rules('nullable', 'max:255'),

            Date::make('شهر المستخلص / Month', 'period_month')->sortable()->rules('required')
                ->displayUsing(fn ($value) => $value ? $value->format('Y-m') : '—')
                ->help('أي يوم داخل الشهر الذي يغطيه المستخلص / any day inside the month the claim covers'),

            Currency::make('قيمة المستخلص / Claimed', 'amount_claimed')->currency('SAR')->sortable()->rules('required', 'numeric', 'min:0'),

            Currency::make('الحسميات / Deductions', 'amount_deducted')->currency('SAR')->rules('nullable', 'numeric', 'min:0')
                ->default(0)->hideFromIndex(),

            Currency::make('المصروف / Received', 'amount_received')->currency('SAR')->sortable()->rules('nullable', 'numeric', 'min:0')
                ->default(0),

            Currency::make('المتبقي / Outstanding', function () {
                return $this->resource->outstanding;
            })->currency('SAR')->exceptOnForms(),

            Date::make('تاريخ الصرف / Received on', 'received_at')->nullable()->hideFromIndex(),

            Select::make('الحالة / Status', 'status')->options(ContractPaymentModel::STATUSES)
                ->default('pending')->rules('required')->onlyOnForms(),

            Badge::make('الحالة / Status', 'status')->map([
                'pending' => 'warning',
                'submitted' => 'info',
                'paid' => 'success',
            ])->labels(ContractPaymentModel::STATUSES)->sortable()->filterable(),

            File::make('المرفق / Attachment', 'attachment')->disk('public')->path('contract-payments')->hideFromIndex(),

            Textarea::make('ملاحظات / Notes', 'note')->alwaysShow(),
        ];
    }

    public function cards(NovaRequest $request)
    {
        return [
            (new ContractPaymentFigure('contract'))->width('1/3'),
            (new ContractPaymentFigure('claimed'))->width('1/3'),
            (new ContractPaymentFigure('received'))->width('1/3'),
            (new ContractPaymentFigure('outstanding'))->width('1/3'),
            (new ContractPaymentFigure('remaining'))->width('1/3'),
            (new ContractPaymentFigure('deducted'))->width('1/3'),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new DownloadExcel)->withHeadings()->except('attachment'),
        ];
    }
}
