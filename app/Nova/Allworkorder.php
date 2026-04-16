<?php
namespace App\Nova;

use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Nova\Actions\ChangeWorkorderStatus;
use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\PrintWorkorder;
use App\Nova\Actions\WorkorderExport;
use App\Nova\Filters\Company;
use App\Nova\Filters\Equipname;
use App\Nova\Filters\Manufacturer;
use App\Nova\Filters\Site;
// use App\Nova\Filters\Department;
// use App\Nova\Filters\Engineer;
use Closure;
use Eminiarts\Tabs\Tab;
use Eminiarts\Tabs\Tabs;
use EomPlus\NovaSignature\Signature;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\HasOne;
use Laravel\Nova\Fields\ID;
use App\Nova\Needpart;
use App\Nova\Usedpart;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class Allworkorder extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Allworkorder>
     */

    // public static $model = \App\Models\Allworkorder::class;
    public static $model = \App\Models\Allworkorder::class;
    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Allworkorders');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Allworkorder');
    }

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];


    //    public static function indexQuery(NovaRequest $request, $query)
    // {
    //     // return $query->where('status', '<>', 'Closed');   replace Closed by Closed
    //     // $role = $request->user()->role;
    //     $role  = $request->user()->roles()->first() ? $request->user()->roles()->first()->name : 'user';
    //     // $query = $query->where('wo_status', '<>', 'Closed');

    //     switch ($role) {
    //         case 'superadmin':
    //         case 'admin':

    //             break;

    //         case 'admin_sector':
    //             $sector = $request->user()->sector->id;
    //             $query  = $query->whereHas('equipment', function ($query) use ($sector) {$query->where('site_id', $sector);});

    //             break;

    //         case 'admin_site':
    //             $site  = $request->user()->site->id;
    //             $query = $query->whereHas('equipment', function ($query) use ($site) {$query->where('site_id', $site);});

    //             break;

    //         case 'engineer':
    //             if ($request->user()->engineer) {
    //                 $eng = $request->user()->engineer->id;

    //                 return $query->where('engineer_id', $eng);
    //             } else {
    //                 return $query->whereRaw('0 = 1');
    //             }

    //             break;
    //         case 'user':
    //             case 'manager' :
    //             if ($site = $request->user()->site) {
    //                 $site = $request->user()->site->id;
    //                 // return $query->where('type', 'Corrective')->whereHas('equipment', function ($query) use ($site) {
    //                 return $query->whereHas('equipment', function ($query) use ($site) {

    //                     $query->where('site_id', $site);
    //                 });
    //             } else {
    //                 if ($dep = $request->user()->department) {
    //                     $dep = $request->user()->department->id;
    //                     // return $query->where('type', 'Corrective')->whereHas('equipment', function ($query) use ($dep) {
    //                     return $query->whereHas('equipment', function ($query) use ($dep) {

    //                         $query->where('department_id', $dep);
    //                     });
    //                 }

    //             }

    //             // if ($dep = $request->user()->department) {
    //             //     $dep = $request->user()->department->id;
    //             //     return $query->where('type', 'Corrective')->whereHas('equipment', function ($query) use ($dep) {
    //             //         $query->where('department_id', $dep);
    //             //     });
    //             // } else {

    //             //     $query->where('wo_status', '<>', 'Closed');
    //             // }

    //             break;
    //     }
    // }


    //  public static function authorizedToCreate($request)
    // {
    //     return false; // This disables the create button
    // }

    // public  function authorizedToUpdate($request)
    // {
    //     // return $request->user()->can('update', self::newModel());
    //     return false; // This disables the create button

    // }

    public function menu(Request $request)
    {
        return parent::menu($request)->withBadge(function () {
            return static::$model::count();
        });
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

    //   public static function label()
    // {

    //     // return __('All Workorders');
    //     return __('Workorders');

    // }

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [

            ID::make(__('WO'), 'id')->sortable(),
            Date::make(__('Work Date'), 'wo_date')->onlyOnIndex()->filterable(),

            DateTime::make(__('Work Date'), 'wo_date')->hideFromIndex()->required()->filterable()->default(now())->readonly()->showOnPreview(),
            Select::make(__('Type'), 'type')->options(
                [
                    'Corrective' => __('Corrective'),
                    'PPM' => __('PPM'),
                    'Supply' => __('Supply'),
                    'Services' => __('Services')
                ]
            )->rules('required')->sortable()->filterable()->readonly(function () {
                return $this->resource->id ? true : false;
            })->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {
                    return false;
                } else {
                    return true;
                }
            }),



            Select::make(__('Type'), 'type')->options([
                'Corrective' => __('Corrective'),
                'Supply' => __('Supply'),
                'Services' => __('Services'),
            ])->rules('required')->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {
                    return true;
                } else {
                    return false;
                }
            }),

            Select::make(__('Equipment'), 'equipment_id')->nullable()->hideFromIndex()->searchable()->canSee(function ($request) {

                if (($request->user()->hasRole('admin')) or ($request->user()->hasRole('superadmin'))) {
                    return true;
                } else {
                    return false;
                }

            })->options(function () {
                return \App\Models\Equipment::with('equipname')->get()->map(function ($eq) {
                    return [
                        'label' => $eq->code . ' - ' . ($eq->equipname->name_en ?? ''),
                        'value' => $eq->id
                    ];
                })->toArray();
            }),

            Select::make(__('Equipment'), 'equipment_id')->nullable()->hideFromIndex()->searchable()->canSee(function ($request) {
                if ($request->user()->hasRole('user') or $request->user()->hasRole('manager') or $request->user()->hasRole('engineer')) {
                    return true;
                } else {
                    return false;
                }
            })->options(function () {
                $user = auth()->user();
                $query = \App\Models\Equipment::with(['equipname', 'site']);
                if ($user->site) {
                    $query->where('site_id', $user->site->id);
                }
                return $query->get()->map(function ($eq) {
                    return [
                        'label' => $eq->code . ' - ' . ($eq->equipname->name_en ?? ''),
                        'value' => $eq->id
                    ];
                })->toArray();
            }),

            Text::make(__('Equip Code'), function () {
                return $this->resource->equipment ? $this->resource->equipment->code : null;
            })->sortable(),

            Text::make(__('Equip Name'), function () {
                return $this->resource->equipment ? $this->resource->equipment->equipname->name_en : null;
            })->sortable(),
            Text::make(__('Manufacture'), function () {
                return $this->resource->equipment ? $this->resource->equipment->manufacturer->name_en : null;
            })->sortable(),
            Text::make(__('Company'), function () {
                return $this->resource->equipment ? $this->resource->equipment->company->name_en : null;
            })->sortable(),

            Text::make(__('Site'), function () {
                return $this->resource->equipment ? $this->resource->equipment->site->name_en : null;
            })->sortable(),

            // Text::make(__('Department'), function () {return $this->resource->equipment ? $this->resource->equipment->department->name_en : null;})->sortable(),

            Text::make(__('Model'), function () {
                return $this->resource->equipment ? $this->resource->equipment->model : null;
            })->hideFromIndex(),
            Text::make(__('Serial No'), function () {
                return $this->resource->equipment ? $this->resource->equipment->serial_number : null;
            })->hideFromIndex(),
            Text::make(__('Install Date'), function () {
                return $this->resource->equipment ? $this->resource->equipment->install_date : null;
            })->hideFromIndex(),
            Text::make(__('Warranty End Date'), function () {
                return $this->resource->equipment ? $this->resource->equipment->warranty_end_date : null;
            })->hideFromIndex(),
            Text::make(__('Supplier Company'), function () {
                return $this->resource->equipment ? $this->resource->equipment->company->name_en : null;
            })->hideFromIndex(),

            new panel(__('Request detail'), [

                Badge::make(__('Priority'), 'priority')->map([

                    'Normal' => 'success',
                    'Urgent' => 'danger',

                ])->onlyOnIndex()->sortable()->filterable(),

                Select::make(__('Priority'), 'priority')->options([
                    'Normal' => __('Normal'),
                    'Urgent' => __('Urgent'),

                ])->withMeta(['value' => 'Normal'])->hideFromIndex()->filterable(),
                // ->readonly(function ($request) {
                //     if ($request->user()->hasRole ('admin') or $request->user()->hasRole ('superadmin')) {return false;}  {return true;};
                // }),

                Badge::make(__('Workorder Status'), 'wo_status')->map([
                    'New' => 'info',
                    'Awaiting Confirmation' => 'warning',
                    'In Process' => 'info',
                    'Need Parts' => 'warning',
                    'Waiting Parts' => 'warning',
                    'External Parts Requested' => 'warning',
                    'Parts Under Review' => 'warning',
                    'Parts Approved' => 'info',
                    'Escalated to Engineer Manager' => 'warning',
                    'Escalated to Central' => 'warning',
                    'Engineer Manager Resolved' => 'success',
                    'Central Engineer Resolved' => 'success',
                    'Hold' => 'warning',
                    'Complete' => 'success',
                    'Closed' => 'success',

                ])->onlyOnIndex()->sortable()->filterable(),

                Select::make(__('Workorder Status'), 'wo_status')
                    ->options([
                        'New' => __('New'),
                        'Awaiting Confirmation' => __('Awaiting Confirmation'),
                        'In Process' => __('In Process'),
                        'Need Parts' => __('Need Parts'),
                        'Waiting Parts' => __('Waiting Parts'),

                        'Complete' => __('Complete'),
                        'Closed' => __('Closed'),

                    ])

                    ->hideFromIndex()->hideWhenCreating()->filterable()->canSee(function ($request) {
                        if ($request->user()->hasRole('admin') or $request->user()->hasRole('admin_sector') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                Select::make(__('Workorder Status'), 'wo_status')

                    ->options([
                        'New' => __('New'),
                        'Awaiting Confirmation' => __('Awaiting Confirmation'),
                        'In Process' => __('In Process'),
                        'Need Parts' => __('Need Parts'),
                        'Waiting Parts' => __('Waiting Parts'),

                        'Complete' => __('Complete'),


                    ])
                    // ->dependsOn(['type'], function (Select $field, NovaRequest $request, $formData) {
                    //     if (in_array($formData->type, ['Supply', 'Services'])) {
                    //         $field->options([
                    //             'New'        => 'New',
                    //             'In Process' => 'In Process',
                    //             'Complete'   => 'Complete',

                    //         ]);
                    //     } else {
                    //         $field->options([
                    //             'New'           => 'New',
                    //             'In Process'    => 'In Process',
                    //             'Need Parts'    => 'Need Parts',
                    //             'Waiting Parts' => 'Waiting Parts',
                    //             'Complete'      => 'Complete',

                    //         ]);
                    //     }
                    // })

                    ->hideFromIndex()->hideWhenCreating()->filterable()->canSee(function ($request) {
                        if ($request->user()->hasRole('engineer')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                // Boolean::make('Is Delayed')->hideFromIndex() ->filterable()   ->sortable(),
                // Badge::make(__('Is Delayed'), 'is_delayed')->sortable()->filterable()
                //     ->map([
                //         1 => 'danger',
                //         0 => 'success',
                //     ])
                //     ->labels([
                //         1 => 'Delayed',
                //         0 => 'Not Delayed',
                //     ]),

                BelongsTo::make(__('User'), 'user', User::class)->hideFromIndex()->hideWhenCreating()->readonly(),

                Trix::make(__('Complain'), 'complain')->rules('required')->alwaysShow(), //->withFiles('public'),
                //  ->readonly(function ($request) {
                //     if ($request->user()->hasRole ('user') or $request->user()->hasRole ('engineer')) {return true;} else {return false;};
                // }),
                File::make(__('Maintenance Request'), 'mreqpdf')->path('workorders'),

                BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)->nullable()->sortable()->filterable()->hideWhenCreating()->readonly(function ($request) {
                    if ($request->user()->hasRole('admin') or $request->user()->hasRole('admin_sector') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {
                        return false;
                    } else {
                        return true;
                    }
                })->relatableQueryUsing(function (NovaRequest $request, Builder $query) {
                    $query->where('eng_status', true);
                }),

                //   Select::make('Engineer','engineer_id')->options( $engineers),

                BelongsTo::make(__('EngGroup'), 'enggroup', Enggroup::class)->nullable()->hideFromIndex()->hideWhenCreating()->readonly(function ($request) {
                    if ($request->user()->hasRole('user') or $request->user()->hasRole('engineer') or $request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }
                }),

            ]),


            new panel(__('Workprder Procedure'), [

                DateTime::make(__('Start Date'), 'wo_start')->nullable()
                    ->rules([
                        function (string $attribute, mixed $value, Closure $fail) {

                            if ($value == null) {
                            } elseif ($value < $this->wo_date) {
                                $fail("The {$attribute} is invalid.");
                            }

                        }
                    ])
                    ->hideWhenCreating()->hideFromIndex()->readonly(function ($request) {
                        if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                DateTime::make(__('Finish Date'), 'wo_finish')
                    ->rules([
                        function (string $attribute, mixed $value, Closure $fail) {
                            if ($value == null) {
                            } elseif ($value < $this->wo_start or $value < $this->wo_date) {
                                $fail("The {$attribute} is invalid.");
                            }
                        }
                    ])
                    ->nullable()->hideWhenCreating()->hideFromIndex()->readonly(function ($request) {
                        if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                // Trix::make(__('Complain'), 'complain')->rules('required')->alwaysShow()->readonly(function ($request) {
                //     if ($request->user()->hasRole ('user') or $request->user()->hasRole ('engineer')) {return true;} else {return false;};
                // }),

                Trix::make(__('Repair'), 'repair')->hideWhenCreating()->alwaysShow()->readonly(function ($request) {
                    if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }
                }),

                BelongsTo::make(__('Failurecode'), 'failurecode', Failurecode::class)->hideWhenCreating()->hideFromIndex()->nullable()->readonly(function ($request) {
                    if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }
                }),

                // File::make(__('Work Order File'), 'wopdf')->path('workorders')->hideWhenCreating()->readonly(function ($request) {
                //     if ($request->user()->hasRole ('user')) {return true;} else {return false;};
                // }),

                //   File::make(__('Work Order File'), 'wopdf')->path('workorders') ->storeAs(function (Request $request) {
                //         return $request->attachment->getClientOriginalName();
                //     })->hideWhenCreating()->readonly(function ($request) {
                //     if ($request->user()->hasRole ('user')) {return true;} else {return false;};
                // }),

                // File::make(__('Work Order File'), 'wopdf')->path('workorders')->hideWhenCreating()->readonly(function ($request) {
                //     if ($request->user()->hasRole('user')) {return true;} else {return false;}
                // }),
                // File::make(__('Agent Work Order File'), 'agentpdf')->path('workorders')->hideWhenCreating()->readonly(function ($request) {
                //     if ($request->user()->hasRole('user')) {return true;} else {return false;}
                // }),

                File::make(__('Work Order File'), 'wopdf')->path('workorders')->hideWhenCreating()->readonly(function ($request) {
                    if ($request->user()->hasRole('user') or $request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }
                }),

                // Text::make('Work Order Preview', function () {
                //     if ($this->wopdf) {
                //         $pdfUrl = asset('storage/' . $this->wopdf);

                //         return "
                //             <div>
                //                 <p class='mb-4'>Click the button below to open PDF in a new tab:</p>
                //                 <a href='{$pdfUrl}' target='_blank' class='btn btn-primary'>
                //                     📄 Open PDF in New Tab
                //                 </a>
                //                 <div class='mt-4'>
                //                     <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
                //                 </div>
                //             </div>
                //         ";
                //     }
                //     return '<p>No PDF file uploaded</p>';
                // })->asHtml()->onlyOnDetail(),

                File::make(__('Agent Work Order File'), 'agentpdf')->path('workorders')->hideWhenCreating(),

                // Text::make('Agent Work Preview', function () {
                //     if ($this->agentpdf) {
                //         $pdfUrl = asset('storage/' . $this->agentpdf);

                //         return;
                //         "  <div>
                //     <p class='mb-4'>Click the button below to open PDF in a new tab:</p>
                //     <a href='{$pdfUrl}' target='_blank' class='btn btn-primary'>
                //         📄 Open PDF in New Tab
                //     </a>
                //     <div class='mt-4'>
                //         <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
                //     </div>
                // </div>   ";
                //     }return '<p>No PDF file uploaded</p>';
                // })->asHtml()->onlyOnDetail(),

            ]),

            HasMany::make(__('Needed Part'), 'needparts', Needpart::class)
                ->canSee(fn($request) => in_array($this->resource->wo_status, [
                    'Need Parts', 
                    'Waiting Parts', 
                    'External Parts Requested', 
                    'Parts Under Review',
                    'Parts Approved'
                ])),

            new panel(__('Needed Parts Files Signatures'), [

                File::make(__('Maintenance Request Signed'), 'mreqsignedpdf')->path('workorders')->hideWhenCreating(),
                File::make(__('Qutaions'), 'qutationspdf')->path('workorders')->hideWhenCreating(),
                Text::make(__('User Name'), 'req_name_user')->hideWhenCreating()
                    ->canSee(function ($request) {
                        if ($request->user()->hasRole('user')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),
                Date::make(__('Date'), 'req_date_user')->hideWhenCreating()
                    ->canSee(function ($request) {
                        if ($request->user()->hasRole('user')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                Signature::make(__('User Signature'), 'req_sign_user')->hideWhenCreating()
                    ->canSee(function ($request) {
                        if ($request->user()->hasRole('user')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                Text::make(__('Manager Name'), 'req_name_manager')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }

                    // if ($request->user()->hasRole('admin') or $request->user()->hasRole('manager') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {return true;} else {return false;}
                }),

                Date::make(__('Date'), 'req_date_manager')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }

                    // if ($request->user()->hasRole('admin') or $request->user()->hasRole('manager') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {return true;} else {return false;}
                }),

                Signature::make(__('Manager Signature'), 'req_sign_manager')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }

                    // if ($request->user()->hasRole('admin') or $request->user()->hasRole('manager') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {return true;} else {return false;}
        
                }),

            ]),

            new panel(__('Used Parts'), [

                HasOne::make(__('Takepart'), 'takepart', Takepart::class)->hideWhenCreating(),

            ]),

            HasMany::make(__('Usedparts'), 'usedparts', Usedpart::class),


            new panel(__('Used Supplies'), [

                HasOne::make(__('Takesupply'), 'takesupply', Takesupply::class)->hideWhenCreating(),

            ]),

            HasMany::make(__('Usedsupplies'), 'usedsupplies', Usedsupply::class),


            new panel(__('Complete Work Signatures'), [

                Text::make(__('Engineer Name'), 'name_eng')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('engineer') or $request->user()->hasRole('admin') or $request->user()->hasRole('superadmin')) {
                        return true;
                    } else {
                        return false;
                    }
                }),

                Date::make(__('Date'), 'date_eng')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('engineer') or $request->user()->hasRole('admin') or $request->user()->hasRole('superadmin')) {
                        return true;
                    } else {
                        return false;
                    }
                }),

                Signature::make(__('Engineer Signature'), 'sign_engineer')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('engineer') or $request->user()->hasRole('admin') or $request->user()->hasRole('superadmin')) {
                        return true;
                    } else {
                        return false;
                    }

                }),

                Text::make(__('User Name'), 'name_user')->hideWhenCreating()
                    ->canSee(function ($request) {
                        if ($request->user()->hasRole('user')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),
                Date::make(__('Date'), 'date_user')->hideWhenCreating()
                    ->canSee(function ($request) {
                        if ($request->user()->hasRole('user')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                Signature::make(__('User Signature'), 'sign_user')->hideWhenCreating()
                    ->canSee(function ($request) {
                        if ($request->user()->hasRole('user')) {
                            return true;
                        } else {
                            return false;
                        }
                    }),

                Text::make(__('Manager Name'), 'name_manager')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }
                    // if ($request->user()->hasRole('admin') or $request->user()->hasRole('manager') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {return true;} else {return false;}
                }),

                Date::make(__('Date'), 'date_manager')->hideWhenCreating()->canSee(function ($request) {
                    if ($request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }
                    // if ($request->user()->hasRole('admin') or $request->user()->hasRole('manager') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {return true;} else {return false;}
                }),

                Signature::make(__('Manager Signature'), 'sign_manager')->hideWhenCreating()->canSee(function ($request) {
                    // if ($request->user()->hasRole('admin') or $request->user()->hasRole('manager') or $request->user()->hasRole('admin_site') or $request->user()->hasRole('superadmin')) {return true;} else {return false;}
                    if ($request->user()->hasRole('manager')) {
                        return true;
                    } else {
                        return false;
                    }


                }),

                //    ->readonly(),
                //    (function ($request) {
                //     if ($request->user()->role == 'engineer') {return true;} else {return false;};
                // }),

                // HasMany::make(__('Needparts'),'needparts',Needpart::class),

            ]),

        ];
        // }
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
        return [
            // new Department(),
            // new Equipname(),
            // new Manufacturer(),
            // new Company(),
        ];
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
            (new PrintWorkorder)->showInLine(),

            (new WorkorderExport),

            new DownloadPdf,
            // new DownloadFinance ,

        ];
    }
}
