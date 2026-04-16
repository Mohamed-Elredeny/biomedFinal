<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Workorders List</title>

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
        padding: 6px;
        font-size: 0.8em
        }

        /* .table_content thead tr {
            background-color: rgb(127, 161, 228);
            color: white;


        }

        .table_content th {
            padding: 7px;
        }

        .table_content td {
            padding: 5px;
        }

        .table_content tbody tr {
            border: 1px solid gray;
        } */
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
    <h4 align="center">Delayed Workorders Report</h4>
    <table class="tblcontent">

        <thead>
            <tr>
                <th>#</th>
                <th style='width:30px'>WO No</th>
                <th>WO Type</th>

                <th style="width: 8%;">WO Status</th>
                <th>WO Date</th>

                <th>Equip code</th>

                <th>Equip Name</th>
                <th>Manufacturer</th>
                <th>Model</th>
                {{-- <th>SN</th> --}}
                <th>Department</th>


                <th>Engineer</th>


            </tr>
        </thead>

        <tbody>
            @foreach ($workorders as $index => $workorder)
                <tr>
                    <td> {{ $loop->iteration }}</td>

                    <td>{{ $workorder->id }}</td>
                    <td>{{ $workorder->type }}</td>

                    <td>{{ $workorder->wo_status }}</td>
                    <td>{{ $workorder->wo_date->format('d-m-Y') }} </td>



                    <td>{{ $workorder->equipment?->code ?? '-' }}</td>

                    <td>{{ $workorder->equipment?->equipname?->name_en ?? '-' }}</td>
                    <td>{{ $workorder->equipment?->manufacturer?->name_en ?? '-' }}</td>
                    <td>{{ $workorder->equipment?->model ?? '-' }}</td>
                    {{-- <td>{{ $workorder->equipment->serial_number}}</td> --}}
                    <td>{{ $workorder->equipment?->department?->name_en ?? '-' }}</td>


                    <td>{{ $workorder->engineer?->name_en ?? '' }}</td>



                </tr>
            @endforeach
        </tbody>

    </table>
</body>

</html>
