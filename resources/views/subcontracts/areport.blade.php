<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Equipment Subcontracts List</title>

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
    <h4 align="center">Equipment Subcontracts List</h4>

    <table class="tblcontent">

        <thead>
            <tr>
                <th>#</th>
                <th>Contract No</th>
                <th>Contract Company</th>

                <th>Start Date</th>
                <th>End Date</th>

                <th>Status</th>

                <th>Equipment Count</th>
                <th>Price</th>



            </tr>
        </thead>

        <tbody>
            @foreach ($subcontracts as $index => $subcontract)
                <tr>
                    <td> {{ $loop->iteration }}</td>

                    {{-- <td style='width:30px'>{{ $workorder->id }}</td> --}}
                    <td>{{ $subcontract->contract_no }}</td>
                    <td>{{ $subcontract->company->name_en }}</td>


                    <td>{{ $subcontract->start_date->format('d-m-Y') }} </td>

                    <td>{{ $subcontract->end_date->format('d-m-Y') }} </td>
                    <td>{{ $subcontract->sub_status ? 'Active' : 'Not Active' }}</td>

                    <td style='width:30px'>{{ $subcontract->equipment_count }}</td>

                    <td style='width:30px'>{{ $subcontract->price }}</td>





                </tr>
            @endforeach
        </tbody>

    </table>
</body>

</html>
