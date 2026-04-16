<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Equipment List</title>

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
        font-size: 0.8em;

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
    <h4 align="center"> Equipment Under Warranty List </h4>

    <table class="tblcontent">

        <thead>
            <tr>
                <th>#</th>
                <th>Equip. Code</th>
                <th>Equip. Name</th>
                <th>Manufacturer</th>
                <th>Model</th>
                <th>S.N.</th>
                <th>Supplier</th>
                <th>Install Date</th>
                <th>Warranty Date</th>
                <th>Department</th>
                {{-- <th>Site</th>  --}}


            </tr>
        </thead>

        <tbody>
            @foreach ($equipments as $index => $equipment)
                <tr>
                    <td> {{ $loop->iteration }}</td>
                    <td>{{ $equipment->code }}</td>
                    <td>{{ $equipment->equipname->name_en }}</td>
                    <td>{{ $equipment->manufacturer->name_en }}</td>
                    <td>{{ $equipment->model }}</td>
                    <td>{{ $equipment->serial_number }}</td>
                    <td>{{ $equipment->company->name_en }}</td>
                    <td>{{ $equipment->install_date ? $equipment->install_date->format('Y-m-d') : '' }}</td>
                    <td>{{ $equipment->warranty_end_date ? $equipment->warranty_end_date->format('Y-m-d') : '' }}</td>
                    <td>{{ $equipment->department->name_en }}</td>
                    {{-- <td>{{ $equipment->site->name_en }}</td> --}}



                </tr>
            @endforeach
        </tbody>

    </table><!-- end of table -->
</body>

</html>
