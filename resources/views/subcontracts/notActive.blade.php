@extends('layouts.app')

@section('content')

    <div class="content-wrapper">
    <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>@lang('site.subcontracts')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">@lang('site.dashboard')</a></li>
                        <li class="breadcrumb-item active">@lang('site.subcontracts')</li>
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
                    <h3 class="card-title">@lang('site.subcontracts') <small></small></h3>

                </div>
                <!-- /.card-header -->
                <div class="card-body">

                    <form action="{{ route('dashboard.subcontracts.notActive') }}" method="get">

                        <div class="row">

                            <div class="col-md-4">
                                <input type="text" name="search" class="form-control" placeholder="@lang('site.search')" value="{{ request()->search }}">
                            </div>

                           
                            
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> @lang('site.search')</button>
                                @if (auth()->user()->hasPermission('create_equipment'))
                                    <a href="{{ route('dashboard.subcontracts.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> @lang('site.add')</a>
                                @else
                                    <a href="#" class="btn btn-primary disabled"><i class="fa fa-plus"></i> @lang('site.add')</a>

                                @endif
                              
                            </div>

                        </div>
                       
                            

                           
                            

                            

                           
                    </form><!-- end of form -->

                </div><!-- end of box header -->

                <div class="box-body">

                    @if ($subcontracts->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">

                            <thead>
                            <tr>
                                <th>#</th>
                                <th>@lang('site.contract_no')</th>

                                <th>@lang('site.company')</th>
                                <th>@lang('site.subcontract_price')</th>
                                 <th>@lang('site.start_date')</th>
                                <th>@lang('site.end_date')</th>

                                <th>@lang('site.equipment_count')</th>
                                <!-- <th>@lang('site.department')</th>  -->
                                <th>@lang('site.action')</th>
                            </tr>
                            </thead>
                            
                            <tbody>
                            @foreach ($subcontracts as $index=>$subcontract)
                                <tr>
                                
                                      <td>{{ $loop->iteration }}</td>

                                  {{-- <td>   {{ ($subcontracts ->currentpage()-1) * $subcontracts ->perpage() + $loop->index + 1 }}</td> --}}

                                    <td>{{ $subcontract->contract_no }}</td>
                                    @if ( Config::get('app.locale') == 'ar')
                                    <td>{{ $subcontract->company->name_ar }}</td>
                                    @elseif ( Config::get('app.locale') == 'en' )
                                    <td>{{ $subcontract->company->name_en }}</td>
                                    @endif
                                   
                                    <td>{{ $subcontract->price }}</td>
                                    <td>{{ $subcontract->start_date }}</td>
                                    <td>{{ $subcontract->end_date }}</td>
                                   
                                    <td>{{ $subcontract->equipment_count }}</td>
                                   
                                    <td>
                                        <a href="{{ route('dashboard.subcontracts.show', $subcontract->id) }}" class="btn btn-primary wblue btn-sm" title="@lang('site.show')"><i class="fa fa-eye"></i> </a>

                                        @if (auth()->user()->hasPermission('update_subcontracts'))
                                            <a href="{{ route('dashboard.subcontracts.edit', $subcontract->id) }}" class="btn btn-info btn-sm" title="@lang('site.edit')"><i class="fa fa-edit"></i></a>
                                        @else
                                            <a href="#" class="btn btn-info btn-sm disabled"><i class="fa fa-edit"></i> @lang('site.edit')</a>
                                        @endif
                                        @if (auth()->user()->hasPermission('delete_subcontracts'))
                                            <form action="{{ route('dashboard.subcontracts.destroy', $subcontract->id) }}" method="post" style="display: inline-block">
                                                {{ csrf_field() }}
                                                {{ method_field('delete') }}
                                                <button type="submit" class="btn btn-danger delete btn-sm" title="@lang('site.delete')"><i class="fa fa-trash"></i></button>
                                            </form><!-- end of form -->
                                        @else
                                            <button class="btn btn-danger btn-sm disabled"><i class="fa fa-trash"></i> </button>
                                        @endif
                                      
                                    </td>
                                </tr>
                            
                            @endforeach
                            </tbody>

                        </table><!-- end of table -->
                        </table>
                   
                        
                      
                        
                    @else
                        
                        <h2>@lang('site.no_data_found')</h2>
                        
                    @endif

                </div><!-- end of box body -->


            

        </section><!-- end of content -->

    </div><!-- end of content wrapper -->


@endsection
