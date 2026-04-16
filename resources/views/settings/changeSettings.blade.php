@extends('layouts.app')

@section('content')

    <div class="content-wrapper">

        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h3>@lang('site.settings')</h3>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">@lang('site.dashboard')</a></li>

                            <li class="breadcrumb-item active">@lang('site.edit')</li>
                        </ol>
                    </div>
                </div>
            </div><!-- /.container-fluid -->
        </section>


        <!-- <section class="content-header">

                        <h1>@lang('site.users')</h1>

                        <ol class="breadcrumb">
                            <li><a href="{{ route('dashboard.index') }}"><i class="fa fa-dashboard"></i> @lang('site.dashboard')</a></li>

                            <li class="active">@lang('site.edit')</li>
                        </ol>
                    </section> -->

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
                    <h3 class="card-title">@lang('site.edit')</h3>
                </div>
                <!-- /.card-header -->
                <div class="card-body">


                    <form action="{{ route('dashboard.settings.changeSetts') }}" method="get">

                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('site.showPartAlert')</label>
                                    <select class="form-control" name="showPartAlert">

                                        <option value="YES" {{ $settings->showPartAlert == 'YES' ? 'selected' : '' }}>Yes
                                        </option>
                                        <option value="NO" {{ $settings->showPartAlert == 'NO' ? 'selected' : '' }}>No
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('site.showPoAlert')</label>
                                    <select class="form-control" name="showPoAlert">

                                        <option value="YES" {{ $settings->showPoAlert == 'YES' ? 'selected' : '' }}>Yes
                                        </option>
                                        <option value="NO" {{ $settings->showPoAlert == 'NO' ? 'selected' : '' }}>No
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('site.ppmReport')</label>
                                    <select class="form-control" name="ppmReport">
                                        <option value="Corrective"
                                            {{ $settings->ppmReport == 'Corrective' ? 'selected' : '' }}>Corrective Report
                                        </option>
                                        <option value="Checklist"
                                            {{ $settings->ppmReport == 'Checklist' ? 'selected' : '' }}>Checklist Report
                                        </option>
                                        <option value="checkDiscribe"
                                            {{ $settings->ppmReport == 'checkDiscribe' ? 'selected' : '' }}>Checklist
                                            Describtion Report</option>


                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>@lang('site.corReport')</label>
                                    <select class="form-control" name="corReport">
                                        <option value="No1" {{ $settings->corReport == 'No1' ? 'selected' : '' }}>No 1
                                            Report (Eng Dep Director)</option>
                                        <option value="No2" {{ $settings->corReport == 'No2' ? 'selected' : '' }}>No 2
                                            Report (Tech Eng Dep Director)</option>
                                    </select>
                                </div>
                            </div>
                        </div>




                        <div class="form-group">
                            <button type="submit" class="btn btn-primary"> <i class="fa fa-edit"></i>
                                @lang('site.edit')</button>
                        </div>

                    </form><!-- end of form -->

                </div><!-- end of box body -->

            </div><!-- end of box -->

        </section><!-- end of content -->

    </div><!-- end of content wrapper -->

@endsection
