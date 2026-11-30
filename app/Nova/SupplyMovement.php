<?php

namespace App\Nova;

use App\Models\SupplyMovement as Movement;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

/** The warehouse ledger (تتبع المخزون) — read-only. */
class SupplyMovement extends Resource
{
    public static $model = Movement::class;

    public static $title = 'id';

    public static $search = ['id', 'note'];

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [50, 100, 200];
    public static $perPageViaRelationship = 20;

    public static function label()
    {
        return 'حركة المخزون / Stock movements';
    }

    public static function singularLabel()
    {
        return 'حركة مخزون / Stock movement';
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        // Newest first unless the user sorted the table themselves.
        if (empty($request->get('orderBy'))) {
            $query->getQuery()->orders = [];

            return $query->orderByDesc('id');
        }

        return $query;
    }

    private static function allowed(Request $request): bool
    {
        $user = $request->user();

        return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')));
    }

    public static function authorizedToViewAny(Request $request)
    {
        return static::allowed($request);
    }

    public function authorizedToView(Request $request)
    {
        return static::allowed($request);
    }

    public static function authorizedToCreate(Request $request)
    {
        return false;
    }

    public function authorizedToUpdate(Request $request)
    {
        return false;
    }

    public function authorizedToDelete(Request $request)
    {
        return false;
    }

    public function authorizedToReplicate(Request $request)
    {
        return false;
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            DateTime::make('التاريخ / Date', 'created_at')->sortable()->filterable(),

            BelongsTo::make('الصنف / Item', 'supply', Supply::class)->sortable()->filterable(),

            Badge::make('النوع / Type', 'type')->map([
                'opening' => 'info',
                'in' => 'success',
                'return' => 'success',
                'out' => 'danger',
                'adjust' => 'warning',
                'stocktake' => 'warning',
            ])->labels(Movement::TYPES)->sortable()->filterable(),

            Number::make('الكمية (+/−) / Qty', 'qty')->sortable()
                ->displayUsing(fn ($value) => ($value > 0 ? '+' : '') . $value),

            Number::make('الرصيد بعد الحركة / Balance', 'balance_after')->sortable(),

            Text::make('أمر العمل / Work order', function () {
                if (! $this->resource->workorder_id) {
                    return '—';
                }

                return '<a class="link-default" href="' . e(url(config('nova.path') . '/resources/supply-workorders/' . $this->resource->workorder_id)) . '">#'
                    . (int) $this->resource->workorder_id . '</a>';
            })->asHtml(),

            BelongsTo::make('المستخدم / User', 'user', User::class)->nullable(),

            Text::make('ملاحظة / Note', 'note'),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new DownloadExcel)->withHeadings(),
        ];
    }
}
