<?php

namespace App\Nova;

use App\Models\PrinterModel as PrinterModelModel;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

/**
 * Printers and their cartridges (الطابعات والخراطيش). What is listed here — and
 * active — is what a requester can pick on the ink request form.
 */
class PrinterModel extends Resource
{
    public static $model = PrinterModelModel::class;

    public static $title = 'name';

    public static $search = ['name', 'cartridge'];

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [50, 100, 200];

    public static function label()
    {
        return 'الطابعات والخراطيش / Printers';
    }

    public static function singularLabel()
    {
        return 'طابعة / Printer';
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

    public static function authorizedToCreate(Request $request)
    {
        return static::isAdmin($request);
    }

    public function authorizedToUpdate(Request $request)
    {
        return static::isAdmin($request);
    }

    // Deactivate instead: old requests still name the printer.
    public function authorizedToDelete(Request $request)
    {
        return false;
    }

    public function authorizedToReplicate(Request $request)
    {
        return static::isAdmin($request);
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make('الطابعة / Printer', 'name')->sortable()
                ->rules('required', 'max:255')
                ->creationRules('unique:printer_models,name')
                ->updateRules('unique:printer_models,name,{{resourceId}}'),

            Text::make('الخرطوشة / Cartridge', 'cartridge')->sortable()
                ->rules('required', 'max:255')
                ->help('اكتبها بنفس الشكل المستخدم للطابعات الأخرى التي تأخذ نفس الخرطوشة، ليُحسب رصيدها في صنف واحد بالمخزون. / Spell it exactly as on other printers that take the same cartridge, so the stock is counted as one item.'),

            Boolean::make('طقم ألوان / Colour set', 'is_set')
                ->help('طقم = أسود + سماوي + أرجواني + أصفر / black + cyan + magenta + yellow'),

            Boolean::make('تظهر في نموذج الطلب / Offered on the form', 'active')->default(true)->sortable(),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new DownloadExcel)->withHeadings(),
        ];
    }
}
