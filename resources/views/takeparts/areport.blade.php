<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Take Part Report</title>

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
        font-size: 0.8em;
        padding: 6px;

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
    <h4 align="center"> Take Parts List</h4>

    <table class="tblcontent">


        <thead>
            <tr>
                <th>#</th>
                <th style="width: 12%;">Take Part No</th>
                <th style="width: 12%;">Take Part Date</th>
                <th style="width: 12%;">Woekorder No</th>
                <th>Equip code</th>

                <th>Equip Name</th>
                <th>Manufacturer</th>
                <th>Model</th>
                <th>SN</th>
                <th>Site</th>


            </tr>
        </thead>

        <tbody>
            @foreach ($takeparts as $index => $takepart)
                <tr>
                    <td> {{ $loop->iteration }}</td>
                    <td>{{ $takepart->take_no }}</td>
                    <td>{{ $takepart->take_date ? $takepart->take_date->format('d-m-Y') : '' }}</td>

                    <td>{{ $takepart->workorder_id }}</td>

                    <td>{{ $takepart->workorder->equipment->code }}</td>

                    <td>{{ $takepart->workorder->equipment->equipname->name_en }}</td>
                    <td>{{ $takepart->workorder->equipment->manufacturer->name_en }}</td>
                    <td>{{ $takepart->workorder->equipment->model }}</td>
                    <td>{{ $takepart->workorder->equipment->serial_number }}</td>
                    <td>{{ $takepart->workorder->equipment->site->name_en }}</td>


                </tr>
            @endforeach
        </tbody>

    </table><!-- end of table -->


</body>

</html>
