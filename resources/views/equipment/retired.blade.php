@extends('layouts.app')

@section('content')

    <div class="content-wrapper">
    <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>@lang('site.retiredequipment')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">@lang('site.dashboard')</a></li>
                        <li class="breadcrumb-item active">@lang('site.retiredequipment')</li>
                        </ol>
                    </div>
                </div>
            </div><!-- /.container-fluid -->

            
        </section>

        <section class="content">
        
             @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

             
                
                <div class="card card-default">
                    <div class="card-header">
                        <h3 class="card-title">@lang('site.equipment') <small>{{ $equipments->total() }}</small></h3>

                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">



                    @if ($equipments->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">

                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>@lang('site.equipcode')</th>

                                    <th>@lang('site.equipname')</th>
                                    <th>@lang('site.manufacturer')</th>
                                    <th>@lang('site.model')</th>
                                    <th>@lang('site.serial_number')</th>

                                    <th>@lang('site.site')</th>
                                    <th>@lang('site.department')</th> 
                                    <th>@lang('site.action')</th>
                                </tr>
                            </thead>
                            
                            <tbody>
                                 @foreach ($equipments as $index=>$equipment)
                                <tr>
                                    <td>   {{ $loop->iteration }}</td>


                                    <td>{{ $equipment->code }}</td>
                                    @if ( Config::get('app.locale') == 'ar')

                                    <td>{{ $equipment->equipname->name_ar }}</td>
                                        <td>{{ $equipment->manufacturer->name_ar }}</td>

                                    @elseif ( Config::get('app.locale') == 'en' )

                                    <td>{{ $equipment->equipname->name_en }}</td>
                                        <td>{{ $equipment->manufacturer->name_en }}</td>

                                        @endif
                                    
                                    <td>{{ $equipment->model }}</td>
                                    <td>{{ $equipment->serial_number }}</td>

                                    @if ( Config::get('app.locale') == 'ar')

                                    <td>{{ $equipment->site->name_ar }}</td>
                                    <td>{{ $equipment->department->name_ar }}</td>

                                    @elseif ( Config::get('app.locale') == 'en' )

                                    <td>{{ $equipment->site->name_en }}</td>
                                    <td>{{ $equipment->department->name_en }}</td>

                                    @endif


                                        
                                    
                                    
                                    <td>
                                    <a href="{{ route('dashboard.equipment.show', $equipment->id) }}" class="btn btn-primary wblue btn-sm"  title="@lang('site.show')"><i class="fa fa-eye"></i> </a>
                                    </td>
                                </tr>
                            
                            @endforeach
                            </tbody>

                        </table><!-- end of table -->
                    </table>
                        {{ $equipments->appends(request()->query())->links() }}
                        
                      
                        
                    @else
                        
                        <h2>@lang('site.no_data_found')</h2>
                        
                    @endif

                </div><!-- end of box body -->


            </div><!-- end of box -->

        </section><!-- end of content -->

    </div><!-- end of content wrapper -->


@endsection
