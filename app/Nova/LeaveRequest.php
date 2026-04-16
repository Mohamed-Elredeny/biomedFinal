<?php

namespace App\Nova;

use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class LeaveRequest extends Resource
{
    public static $model = \App\Models\LeaveRequest::class;

    public static $title = 'id';

    public static $search = ['id', 'type', 'status'];

    public static $group = 'Human Resources';

    public static function label()
    {
        return __('Leave Requests');
    }

    public static function singularLabel()
    {
        return __('Leave Request');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();

        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->orWhere('handover_user_id', $user->id);
        });
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make(__('Requester'), 'user', User::class)
                ->default($request->user()?->id)
                ->readonly()
                ->sortable()
                ->filterable(),

            // ── Type: vacation or permission ──
            Select::make(__('Request Type'), 'type')
                ->options([
                    'vacation'   => __('إجازة - Vacation'),
                    'permission' => __('إستئذان - Permission'),
                ])
                ->displayUsingLabels()
                ->rules('required')
                ->sortable()
                ->filterable(),

            // ── Vacation sub-type ──
            Select::make(__('Vacation Type'), 'vacation_type')
                ->options([
                    'sick'      => __('مرضية - Sick'),
                    'emergency' => __('طارئة - Emergency'),
                    'annual'    => __('سنوية - Annual'),
                    'other'     => __('أخرى - Other'),
                ])
                ->displayUsingLabels()
                ->rules('required_if:type,vacation')
                ->dependsOn('type', function (Select $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'vacation') {
                        $field->hide();
                    }
                }),

            Text::make(__('Other Type'), 'other_type_text')
                ->rules('required_if:vacation_type,other', 'max:255')
                ->help(__('Required if type is Other'))
                ->dependsOn(['type', 'vacation_type'], function (Text $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'vacation' || ($formData->vacation_type ?? null) !== 'other') {
                        $field->hide();
                    }
                }),

            // ── Vacation dates ──
            Date::make(__('Date From'), 'date_from')
                ->rules('required_if:type,vacation')
                ->dependsOn('type', function (Date $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'vacation') {
                        $field->hide();
                    }
                }),

            Date::make(__('Date To'), 'date_to')
                ->rules('required_if:type,vacation', 'after_or_equal:date_from')
                ->dependsOn('type', function (Date $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'vacation') {
                        $field->hide();
                    }
                }),

            // ── Permission date + times ──
            Date::make(__('Permission Date'), 'permission_date')
                ->rules('required_if:type,permission')
                ->dependsOn('type', function (Date $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'permission') {
                        $field->hide();
                    }
                }),

            Text::make(__('Time From'), 'time_from')
                ->withMeta(['type' => 'time'])
                ->rules('required_if:type,permission')
                ->dependsOn('type', function (Text $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'permission') {
                        $field->hide();
                    }
                }),

            Text::make(__('Time To'), 'time_to')
                ->withMeta(['type' => 'time'])
                ->rules('required_if:type,permission')
                ->dependsOn('type', function (Text $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'permission') {
                        $field->hide();
                    }
                }),

            // ── Common ──
            Textarea::make(__('Reason'), 'reason')
                ->nullable()
                ->alwaysShow(),

            File::make(__('Attachment'), 'attachment')
                ->path('leave-attachments')
                ->rules('required')
                ->disk('public'),

            // ── Handover (vacation only) ──
            BelongsTo::make(__('Handover Person'), 'handoverUser', User::class)
                ->rules('required_if:type,vacation')
                ->nullable()
                ->searchable()
                ->withSubtitles()
                ->help(__('Users: same site | Engineers: another engineer'))
                ->relatableQueryUsing(function (NovaRequest $request, $query) {
                    $user = $request->user();
                    $query->where('users.id', '!=', $user->id);

                    if ($user->hasRole('engineer') || $user->hasRole('engineer_manager')) {
                        $query->whereHas('engineer');
                    } else {
                        $query->where('site_id', $user->site_id);
                    }

                    return $query;
                })
                ->dependsOn('type', function (BelongsTo $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? null) !== 'vacation') {
                        $field->hide();
                    }
                }),

            // ── Status badges (read-only) ──
            Badge::make(__('Handover Status'), 'handover_status')
                ->map([
                    'pending'  => 'info',
                    'accepted' => 'success',
                    'rejected' => 'danger',
                ])
                ->exceptOnForms(),

            Badge::make(__('Status'), 'status')
                ->map([
                    'pending'           => 'info',
                    'handover_accepted' => 'warning',
                    'admin_approved'    => 'success',
                    'rejected'          => 'danger',
                ])
                ->sortable()
                ->filterable()
                ->exceptOnForms(),

            Text::make(__('Duration'), function () {
                if ($this->type === 'vacation' && $this->date_from && $this->date_to) {
                    $days = $this->date_from->diffInDays($this->date_to) + 1;
                    return $days . ' ' . __('days');
                }
                if ($this->type === 'permission' && $this->time_from && $this->time_to) {
                    return $this->time_from . ' - ' . $this->time_to;
                }
                return '-';
            })->onlyOnIndex(),

            BelongsTo::make(__('Admin Action By'), 'adminActor', User::class)
                ->nullable()
                ->exceptOnForms(),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->exceptOnForms()
                ->nullable(),
        ];
    }

    public static function afterValidation(NovaRequest $request, $validator)
    {
        $user = $request->user();
        $handoverId = $request->input('handoverUser');

        if (!$handoverId || !$user) {
            return;
        }

        $handover = \App\Models\User::find($handoverId);
        if (!$handover) {
            $validator->errors()->add('handoverUser', __('Handover person not found.'));
            return;
        }

        if ((int) $handoverId === $user->id) {
            $validator->errors()->add('handoverUser', __('Cannot select yourself as handover.'));
            return;
        }

        if ($user->hasRole('engineer') || $user->hasRole('engineer_manager')) {
            if (!$handover->engineer) {
                $validator->errors()->add('handoverUser', __('Engineers must select another engineer as handover.'));
            }
        } else {
            if ($user->site_id && (int) $handover->site_id !== (int) $user->site_id) {
                $validator->errors()->add('handoverUser', __('Handover person must be from the same site.'));
            }
        }
    }

    public static function authorizedToCreate(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return false;
        }
        return !$user->hasRole('admin') && !$user->hasRole('superadmin');
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new Actions\AcceptHandover)
                ->canRun(function ($request, $model) {
                    return (int) $model->handover_user_id === (int) $request->user()->id
                        && $model->handover_status === 'pending';
                }),

            (new Actions\RejectHandover)
                ->canRun(function ($request, $model) {
                    return (int) $model->handover_user_id === (int) $request->user()->id
                        && $model->handover_status === 'pending';
                }),

            (new Actions\AdminApproveLeave)
                ->canSee(fn ($request) =>
                    $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin')
                )
                ->canRun(function ($request, $model) {
                    return $model->status === 'handover_accepted';
                }),

            (new Actions\AdminRejectLeave)
                ->canSee(fn ($request) =>
                    $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin')
                )
                ->canRun(function ($request, $model) {
                    return in_array($model->status, ['pending', 'handover_accepted']);
                }),
        ];
    }

    public function filters(NovaRequest $request)
    {
        return [
            new Filters\LeaveRequestStatus,
            new Filters\LeaveRequestType,
        ];
    }
}
