<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>PPM Report</title>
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
    <h4 align="center"> Preventive Maintenance Plan Report</h4>

    <table class="tblcontent">
        <thead>
            <tr>
                <th>#</th>
                <th>Eq.Code</th>
                <th>Eq. Name</th>
                <th>Manufacturer</th>
                <th>Model</th>
                <th>SN</th>
                <th>Site</th>
                <th>PPM No</th>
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
            @foreach ($ppmsrep as $index => $ppm)
                <tr>
                    <td> {{ $loop->iteration }}</td>
                    <td>{{ $ppm->code }}</td>
                    <td>{{ $ppm->equipname->name_en }}</td>
                    <td>{{ $ppm->manufacturer->name_en }}</td>
                    <td>{{ $ppm->model }}</td>
                    <td>{{ $ppm->serial_number }}</td>
                    <td>{{ $ppm->site->name_en }}</td>
                    <td>{{ $ppm->ppm_no }}</td>
                    <td>{{ $ppm->jan ? 'Y' : '' }}</td>
                    <td>{{ $ppm->feb ? 'Y' : '' }}</td>
                    <td>{{ $ppm->march ? 'Y' : '' }}</td>
                    <td>{{ $ppm->april ? 'Y' : '' }}</td>
                    <td>{{ $ppm->may ? 'Y' : '' }}</td>
                    <td>{{ $ppm->june ? 'Y' : '' }}</td>
                    <td>{{ $ppm->july ? 'Y' : '' }}</td>
                    <td>{{ $ppm->aug ? 'Y' : '' }}</td>
                    <td>{{ $ppm->sep ? 'Y' : '' }}</td>
                    <td>{{ $ppm->oct ? 'Y' : '' }}</td>
                    <td>{{ $ppm->nov ? 'Y' : '' }}</td>
                    <td>{{ $ppm->dec ? 'Y' : '' }}</td>
                </tr>
            @endforeach
        </tbody>

    </table><!-- end of table -->
</body>

</html>
