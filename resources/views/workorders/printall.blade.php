<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Work Order</title>

    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 40px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            /* padding: 8px; */
            text-align: left;
            font-size: 0.9em
        }

        th {
            background-color: #f2f2f2;
            /* font-size: 0.9em */
        }

        .tblheader td,
        .tblsignatire td {
            border: :none
        }


        .tblsparepart {
            padding: 8px;
        }

        .checklist-table td,
        .checklist-table th {
            text-align: center;
            padding: 6px;
        }

        .checklist-table td:first-child,
        .checklist-table th:nth-child(2) {
            text-align: left;
        }
    </style>
</head>

<body>
    @foreach ($workorders as $index => $workorder)
        {{-- <div style={{ $index == 0 ? '' : 'page-break-before: always;' }}> --}}
        <div style='page-break-after: always;'>
            @php
                if ($workorder->sign_engineer) {
                    $image_eng = $workorder->sign_engineer; // your base64 encoded
                    $image_eng = str_replace('data:image/png;base64,', '', $image_eng);
                    $image_eng = str_replace(' ', '+', $image_eng);
                    $imageName_eng = 'eng_' . $workorder->id . '.' . 'png';
                    \File::put(storage_path() . '/tmp/' . $imageName_eng, base64_decode($image_eng));
                }
                if ($workorder->sign_user) {
                    $image_user = $workorder->sign_user; // your base64 encoded
                    $image_user = str_replace('data:image/png;base64,', '', $image_user);
                    $image_user = str_replace(' ', '+', $image_user);
                    $imageName_user = 'user' . $workorder->id . '.' . 'png';
                    \File::put(storage_path() . '/tmp/' . $imageName_user, base64_decode($image_user));
                }
                if ($workorder->sign_manager) {
                    $image_manager = $workorder->sign_manager; // your base64 encoded
                    $image_manager = str_replace('data:image/png;base64,', '', $image_manager);
                    $image_manager = str_replace(' ', '+', $image_manager);
                    $imageName_manager = 'manager' . $workorder->id . '.' . 'png';
                    \File::put(storage_path() . '/tmp/' . $imageName_manager, base64_decode($image_manager));
                }
                $spareparts = $workorder->takepart
                    ? ($workorder->takepart->spareparts
                        ? $workorder->takepart->spareparts
                        : null)
                    : null;

                $supplies = $workorder->takesupply
                    ? ($workorder->takesupply->supplies
                        ? $workorder->takesupply->supplies
                        : null)
                    : null;
            @endphp

            @switch ($workorder->type)
                @case('Corrective')
                @case('Supply')

                @case('Services')
                @case('No1')
                    <table class="tblheader">
                        <tr>
                            <td align="left" style="width: 32%;">
                                {{ $project->country_en }}<br>
                                {{ $project->ministry_en }}<br>
                                {{ $project->project_en }}<br>
                                {{ $project->department_en }}<br>
                                {{ $project->contractor_en }}
                            </td>

                            <td align="center" style="width: 32%;">
                                <img src="{{ storage_path('app/public/') . $project->image }}" style="width:120px;">
                            </td>

                            <td align="right" style="width: 32%;">
                                {{ $project->country_ar }}<br>
                                {{ $project->ministry_ar }}<br>
                                {{ $project->project_ar }}<br>
                                {{ $project->department_ar }}<br>
                                {{ $project->contractor_ar }}
                            </td>
                        </tr>
                    </table>

                    <h4 align="center"> WorkOrder No : {{ $workorder->id }}</h4>
                    {{-- <h4 align="center"> WorkOrder No : {{ $workorder->no }}</h4> --}}


                    <table class="details-table">
                        <tr>
                            <th style="width: 20%;"> WO Date: </td>
                            <td style="width: 30%;">{{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '' }} </td>
                            {{-- <td>{{ $workorder->workDate ? $workorder->workDate->format('Y-m-d') : '' }} </td> --}}
                            <th style="width: 20%;"> WO Type: </td>
                            <td style="width: 30%;">{{ $workorder->type }} </td>
                        </tr>
                        <tr>
                            <th> WO Status: </td>
                            <td>{{ $workorder->wo_status }} </td>
                            <th> Site: </td>
                            <td>{{ $workorder->equipment?->site?->name_en ?? '-' }} </td>
                        </tr>
                        <tr>
                            <th> Department: </td>
                            <td>{{ $workorder->equipment?->department?->name_en ?? '-' }} </td>
                            <th> Equipment:</td>
                            <td> {{ $workorder->equipment?->equipname?->name_en ?? '-' }} </td>
                        </tr>
                        <tr>
                            <th> Manuafcture:</td>
                            <td> {{ $workorder->equipment?->manufacturer?->name_en ?? '-' }} </td>
                            <th> Model: </td>
                            <td>{{ $workorder->equipment?->model ?? '-' }} </td>
                        </tr>
                        <tr>
                            <th> SN: </td>
                            <td>{{ $workorder->equipment?->serial_number ?? '-' }} </td>
                            <th> Equip Code: </td>
                            <td>{{ $workorder->equipment?->code ?? '-' }} </td>
                        </tr>
                        <tr>
                            <th> Caller:</td>
                            <td> {{ $workorder->user->name }} </td>
                            <th> Engineer:</td>
                            <td> {{ $workorder->engineer?->name_en ?? '' }} </td>

                        </tr>
                        <tr>
                            <th> Start Date:</td>
                            <td> {{ $workorder->wo_start ? $workorder->wo_start->format('d-m-Y') : '' }} </td>
                            <th> Finish Date:</td>
                            <td> {{ $workorder->wo_finish ? $workorder->wo_finish->format('d-m-Y') : '' }} </td>
                        </tr>
                    </table>
                    {{-- </div> --}}
                    <h5 align="left" style="margin-bottom: 1px;">Complain </h5>
                    <div style=" height: 90px; border: 1px solid #ddd;">
                        <pre style="font-size: 13px;">  {{ strip_tags($workorder->complain) }} </pre>

                    </div>
                    <h5 align="left" style="margin-bottom: 1px;">Repair </h5>
                    <div style=" height: 160px; border: 1px solid #ddd;">
                        <pre style="font-size: 13px;">  {{ strip_tags($workorder->repair) }} </pre>

                    </div>

                    <h5 align="left" style="margin-bottom: 1px;">Spare Part </h5>

                    <div style=" height: 150px; ">
                        <table class="tblsparepart">
                            <thead>
                                <tr style="  height: 10px !important">
                                    <th align="left">#</th>
                                    <th align="left">Part Name</th>
                                    <th align="left">Part Number</th>
                                    <th align="left">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($spareparts)
                                    @foreach ($spareparts as $index => $sparepart)
                                        <tr>
                                            <td> {{ $loop->iteration }} </td>
                                            <td>{{ $sparepart->name_en }}</td>
                                            <td>{{ $sparepart->part_number }}</td>
                                            <td>{{ $sparepart->pivot->taken_qty }} </td>
                                        </tr>
                                    @endforeach
                                @elseif ($supplies)
                                    @foreach ($supplies as $index => $supply)
                                        <tr>
                                            <td> {{ $loop->iteration }} </td>
                                            <td>{{ $supply->name_en }}</td>
                                            <td>{{ $supply->part_number }}</td>
                                            <td>{{ $supply->pivot->taken_qty }} </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr height=20px>
                                        <td> &nbsp;</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr height=20px>
                                        <td> &nbsp;</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    <tr height=20px>
                                        <td>&nbsp; </td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                @endif

                            </tbody>

                        </table>
                    </div>


                    <table class="tblsignatire">
                        <tr>
                            <td style="width: 32%;">
                                Biomedical Eng.<br>
                                Name :{{ $workorder->name_eng }} <br>
                                Date :<br>
                                Signature :<br>
                                {{-- @if ($workorder->sign_engineer)
                                            <img src="{{ storage_path() . '/' . $imageName_eng }}" style="width:180px;">
                                        @endif --}}
                            </td>
                            <td align="left" style="width: 32%;">
                                Department<br>
                                Name : {{ $workorder->name_user }} <br>
                                Date :<br>
                                Signature :<br>

                                {{-- @if ($workorder->sign_user)
                                            <img src="{{ storage_path() . '/' . $imageName_user }}" style="width:180px;">
                                        @endif --}}
                            </td>
                            <td style="width: 32%;">
                                Director<br>
                                Name : {{ $workorder->name_manager }} <br>
                                Date :<br>
                                Signature :<br>
                                {{-- @if ($workorder->sign_manager)
                                            <img src="{{ storage_path() . '/' . $imageName_manager }}" style="width:180px;">
                                        @endif --}}
                            </td>
                        </tr>
                    </table>
                    <table class="tblsignatire">
                        <tr>
                            <td style="width: 32%;">

                                @if ($workorder->sign_engineer)
                                    <img src="{{ storage_path() . '/tmp/' . $imageName_eng }}" style="width:180px;">
                                @endif
                            </td>
                            <td align="left" style="width: 32%;">


                                @if ($workorder->sign_user)
                                    <img src="{{ storage_path() . '/tmp/' . $imageName_user }}" style="width:180px;">
                                @endif
                            </td>
                            <td style="width: 32%;">

                                @if ($workorder->sign_manager)
                                    <img src="{{ storage_path() . '/tmp/' . $imageName_manager }}" style="width:180px;">
                                @endif
                            </td>
                        </tr>
                    </table>
                @break


            @break

            @case('PPM')
                {{-- <div style={{ $index == 0 ? '' : 'page-break-before: always;' }}> --}}

                <table class="tblheader">
                    <tr>
                        <td align="left" style="width: 32%;">
                            {{ $project->country_en }}<br>
                            {{ $project->ministry_en }}<br>
                            {{ $project->project_en }}<br>
                            {{ $project->department_en }}<br>
                            {{ $project->contractor_en }}
                        </td>

                        <td align="center" style="width: 32%;">
                            <img src="{{ storage_path('app/public/') . $project->image }}" style="width:120px;">
                        </td>

                        <td align="right" style="width: 32%;">
                            {{ $project->country_ar }}<br>
                            {{ $project->ministry_ar }}<br>
                            {{ $project->project_ar }}<br>
                            {{ $project->department_ar }}<br>
                            {{ $project->contractor_ar }}
                        </td>
                    </tr>
                </table>

                <h4 align="center"> WorkOrder No : {{ $workorder->id }}</h4>
                {{-- <h4 align="center"> WorkOrder No : {{ $workorder->no }}</h4> --}}


                <table class="details-table">
                    <tr>
                        <th style="width: 20%;"> WO Date: </td>
                        <td style="width: 30%;">{{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '' }} </td>
                        {{-- <td>{{ $workorder->workDate ? $workorder->workDate->format('Y-m-d') : '' }} </td> --}}
                        <th style="width: 20%;"> WO Type: </td>
                        <td style="width: 30%;">{{ $workorder->type }} </td>
                    </tr>
                    <tr>
                        <th> WO Status: </td>
                        <td>{{ $workorder->wo_status }} </td>
                        <th> Site: </td>
                        <td>{{ $workorder->equipment?->site?->name_en ?? '-' }} </td>
                    </tr>
                    <tr>
                        <th> Department: </td>
                        <td>{{ $workorder->equipment?->department?->name_en ?? '-' }} </td>
                        <th> Equipment:</td>
                        <td> {{ $workorder->equipment?->equipname?->name_en ?? '-' }} </td>
                    </tr>
                    <tr>
                        <th> Manuafcture:</td>
                        <td> {{ $workorder->equipment?->manufacturer?->name_en ?? '-' }} </td>
                        <th> Model: </td>
                        <td>{{ $workorder->equipment?->model ?? '-' }} </td>
                    </tr>
                    <tr>
                        <th> SN: </td>
                        <td>{{ $workorder->equipment?->serial_number ?? '-' }} </td>
                        <th> Equip Code: </td>
                        <td>{{ $workorder->equipment?->code ?? '-' }} </td>
                    </tr>
                    <tr>
                        <th> Caller:</td>
                        <td> {{ $workorder->user->name }} </td>
                        <th> Engineer:</td>
                        <td> {{ $workorder->engineer?->name_en ?? '' }} </td>

                    </tr>
                    <tr>
                        <th> Start Date:</td>
                        <td> {{ $workorder->wo_start ? $workorder->wo_start->format('d-m-Y') : '' }} </td>
                        <th> Finish Date:</td>
                        <td> {{ $workorder->wo_finish ? $workorder->wo_finish->format('d-m-Y') : '' }} </td>
                    </tr>
                </table>


                <h4 style="margin-bottom: 1px;"> Checklist </h4>
                <div style=" height: 270px;">

                    <table class="checklist-table">
                        <thead>
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th style="width: 85%;">Procedure</th>
                                <th style="width: 10%;">OK</th>
                            </tr>
                        </thead>
                        <?php $steps = $workorder->equipment?->checklist?->steps ?? collect(); ?>
                        @foreach ($steps as $step)
                            <tr>
                                <td>{{ $loop->iteration }} </td>
                                <td style="text-transform:uppercase;"> {{ $step->name_en }}</td>
                                <td><input type="checkbox"></td>
                            </tr>
                        @endforeach
                    </table>
                </div>

                {{-- <h4 align="left" style="margin-bottom: 1px;">Description </h4>
                            <div style=" height: 100px; border: 1px solid black;">
                                <pre style="font-size: 13px;">  {{ $workorder->repair }} </pre>
                            </div> --}}
                <h4 align="left" style="margin-bottom: 1px;">Spare Part </h4>
                <div style=" height: 150px; ">
                    <table class="tblsparepart">
                        <thead>
                            <tr style="  height: 10px !important">
                                <th align="left">#</th>
                                <th align="left">Part Name</th>
                                <th align="left">Part Number</th>
                                <th align="left">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $spareparts = $workorder->takepart ? ($workorder->takepart->spareparts ? $workorder->takepart->spareparts : null) : null; ?>
                            @if ($spareparts)
                                @foreach ($spareparts as $index => $sparepart)
                                    <tr>
                                        <th> {{ $loop->iteration }} </td>
                                        <th>{{ $sparepart->name_en }}</td>
                                        <th>{{ $sparepart->part_number }}</td>
                                        <th>{{ $sparepart->pivot->taken_qty }} </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr height=20px>
                                    <td> &nbsp;</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                <tr height=20px>
                                    <td> &nbsp;</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                <tr height=20px>
                                    <td>&nbsp; </td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            @endif

                        </tbody>

                    </table>
                </div>


                <table class="tblsignatire">
                    <tr>
                        <td style="width: 32%;">
                            Biomedical Eng.<br>
                            Name :{{ $workorder->name_eng }} <br>
                            Date :<br>
                            Signature :<br>
                            {{-- @if ($workorder->sign_engineer)
                                            <img src="{{ storage_path() . '/' . $imageName_eng }}" style="width:180px;">
                                        @endif --}}
                        </td>
                        <td align="left" style="width: 32%;">
                            Department<br>
                            Name : {{ $workorder->name_user }} <br>
                            Date :<br>
                            Signature :<br>

                            {{-- @if ($workorder->sign_user)
                                            <img src="{{ storage_path() . '/' . $imageName_user }}" style="width:180px;">
                                        @endif --}}
                        </td>
                        <td style="width: 32%;">
                            Director<br>
                            Name : {{ $workorder->name_manager }} <br>
                            Date :<br>
                            Signature :<br>
                            {{-- @if ($workorder->sign_manager)
                                            <img src="{{ storage_path() . '/' . $imageName_manager }}" style="width:180px;">
                                        @endif --}}
                        </td>
                    </tr>
                </table>
                <table class="tblsignatire">
                    <tr>
                        <td style="width: 33%;">

                            @if ($workorder->sign_engineer)
                                <img src="{{ storage_path() . '/tmp/' . $imageName_eng }}" style="width:180px;">
                            @endif
                        </td>
                        <td align="left" style="width: 33%;">


                            @if ($workorder->sign_user)
                                <img src="{{ storage_path() . '/tmp/' . $imageName_user }}" style="width:180px;">
                            @endif
                        </td>
                        <td style="width: 33%;">

                            @if ($workorder->sign_manager)
                                <img src="{{ storage_path() . '/tmp/' . $imageName_manager }}" style="width:180px;">
                            @endif
                        </td>
                    </tr>
                </table>
            @break
        @endswitch
    </div>
@endforeach
</body>

</html>
