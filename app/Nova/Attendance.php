<?php
namespace App\Nova;

use App\Nova\Actions\AttendanceExport;
use App\Nova\Actions\CheckIn;
use App\Nova\Actions\CheckOut;
use App\Nova\Actions\DownloadPdf;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;
use Laravel\Nova\Fields\Badge;

class Attendance extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Attendance>
     */
    public static $model = \App\Models\Attendance::class;

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Attendances');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Attendance');
    }

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];

    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();
        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        switch ($role) {
            case 'superadmin':
            case 'admin':
                break;

            case 'admin_sector':
                if ($user->sector) {
                    $sector = $user->sector->id;
                    $query = $query->where(function ($q) use ($sector) {
                        $q->whereHas('engineer', fn($e) => $e->whereHas('site', fn($s) => $s->where('id', $sector)))
                          ->orWhereHas('user', fn($u) => $u->where('site_id', $sector));
                    });
                }
                break;

            case 'admin_site':
                if ($user->site) {
                    $site = $user->site->id;
                    $query = $query->where(function ($q) use ($site) {
                        $q->whereHas('engineer', fn($e) => $e->whereHas('site', fn($s) => $s->where('id', $site)))
                          ->orWhereHas('user', fn($u) => $u->where('site_id', $site));
                    });
                }
                break;

            case 'engineer':
            case 'engineer_manager':
                if ($user->engineer) {
                    return $query->where('engineer_id', $user->engineer->id);
                }
                return $query->where('user_id', $user->id);

            case 'user':
            case 'manager':
                return $query->where('user_id', $user->id);
        }

        return $query;
    }
    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'id';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id',
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),
            Date::make(__('Attendance Date'), 'date')->min('today')->max('today')->sortable()->filterable()->default(now())
                ->readonly(function ($request) {
                    // V1-003: Lock date field for non-admin roles
                    return !($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
                }),
            // Show name (engineer or user)
            Text::make(__('Name'), function () {
                return $this->resource->owner_name;
            })->onlyOnIndex()->sortable(),

            BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)->nullable()->sortable()->filterable()
                ->hideWhenCreating(function ($request) {
                    return !($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
                })
                ->readonly(function ($request) {
                    return !$request->isCreateOrAttachRequest();
                }),

            BelongsTo::make(__('User'), 'user', User::class)->nullable()->sortable()->filterable()
                ->hideWhenCreating(function ($request) {
                    return !($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
                })
                ->readonly(function ($request) {
                    return !$request->isCreateOrAttachRequest();
                }),

            Text::make(__('Site'), function () {
                if ($this->resource->engineer && $this->resource->engineer->site) {
                    return $this->resource->engineer->site->name_en;
                }
                if ($this->resource->user && $this->resource->user->site) {
                    return $this->resource->user->site->name_en;
                }
                return null;
            })->onlyOnIndex(),

            Text::make(__('Eng Group'), function () {
                return $this->resource->engineer && $this->resource->engineer->enggroup ? $this->resource->engineer->enggroup->name_en : null;
            })->onlyOnIndex(),

            // DateTime::make(__('Check In'),'check_in')->nullable()->displayUsing(function ($value) {
            //     return $value->format('H:i');
            // })->exceptOnForms(),

            // Text::make(__('Check In'),'check_in')->nullable()->resolveUsing(function ($date) {
            //     $timestamp = new \DateTime($date);
            //     return $timestamp->format('H:i');
            // })->rules('date_format:"H:i"')->withMeta(['extraAttributes' => ['type' => 'time']]) , //->onlyOnForms(),

            //  DateTime::make(__('Check Out'),'check_out')->nullable()->displayUsing(function ($value) {

            //     return $value ? $value->format('H:i'):null;
            // })->exceptOnForms(),

            // Text::make(__('Check Out'),'check_out')->nullable()->resolveUsing(function ($date) {
            //     $timestamp = new \DateTime($date);
            //     return $timestamp->format('H:i');
            // })->rules('date_format:"H:i"')->withMeta(['extraAttributes' => ['type' => 'time']]) , //->onlyOnForms(),

            Text::make(__('Check In'), 'check_in')
                ->nullable()
                ->resolveUsing(function ($value) {
                    // Only attempt to format if the value exists to avoid "null" errors
                    return $value ? \Carbon\Carbon::parse($value)->format('H:i') : null;
                })
                ->fillUsing(function ($request, $model, $attribute, $requestAttribute) {
                    // Ensure we only save the H:i part to the database
                    $model->{$attribute} = $request->input($requestAttribute);
                })
                ->withMeta([
                    'extraAttributes' => [
                        'type' => 'time',
                        'step' => 60, // Allows minute-by-minute selection
                    ]
                ])
                ->rules('nullable', 'date_format:H:i')
                // V1-003: Lock manual editing for non-admin roles
                ->readonly(function ($request) {
                    return !($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
                }),

            Text::make(__('Check Out'), 'check_out')
                ->nullable()
                ->resolveUsing(function ($value) {
                    return $value ? \Carbon\Carbon::parse($value)->format('H:i') : null;
                })
                ->fillUsing(function ($request, $model, $attribute, $requestAttribute) {
                    $model->{$attribute} = $request->input($requestAttribute);
                })
                ->withMeta(['extraAttributes' => ['type' => 'time']])
                ->rules('nullable', 'date_format:H:i')
                // V1-003: Lock manual editing for non-admin roles
                ->readonly(function ($request) {
                    return !($request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'));
                }),

            Select::make(__('Attendance Status'), 'status')

                ->options([
                    'Present' => 'Present',
                    'Absent' => 'Absent',
                    'Late' => 'Late',
                    'Leave' => 'Leave',
                    'Half Day' => 'Half Day',

                ])->nullable()->hideWhenCreating()->filterable()->canSee(function ($request) {
                    if ($request->user()->hasRole('admin') or $request->user()->hasRole('superadmin')) {
                        return true;
                    } else {
                        return false;
                    }
                }),

            Trix::make(__('Note'), 'note')->nullable()->alwaysShow(), //->withFiles('public'),
            //  ->readonly(function ($request) {
            //     if ($request->user()->hasRole ('user') or $request->user()->hasRole ('engineer')) {return true;} else {return false;};
            // }),
            //    File::make(__('Attched File'), 'attchedpdf')->path('attendances'),

        ];
    }

    /**
     * Get the cards available for the request.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function cards(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function filters(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function lenses(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function actions(NovaRequest $request)
    {
        return [
            (new CheckIn)::make()->standalone()->canRun(function (NovaRequest $request) {
                return true;
            }),
            (new CheckOut)::make()->standalone()->canRun(function (NovaRequest $request) {
                return true;
            }),
            (new Checkin)::make(),
            (new Checkout)::make(),
            (new AttendanceExport)::make()->canRun(function (NovaRequest $request) {
                return (true);
            }),

            (new DownloadPdf)->canRun(function (NovaRequest $request) {
                return (true);
            }),

            // V1-015: Export to Excel
            (new DownloadExcel)->withHeadings()->askForFilename()->askForWriterType(),

        ];
    }
}
