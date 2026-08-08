<?php

namespace App\Nova;

use App\Models\ServiceProviderEvaluation;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class ServiceProviderEvaluationResource extends Resource
{
    public static $model = ServiceProviderEvaluation::class;
    public static $title = 'provider_name';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [25, 50, 100];
    public static $search = ['provider_name', 'provider_phone', 'service_type'];

    public static function label()        { return __('Service Provider Evaluations'); }
    public static function singularLabel(){ return __('Service Provider Evaluation'); }

    /**
     * Default uriKey on a resource named "FooBarResource" would be
     * "foo-bar-resources" — keep the noisy "Resource" suffix out of the URL.
     */
    public static function uriKey()
    {
        return 'service-provider-evaluations';
    }

    /**
     * Admin-only resource — backs Form 3 (سجل متابعة أداء صيانة/معايرة 1027/3).
     */
    public static function authorizedToCreate(Request $request) { return self::isAdmin($request); }
    public function authorizedToUpdate(Request $request)        { return self::isAdmin($request); }
    public function authorizedToDelete(Request $request)        { return self::isAdmin($request); }
    public function authorizedToView(Request $request)          { return self::isAdmin($request); }
    public static function authorizedToViewAny(Request $request){ return self::isAdmin($request); }
    public static function availableForNavigation(Request $request) { return self::isAdmin($request); }

    protected static function isAdmin(Request $request): bool
    {
        $u = $request->user();
        return $u && ($u->hasRole('admin') || $u->hasRole('superadmin'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Provider Name'), 'provider_name')
                ->sortable()->rules('required')->filterable(),

            Text::make(__('Provider Phone'), 'provider_phone')
                ->sortable()->nullable(),

            Date::make(__('Record Date'), 'record_date')
                ->sortable()->rules('required')->filterable(),

            Text::make(__('Service Type'), 'service_type')
                ->sortable()->rules('required')
                ->help(__('e.g. معايرة(HPLC) / معايرة(GCMS)')),

            Date::make(__('Performance Date'), 'performance_date')
                ->nullable()->hideFromIndex(),

            new Panel(__('Evaluation (max 25 each)'), [
                Number::make(__('Dealing'), 'score_dealing')
                    ->min(0)->max(25)->default(25)->rules('required', 'integer', 'min:0', 'max:25'),
                Number::make(__('Quality'), 'score_quality')
                    ->min(0)->max(25)->default(25)->rules('required', 'integer', 'min:0', 'max:25'),
                Number::make(__('Follow-up'), 'score_followup')
                    ->min(0)->max(25)->default(25)->rules('required', 'integer', 'min:0', 'max:25'),
                Number::make(__('Commitment'), 'score_commitment')
                    ->min(0)->max(25)->default(25)->rules('required', 'integer', 'min:0', 'max:25'),
            ]),

            Number::make(__('Total Score'), fn() => $this->total_score)
                ->onlyOnIndex()->sortable(),

            Text::make(__('Signed By'), 'signed_by')->nullable()->hideFromIndex(),
            Textarea::make(__('Recommendation'), 'recommendation')->nullable()->hideFromIndex(),

            BelongsTo::make(__('Created By'), 'createdBy', User::class)
                ->onlyOnDetail()->nullable(),
        ];
    }

    public function actions(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request)  { return []; }
    public function cards(NovaRequest $request)   { return []; }
}
