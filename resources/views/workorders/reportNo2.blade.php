<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Work Order</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'XBRiyaz', sans-serif;
        }

        table {
            width: 100%;
        }



        .invoice-box table td {
            padding: 5px;
            vertical-align: top;
        }



        @media only screen and (max-width: 600px) {
            .invoice-box table tr.top table td {
                width: 100%;
                display: block;
                text-align: center;
            }

            .invoice-box table tr.information table td {
                width: 100%;
                display: block;
                text-align: center;
            }

            /* table, th, td {
  border: 1px solid black;
  border-collapse: collapse;
} */
        }

        @media print {
            body {
                width: 21cm;
                height: 29.7cm;
                /* margin: 30mm 45mm 30mm 45mm;  */

            }
        }

        /* .data td{
    width:25%;
   }  */
        .data td:nth-child(1),
        .data td:nth-child(3) {
            font-weight: bold;
            width: 15%;
            font-size: 13px;
        }

        .data td:nth-child(2),
        .data td:nth-child(4) {
            /* font-weight:bold; */
            width: 35%;
            font-size: 12px;
        }

        }
    </style>
</head>

<body>

    <table cellpadding="0" cellspacing="0">
        <tr>
            <td align="left">
                {{ $project->country_en }}<br>
                {{ $project->ministry_en }}<br>
                {{ $project->project_en }}<br>
                {{ $project->department_en }}<br>
                {{ $project->contractor_en }}
            </td>

            <td align="center">
                <img src="{{ storage_path('app/public/') . $project->image }}" style="width:120px;">
            </td>

            <td align="right">
                {{ $project->country_ar }}<br>
                {{ $project->ministry_ar }}<br>
                {{ $project->project_ar }}<br>
                {{ $project->department_ar }}<br>
                {{ $project->contractor_ar }}
            </td>
        </tr>
    </table>

    <h4 align="center"> WorkOrder No : {{ $workorder->id }}</h4>
    <div class="invoice-box  ">
        <table class="data" cellpadding="0" cellspacing="0" style=" border: 1px solid black;width:100%;">
            <tr>
                <td class="strong"> WO Date: </td>
                <td>{{ $workorder->workDate }} </td>
                <td class="strong" align="left"> WO Type: </td>
                <td>{{ $workorder->type }} </td>

            </tr>
            <tr>
                <td> WO Status: </td>
                <td>{{ $workorder->status }} </td>


                <td align="left"> Site: </td>
                <td>{{ $workorder->equipment?->site?->name_en ?? '-' }} </td>



            </tr>
            <tr>
                <td> Department: </td>
                <td>{{ $workorder->equipment?->department?->name_en ?? '-' }} </td>


                <td align="left"> Equipment:</td>
                <td> {{ $workorder->equipment?->equipname?->name_en ?? '-' }} </td>



            </tr>
            <tr>
                <td> Manuafcture:</td>
                <td> {{ $workorder->equipment?->manufacturer?->name_en ?? '-' }} </td>


                <td align="left"> Model: </td>
                <td>{{ $workorder->equipment?->model ?? '-' }} </td>

            </tr>
            <tr>
                <td> SN: </td>
                <td>{{ $workorder->equipment?->serial_number ?? '-' }} </td>

                <td align="left"> Equip Code: </td>
                <td>{{ $workorder->equipment?->code ?? '-' }} </td>
            </tr>
            <tr>
                <td> Caller:</td>
                <td> {{ $workorder->user->name_en }} </td>
                <td> Engineer:</td>
                <td> {{ $workorder->engineer?->name_en ?? '' }} </td>

            </tr>
            <tr>
                <td> Start Date:</td>
                <td> {{ $workorder->startDate }} </td>
                <td> Finish Date:</td>
                <td> {{ $workorder->finishDate }} </td>

            </tr>
        </table>
    </div>
    <h5 align="left" style="margin-bottom: 1px;">Complain </h5>
    <div style=" height: 100px; border: 1px solid black;">
        <pre style="font-size: 13px;">  {{ $workorder->complain }} </pre>

    </div>
    <h5 align="left" style="margin-bottom: 1px;">Repair </h5>
    <div style=" height: 200px; border: 1px solid black;">
        <pre style="font-size: 13px;">  {{ $workorder->repair }} </pre>

    </div>

    <h5 align="left" style="margin-bottom: 1px;">Spare Part </h5>
    <!-- <div class="invoice-box  "  style="margin-bottom: 1px;"> -->
    <div style=" height: 150px; border: 1px solid black;">
        <table class="table table-hover" style="font-size: 12px;">

            <thead>
                <tr>
                    <th align="left">#</th>
                    <th align="left">Part Name</th>
                    <th align="left">Part Number</th>

                    <th align="left">Qty</th>

                </tr>
            </thead>

            <tbody>
                <?php $spareparts = $workorder->spareparts; ?>
                @foreach ($spareparts as $index => $sparepart)
                    <tr>
                        <td> {{ $loop->iteration }} </td>
                        <td>{{ $sparepart->name_en }}</td>
                        <td>{{ $sparepart->part_number }}</td>

                        <td>{{ $sparepart->pivot->qty }} </td>



                    </tr>
                @endforeach
            </tbody>

        </table>
    </div>

    <!-- <div class="invoice-box  "  style="margin-bottom: 1px;"> -->
    <table cellpadding="0" cellspacing="0" style="margin-top:30px">
        <tr>
            <td>
                Biomedical Tech.<br>
                Name :<br>
                Signature :<br>
                Date :<br>
            </td>


            <td>
                Biomedical Eng.<br>
                Name :<br>
                Signature :<br>
                Date :<br>
            </td>
            <td>
                Department<br>
                Name :<br>
                Signature :<br>
                Date :<br>
            </td>
            <td>
                Director<br>
                Name :<br>
                Signature :<br>
                Date :<br>
            </td>
        </tr>


    </table>

</body>

</html>
