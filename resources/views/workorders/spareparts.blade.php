<!doctype html>
<html>

<head>
                <meta charset="utf-8">
                <title>Spare Parts Request</title>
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
                                                padding: 6px;
                                                text-align: left;
                                                font-size: 0.9em;
                                }

                                th {
                                                background-color: #f2f2f2;
                                }

                                .tblheader td {
                                                border: none;
                                }

                                .total-row {
                                                font-weight: bold;
                                                background-color: #f0f0f0;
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
                                                                <img src="{{ storage_path('app/public/') . $project->image }}"
                                                                                style="width:120px;">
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

                <h3 align="center">Spare Parts Request - WO #{{ $workorder->id }}</h3>

                <table>
                                <tr>
                                                <th style="width: 20%;">WO Date:</th>
                                                <td style="width: 30%;">
                                                                {{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '' }}
                                                </td>
                                                <th style="width: 20%;">WO Type:</th>
                                                <td style="width: 30%;">{{ $workorder->type }}</td>
                                </tr>
                                <tr>
                                                <th>WO Status:</th>
                                                <td>{{ $workorder->wo_status }}</td>
                                                <th>Equipment:</th>
                                                <td>{{ $workorder->equipment?->equipname?->name_en ?? '-' }}
                                                </td>
                                </tr>
                                <tr>
                                                <th>Engineer:</th>
                                                <td>{{ $workorder->engineer?->name_en ?? '' }}</td>
                                                <th>Site:</th>
                                                <td>{{ $workorder->equipment?->site?->name_en ?? '-' }}
                                                </td>
                                </tr>
                </table>

                <h4 style="margin-bottom: 5px;">Required Spare Parts</h4>

                <table>
                                <thead>
                                                <tr>
                                                                <th style="width: 5%;">#</th>
                                                                <th style="width: 30%;">Part Name</th>
                                                                <th style="width: 20%;">Part Number</th>
                                                                <th style="width: 10%;">Qty</th>
                                                                <th style="width: 15%;">Unit Price</th>
                                                                <th style="width: 15%;">Total</th>
                                                </tr>
                                </thead>
                                <tbody>
                                                @if($needparts && $needparts->count() > 0)
                                                                @foreach ($needparts as $needpart)
                                                                                <tr>
                                                                                                <td>{{ $loop->iteration }}</td>
                                                                                                <td>{{ $needpart->part_name ?? '' }}</td>
                                                                                                <td>{{ $needpart->part_number ?? '' }}</td>
                                                                                                <td>{{ $needpart->qty ?? '' }}</td>
                                                                                                <td>{{ $needpart->part_price ?? '' }}</td>
                                                                                                <td>{{ $needpart->total_part_price ?? '' }}</td>
                                                                                </tr>
                                                                @endforeach
                                                @endif

                                                {{-- Empty rows for manual filling --}}
                                                @for ($i = 0; $i < $print; $i++)
                                                                <tr>
                                                                                <td>&nbsp;</td>
                                                                                <td></td>
                                                                                <td></td>
                                                                                <td></td>
                                                                                <td></td>
                                                                                <td></td>
                                                                </tr>
                                                @endfor

                                                <tr class="total-row">
                                                                <td colspan="5" align="right">Total:</td>
                                                                <td>{{ number_format($total, 2) }}</td>
                                                </tr>
                                </tbody>
                </table>

                <br>

                <table style="border: none;">
                                <tr>
                                                <td style="width: 50%; border: none;">
                                                                <strong>Requested By:</strong><br>
                                                                Name:
                                                                {{ $workorder->engineer?->name_en ?? '' }}<br>
                                                                Date: {{ now()->format('d-m-Y') }}<br>
                                                                Request Status:
                                                                <strong>{{ $workorder->wo_status }}</strong>
                                                </td>
                                                <td style="width: 50%; border: none;">
                                                                <strong>Approved By:</strong><br>
                                                                Name: ___________________________<br>
                                                                Date: ___________________________<br>
                                                                Request Status:
                                                                <strong>{{ $workorder->approval_status ?? 'Pending' }}</strong>
                                                </td>
                                </tr>
                </table>
</body>

</html>