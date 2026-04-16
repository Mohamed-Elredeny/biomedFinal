<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Equipment Under Subcontracts List</title>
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
        font-size: 0.8em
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
    <h4 align="center"> Equipment Under Subcontracts List</h4>

    <table class="tblcontent">
        <thead>
            <tr>
                <th>#</th>
                <th>Eq.Code</th>
                <th>Eq. Name</th>
                <th>Manufacturer</th>
                {{-- <th>Model</th>
                <th>SN</th> --}}
                <th>Subcontract No</th>
                <th>Cnmpany</th>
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
            @foreach ($equipments as $index => $equip)
                <tr>
                    <td> {{ $loop->iteration }}</td>
                    <td>{{ $equip->equipment->code }}</td>


                    <td>{{ $equip->equipment->equipname->name_en }}</td>
                    <td>{{ $equip->equipment->manufacturer->name_en }}</td>
                    {{-- <td>{{ $equip->equipment->model }}</td>
                    <td>{{ $equip->equipment->serial_number }}</td> --}}
                    <td>{{ $equip->subcontract->contract_no }}</td>
                    <td>{{ $equip->company->name_en }}</td>

                    <td>{{ $equip->equipment->site->name_en }}</td>
                    <td>{{ $equip->equipment->ppm_no }}</td>
                    <td>{{ $equip->equipment->jan ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->feb ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->march ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->april ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->may ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->june ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->july ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->aug ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->sep ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->oct ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->nov ? 'Y' : '' }}</td>
                    <td>{{ $equip->equipment->dec ? 'Y' : '' }}</td>
                </tr>
            @endforeach
        </tbody>

    </table><!-- end of table -->
</body>

</html>
