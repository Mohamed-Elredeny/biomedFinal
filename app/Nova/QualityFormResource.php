<?php

namespace App\Nova;

use App\Nova\Actions\ApproveQualityForm;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class QualityFormResource extends Resource
{
    public static $model = \App\Models\QualityForm::class;
    public static $title = 'form_no';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;

    public static $search = ['id', 'form_no', 'title', 'form_template'];

    public static function label()
    {
        return __('Quality Forms');
    }

    public static function singularLabel()
    {
        return __('Quality Form');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Form No'), 'form_no')
                ->readonly()
                ->sortable()
                ->exceptOnForms(),

            Select::make(__('Form Type'), 'form_type')
                ->options([
                    'calibration' => __('Calibration'),
                    'maintenance' => __('Maintenance'),
                ])
                ->rules('required')
                ->filterable()
                ->displayUsingLabels(),

            Select::make(__('Form Template'), 'form_template')
                ->options([
                    'CAL-001' => 'CAL-001',
                    'CAL-002' => 'CAL-002',
                    'CAL-003' => 'CAL-003',
                    'MNT-001' => 'MNT-001',
                    'MNT-002' => 'MNT-002',
                    'MNT-003' => 'MNT-003',
                    'MNT-004' => 'MNT-004',
                    'MNT-005' => 'MNT-005',
                    'MNT-006' => 'MNT-006',
                    'MNT-007' => 'MNT-007',
                ])
                ->rules('required')
                ->filterable()
                ->displayUsingLabels(),

            Text::make(__('Title'), 'title')
                ->rules('required', 'max:255')
                ->sortable(),

            Text::make(__('Title (Arabic)'), 'title_ar')
                ->nullable()
                ->hideFromIndex(),

            BelongsTo::make(__('Equipment'), 'equipment', Equipment::class)
                ->searchable()
                ->rules('required'),

            Code::make(__('Form Data'), 'form_data')
                ->json()
                ->nullable()
                ->hideFromIndex(),

            Badge::make(__('Status'), 'status')
                ->map([
                    'Draft' => 'info',
                    'Pending Approval' => 'warning',
                    'Approved' => 'success',
                    'Rejected' => 'danger',
                ])
                ->filterable()
                ->sortable(),

            File::make(__('Form PDF'), 'form_pdf')
                ->disk('public')
                ->path('quality-forms')
                ->nullable(),

            BelongsTo::make(__('Created By'), 'creator', User::class)
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable(),

            BelongsTo::make(__('Approved By'), 'approver', User::class)
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable(),

            DateTime::make(__('Approved At'), 'approved_at')
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable(),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable()
                ->alwaysShow(),
        ];
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function filters(NovaRequest $request)
    {
        return [];
    }

    public function lenses(NovaRequest $request)
    {
        return [];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new ApproveQualityForm)->canSee(function (NovaRequest $request) {
                return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
            }),
        ];
    }
}
