<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Used Part Report</title>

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
    <h4 align="center"> Used Parts List</h4>

    <table class="tblcontent">
        <thead>
            <tr>
                <th>#</th>
                <th>Part Name</th>
                <th>Workorder No</th>
                <th>Equipment Code</th>
                <th>Take Part No</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($usedparts as $index => $usedpart)
                <tr>
                    <td> {{ $loop->iteration }}</td>
                    <td>{{ $usedpart->sparepart->name_en }}</td>
                    <td>{{ $usedpart->workorder->id }}</td>
                    <td>{{ $usedpart->equipment->code }}</td>
                    <td>{{ $usedpart->takepart->take_no }}</td>
                    <td>{{ $usedpart->taken_qty }}</td>
                    <td>{{ $usedpart->taken_price }}</td>
                    <td>{{ $usedpart->taken_date ? $usedpart->taken_date->format('d-m-Y') : '' }}</td>
                </tr>
            @endforeach
        </tbody>

    </table>


</body>

</html>
