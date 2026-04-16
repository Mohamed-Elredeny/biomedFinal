@extends('layouts.app')

@section('content')

    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>@lang('site.canceledpurchaseorders')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">@lang('site.dashboard')</a></li>
                            <li class="breadcrumb-item active">@lang('site.canceledpurchaseorders')</li>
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
                    <h3 class="card-title">@lang('site.canceledpurchaseorders') <small>{{ $purchaseorders->total() }}</small></h3>

                </div>
                <!-- /.card-header -->
                <div class="card-body">






                    <div class="row">

                        <div class="col-md-4">
                            <a href="{{ route('dashboard.purchaseorders.cancel_report') }}" class="btn btn-primary"
                                target="_blank"> @lang('site.report')</a>

                        </div>



                    </div>




                    <div class="box-body">

                        @if ($purchaseorders->count() > 0)
                            <div class="table-responsive">

                                <table class="table table-hover">

                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>@lang('site.po_no')</th>
                                            <th>@lang('site.po_date')</th>
                                            <th>@lang('site.company')</th>
                                            <th>@lang('site.price')</th>

                                            <th>@lang('site.po_status')</th>



                                            <th>@lang('site.action')</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach ($purchaseorders as $index => $purchaseorder)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>{{ $purchaseorder->po_moh_no }}</td>
                                                <td>{{ $purchaseorder->po_date }}</td>

                                                <td>{{ $purchaseorder->company->name_ar }}</td>
                                                <td>{{ $purchaseorder->po_price }}</td>
                                                <td>{{ $purchaseorder->status }}</td>



                                                <td>
                                                    <a href="{{ route('dashboard.purchaseorders.show', $purchaseorder->id) }}"
                                                        class="btn btn-primary wblue btn-sm" title="@lang('site.show')"> <i
                                                            class="fa fa-eye"></i></a>
                                                    @if ($purchaseorder->status == 'Wait Part')
                                                        <a href="{{ route('dashboard.purchaseorders.edit', $purchaseorder->id) }}"
                                                            class="btn btn-info btn-sm" title="@lang('site.edit')"><i
                                                                class="fa fa-edit"></i> </a>
                                                    @else
                                                        <a href="#" class="btn btn-info btn-sm disabled"><i
                                                                class="fa fa-edit"></i> </a>
                                                    @endif



                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>

                                </table><!-- end of table -->
                                </table>
                                {{ $purchaseorders->links() }}
                            @else
                                <h2>@lang('site.no_data_found')</h2>
                        @endif

                    </div><!-- end of box body -->




        </section><!-- end of content -->

    </div><!-- end of content wrapper -->


@endsection
