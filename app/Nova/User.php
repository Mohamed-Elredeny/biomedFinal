<?php

namespace App\Nova;

use App\Nova\Actions\ImportUsers;
use App\Nova\Actions\ManageUserAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Gravatar;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Password;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class User extends Resource
{
    public static $model = \App\Models\User::class;
    public static $title = 'name';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [25, 50, 100];

    public static $search = [
        'id', 'name', 'email',
    ];

    public static function label()
    {
        return __('Users');
    }

    public static function singularLabel()
    {
        return __('User');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        // Skip restrictions for associatable/relatable field searches
        if ($request->is('*/associatable/*') || $request->is('*/attachable/*')) {
            return $query;
        }

        $user = $request->user();
        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        switch ($role) {
            case 'superadmin':
                break;
            case 'admin':
            case 'admin_sector':
            case 'admin_site':
                // Admin cannot see superadmin users
                $query->whereDoesntHave('roles', fn($q) => $q->where('name', 'superadmin'));
                break;
            case 'engineer_manager':
                // Engineer Manager sees users in their supervised scope
                if ($user->site) {
                    $query->where('site_id', $user->site->id);
                }
                break;
            case 'manager':
                if ($site = $user->site) {
                    $query->where('site_id', $site->id);
                }
                break;
            default:
                // Regular users can only see themselves
                $query->where('id', $user->id);
                break;
        }

        return $query;
    }

    public function fields(NovaRequest $request)
    {
        return [
            // ── INDEX COLUMNS ──
            ID::make()->sortable(),

            Gravatar::make()->maxWidth(50)->onlyOnIndex(),

            Text::make(__('Name'), 'name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make(__('Email'), 'email')
                ->sortable()
                ->rules('required', 'email', 'max:254')
                ->creationRules('unique:users,email')
                ->updateRules('unique:users,email,{{resourceId}}'),

            // Optional contact mobile — for users and engineers alike.
            Text::make(__('Mobile'), 'mobile')
                ->sortable()
                ->rules('nullable', 'max:30'),

            // Central-Lab specialty / section (optional).
            // The first five map to a Central-Lab section (see
            // User::SPECIALTY_LAB_SECTION): a user carrying one of them, at the
            // Central Lab site, is confined to that section's devices. The rest
            // are support departments and carry no device restriction.
            Select::make(__('Specialty'), 'specialty')
                ->options([
                    'الكيمياء الجنائية'          => 'الكيمياء الجنائية / Forensic Chemistry',
                    'السموم والمخدرات'           => 'السموم والمخدرات / Toxicology & Narcotics',
                    'الفحوص الوراثية'            => 'الفحوص الوراثية / DNA Case Work',
                    'قواعد المعلومات الوراثية'   => 'قواعد المعلومات الوراثية / DNA Data Base',
                    'التسلسل الجيني'             => 'التسلسل الجيني / NGS',
                    'الطب الشرعي'                => 'الطب الشرعي / Forensic Medicine',
                    'الشؤون الإدارية'            => 'الشؤون الإدارية / Administrative Affairs',
                    'الجودة الشاملة'             => 'الجودة الشاملة / Total Quality',
                    'مكتب المدير'                => 'مكتب المدير / Director Office',
                    'الإسناد الفني'              => 'الإسناد الفني / Technical Support',
                ])
                ->displayUsingLabels()
                ->nullable()
                // Required for Central-Lab accounts: the section is what scopes
                // a person to their own devices AND routes the approval chain
                // (Workorder::scopeInSectionOf). An account left blank there
                // silently sees and approves the whole lab.
                ->rules(function (NovaRequest $request) {
                    $site = $request->input('site') ?? $request->input('site_id');

                    if ((int) $site !== \App\Models\Site::CENTRAL_LAB_SITE_ID) {
                        return ['nullable'];
                    }

                    // كبير المهندسين and the lab's engineers cover every section
                    // on purpose, so they stay unscoped — only the requesting
                    // side (user / manager) has to name one.
                    if ($id = $request->resourceId) {
                        $existing = \App\Models\User::find($id);
                        if ($existing && ($existing->hasRole('engineer_manager') || $existing->hasRole('engineer'))) {
                            return ['nullable'];
                        }
                    }

                    return ['required'];
                })
                ->sortable()
                ->filterable()
                ->help(__('أقسام المختبر المركزي الخمسة تُقيّد المستخدم بأجهزة قسمه فقط — إلزامي لمستخدمي ومديري المختبر المركزي')),

            Text::make(__('Roles'), function () {
                return $this->resource->role_names ?: '-';
            })->onlyOnIndex(),

            Text::make(__('Site'), function () {
                return $this->resource->site->name_en ?? '-';
            })->onlyOnIndex(),

            Text::make(__('Department'), function () {
                return $this->resource->department->name_en ?? '-';
            })->onlyOnIndex(),

            // Drives the Nova `viewNova` gate — an Inactive user authenticates
            // fine and is then rejected with a bare 403 by Nova's Authorize
            // middleware, which reads as "login is broken". Kept ON the index
            // (and filterable) so an admin can actually see who is locked out.
            Select::make(__('Status'), 'user_status')
                ->options([
                    1 => __('Active'),
                    0 => __('Inactive'),
                ])
                ->displayUsingLabels()
                ->default(1)
                ->sortable()
                ->filterable()
                ->help(__('غير نشط = يسجل الدخول ثم تظهر له صفحة 403')),

            // ── FORM FIELDS ──
            Password::make(__('Password'), 'password')
                ->onlyOnForms()
                ->creationRules('required', Rules\Password::defaults())
                ->updateRules('nullable', Rules\Password::defaults()),

            Image::make(__('Image'), 'image')
                ->disk('public')
                ->path('users')
                ->nullable()
                ->hideFromIndex(),

            new Panel(__('Organization'), [
                // Not searchable: the lists are small, so load every option up-front
                // and let the admin just pick from the dropdown.
                BelongsTo::make(__('Sector'), 'sector', Sector::class)
                    ->nullable()
                    ->relatableQueryUsing(fn(NovaRequest $request, $query) => $query->orderBy('name_en'))
                    ->hideFromIndex(),

                // The one site that every scope reads. For an engineer it is
                // mirrored to their Region on the Engineers screen and back —
                // see App\Models\User::boot() / Engineer::booted().
                BelongsTo::make(__('Site'), 'site', Site::class)
                    ->nullable()
                    ->relatableQueryUsing(fn(NovaRequest $request, $query) => $query->orderBy('name_en'))
                    ->hideFromIndex()
                    ->help(__('الموقع الوحيد المعتمد — للمهندس يتزامن تلقائياً مع «المنطقة» في شاشة المهندسين')),

                BelongsTo::make(__('Department'), 'department', Department::class)
                    ->nullable()
                    ->relatableQueryUsing(fn(NovaRequest $request, $query) => $query->orderBy('name_en'))
                    ->hideFromIndex(),
            ]),

            // ── ROLES ──
            BelongsToMany::make(__('Roles'), 'roles', Role::class),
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
            (new ManageUserAccess)
                ->canSee(fn($request) => $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin'))
                ->canRun(fn($request) => $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin')),
            (new ImportUsers),
        ];
    }
}
