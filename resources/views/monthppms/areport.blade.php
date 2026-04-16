<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Current Month PPM Report</title>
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
        }

        th {
            background-color: #f2f2f2;
            font-size: 0.9em
        }

        .tblheader td,
        .tblsignatire td {
            border: :none
        }

        .tblcontent th {
            text-align: center;
            padding: 6px;
        }

        .tblcontent td,
        {
        text-align: center;
        padding: 4px;

        }
    </style>

</head>

<body>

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
    <h4 align="center"> Current Month PPM Report</h4>

    <table class="tblcontent">
        <thead>
            <tr>
                <th>#</th>
                <th>Eq.Code</th>
                <th>Eq. Name</th>
                <th>Manufacturer</th>
                <th>Model</th>
                <th>Company</th>
                <th>WO No</th>
                <th>WO Status</th>

                {{-- <th>SN</th> --}}
                <th>Site</th>
                {{-- <th>PPM No</th> --}}
                <th>Jan</th>
                <th>Feb</th>
                <th>March</th>
                <th>April</th>
                <th>May</th>
                <th>June</th>
                <th>July</th>
                <th>Aug</th>
                <th>Sep</th>
                <th>Oct</th>
                <th>Nov</th>
                <th>Dec</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($monthppms as $index => $monthppm)
                @php
                    $wo = $monthppm
                        ->workorders()
                        ->whereMonth('wo_date', now()->month)
                        ->where('type', 'PPM')
                        ->whereYear('wo_date', now()->year)
                        ->first();

                    $wostatus = $wo ? $wo->wo_status : 'No Workorder';
                    $wono = $wo ? $wo->id : '';
                @endphp



                <tr>
                    <td> {{ $loop->iteration }}</td>
                    <td>{{ $monthppm->code }}</td>
                    <td>{{ $monthppm->equipname->name_en }}</td>
                    <td>{{ $monthppm->manufacturer->name_en }}</td>
                    <td>{{ $monthppm->model }}</td>
                    <td>{{ $monthppm->company->name_en }}</td>
                    <td>{{ $wono }}</td>
                    <td>{{ $wostatus }}</td>


                    {{-- <td>{{ $ppm->serial_number }}</td> --}}
                    <td>{{ $monthppm->site->name_en }}</td>
                    {{-- <td>{{ $monthppm->ppm_no }}</td> --}}
                    <td>{{ $monthppm->jan ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->feb ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->march ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->april ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->may ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->june ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->july ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->aug ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->sep ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->oct ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->nov ? 'Y' : '' }}</td>
                    <td>{{ $monthppm->dec ? 'Y' : '' }}</td>
                </tr>
            @endforeach
        </tbody>

    </table><!-- end of table -->
</body>

</html>
