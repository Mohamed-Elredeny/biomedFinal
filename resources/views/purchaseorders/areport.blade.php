<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Purchaseorders Report</title>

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
    <h4 align="center"> Purchaseorders List </h4>

    <table class="tblcontent">


        <thead>
            <tr>
                <th> # </th>
                <th>PO MOH No</th>
                <th>PO Company No</th>
                <th>PO Date</th>
                <th>Workorder</th>
                <th>Equip Code</th>
                <th>Equipment</th>
                <th>Manufacturer</th>
                <th>Department</th>
                <th>Delivery Date</th>
                <th>Company</th>
                <th>Price</th>
                <th>Po Status</th>



            </tr>
        </thead>

        <tbody>
            @foreach ($purchaseorders as $index => $purchaseorder)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $purchaseorder->po_moh_no }}</td>
                    <td>{{ $purchaseorder->po_company_no }}</td>

                    <td>{{ $purchaseorder->issueDate ? $purchaseorder->issueDate->format('d-m-Y') : '' }}</td>
                    <td>{{ $purchaseorder->workorder_id }}</td>
                    <td>{{ $purchaseorder->workorder->equipment->code }}</td>
                    <td>{{ $purchaseorder->workorder->equipment->equipname->name_en }}</td>
                    <td>{{ $purchaseorder->workorder->equipment->manufacturer->name_en }}</td>
                    <td>{{ $purchaseorder->workorder->equipment->department->name_en }}</td>
                    <td>{{ $purchaseorder->expDeliveryDate ? $purchaseorder->expDeliveryDate->format('d-m-Y') : '' }}
                    </td>
                    <td>{{ $purchaseorder->company->name_ar }}</td>
                    <td>{{ $purchaseorder->po_price }}</td>
                    <td>{{ $purchaseorder->po_status }}</td>




                </tr>
            @endforeach
        </tbody>

    </table><!-- end of table -->
</body>

</html>
