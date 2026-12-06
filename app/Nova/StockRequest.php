<?php

namespace App\Nova;

use App\Models\StockRequest as StockRequestModel;
use App\Nova\Actions\ApproveStockRequest;
use App\Nova\Actions\ReceiveStockRequest;
use App\Nova\Actions\RejectStockRequest;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

/**
 * Warehouse replenishment requests (طلبات المخزون). Raised automatically when a
 * Supply work order asks for more than the warehouse holds, or by hand from the
 * inventory list. Receiving one is what adds its lines to stock.
 */
class StockRequest extends Resource
{
    public static $model = StockRequestModel::class;

    public static $title = 'id';

    public static $search = ['id', 'note'];

    public static $with = ['items.supply', 'workorder'];

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;

    public static function label()
    {
        return 'طلبات المخزون / Stock requests';
    }

    public static function singularLabel()
    {
        return 'طلب مخزون / Stock request';
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        if (empty($request->get('orderBy'))) {
            $query->getQuery()->orders = [];

            return $query->orderByDesc('id');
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
        return static::isAdmin($request) || (bool) $request->user()?->hasRole('engineer_manager');
    }

    public function authorizedToView(Request $request)
    {
        return static::authorizedToViewAny($request);
    }

    // Requests are raised through the inventory action (with their lines) or
    // automatically — an empty one made here would have nothing to receive.
    public static function authorizedToCreate(Request $request)
    {
        return false;
    }

    public function authorizedToUpdate(Request $request)
    {
        return static::isAdmin($request) && $this->resource->isOpen();
    }

    public function authorizedToDelete(Request $request)
    {
        return static::isAdmin($request) && $this->resource->status !== 'received';
    }

    public function authorizedToReplicate(Request $request)
    {
        return false;
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make('رقم الطلب / No.', 'id')->sortable(),

            Badge::make('الحالة / Status', 'status')->map([
                'pending' => 'warning',
                'approved' => 'info',
                'received' => 'success',
                'rejected' => 'danger',
            ])->labels(StockRequestModel::STATUSES)->sortable()->filterable(),

            Text::make('البنود / Items', function () {
                return $this->resource->items->map(function ($item) {
                    $line = e(($item->supply?->name_ar ?: $item->supply?->name_en) ?? '—') . ' × ' . (int) $item->qty_requested;
                    if ($this->resource->status === 'received' && (int) $item->qty_received !== (int) $item->qty_requested) {
                        $line .= ' <span style="color:#f59e0b">(استُلم ' . (int) $item->qty_received . ')</span>';
                    }

                    return $line;
                })->implode('<br>');
            })->asHtml()->onlyOnIndex(),

            Text::make('أمر العمل / Work order', function () {
                if (! $this->resource->workorder_id) {
                    return 'يدوي / Manual';
                }

                return '<a class="link-default" href="' . e(\App\Support\Inventory::workorderUrl($this->resource->workorder) ?? '#') . '">#'
                    . (int) $this->resource->workorder_id . '</a>';
            })->asHtml(),

            Text::make('الصرف لأمر العمل / Issued to order', function () {
                $wo = $this->resource->workorder;
                if (! $wo || ! \App\Support\Inventory::tracks($wo)) {
                    return '—';
                }
                try {
                    $owed = array_sum(array_column(\App\Support\Inventory::availability($wo), 'remaining'));
                } catch (\Throwable $e) {
                    return '—';
                }

                return $owed === 0
                    ? '<span style="color:#10b981;font-weight:600">تم الصرف</span>'
                    : '<span style="color:#f59e0b;font-weight:600">باقي ' . $owed . ' وحدة</span>';
            })->asHtml(),

            Textarea::make('ملاحظة / Note', 'note')->alwaysShow()->rules('nullable', 'max:1000'),

            DateTime::make('تاريخ الطلب / Requested at', 'created_at')->sortable()->exceptOnForms()->filterable(),

            new Panel('التتبع / Tracking', [
                BelongsTo::make('طلب بواسطة / Requested by', 'requester', User::class)->nullable()->exceptOnForms()->hideFromIndex(),
                BelongsTo::make('اعتمد بواسطة / Approved by', 'approver', User::class)->nullable()->exceptOnForms()->hideFromIndex(),
                DateTime::make('تاريخ الاعتماد / Approved at', 'approved_at')->exceptOnForms()->hideFromIndex(),
                BelongsTo::make('استلم بواسطة / Received by', 'receiver', User::class)->nullable()->exceptOnForms()->hideFromIndex(),
                DateTime::make('تاريخ الاستلام / Received at', 'received_at')->exceptOnForms()->sortable(),
            ]),

            HasMany::make('البنود / Items', 'items', StockRequestItem::class),
        ];
    }

    public function actions(NovaRequest $request)
    {
        $isAdmin = fn ($r) => static::isAdmin($r);

        return [
            (new \App\Nova\Actions\ConsolidateStockRequests)->standalone()->canSee($isAdmin)->canRun($isAdmin),
            (new ApproveStockRequest)->showInline()->canSee($isAdmin)
                ->canRun(fn ($r, $model) => static::isAdmin($r) && $model->status === 'pending'),
            (new ReceiveStockRequest)->showInline()->canSee($isAdmin)
                ->canRun(fn ($r, $model) => static::isAdmin($r) && $model->isOpen()),
            (new \App\Nova\Actions\IssueStockRequestToWorkorder)->showInline(),
            (new RejectStockRequest)->canSee($isAdmin)
                ->canRun(fn ($r, $model) => static::isAdmin($r) && $model->isOpen()),
        ];
    }
}
