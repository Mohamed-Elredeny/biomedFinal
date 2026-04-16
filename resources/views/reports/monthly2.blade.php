<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Monthly Maintenance Report - Maternity Hospital</title>

    <style>
        @page {
            margin: 20mm;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            color: #222;
            background: #fff;
            margin: 0;
        }

        .page {
            width: 100%;
            padding: 0;
        }

        header {
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .title {
            font-size: 20px;
            font-weight: 700;
            color: #007bff;
        }

        .subtitle {
            font-size: 16px;
            margin-top: 4px;
        }

        .meta {
            font-size: 12px;
            color: #555;
            margin-top: 4px;
        }

        .summary-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
        }

        .summary-card {
            flex: 1 1 22%;
            background: #f8f9fb;
            border-radius: 8px;
            text-align: center;
            padding: 8px;
        }

        .summary-card .num {
            font-size: 18px;
            font-weight: 700;
            color: #0b4fd6;
        }

        .summary-card .label {
            font-size: 12px;
            color: #666;
        }

        h3 {
            font-size: 15px;
            margin: 15px 0 8px;
            color: #333;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 12px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 6px 8px;
            text-align: left;
        }

        th {
            background: #f2f5ff;
        }

        .bar {
            display: inline-block;
            height: 10px;
            background: #007bff;
        }

        .status {
            padding: 3px 6px;
            border-radius: 4px;
            color: #fff;
            font-size: 11px;
            text-transform: capitalize;
        }

        .completed {
            background: #28a745;
        }

        .inprogress {
            background: #f0ad4e;
            color: #222;
        }

        .pending {
            background: #dc3545;
        }

        footer {
            margin-top: 20px;
            font-size: 10px;
            color: #555;
            text-align: center;
            border-top: 1px solid #ddd;
            padding-top: 4px;
        }
    </style>
</head>

<body>
    <div class="page">
        <header>
            <div class="title">Maternity Hospital — Biomedical Department</div>
            <div class="subtitle">Monthly Maintenance Report — {{ $month ?? now()->format('F Y') }}</div>
            <div class="meta">Prepared by CMMS System · Generated: {{ now()->format('d M Y H:i') }}</div>
        </header>

        <!-- Summary -->
        <section class="summary-row">
            <div class="summary-card">
                <div class="num">{{ $ppmCount ?? 0 }}</div>
                <div class="label">PPM of Month</div>
            </div>
            <div class="summary-card">
                <div class="num">{{ $equipmentCount ?? 0 }}</div>
                <div class="label">Equipment</div>
            </div>
            <div class="summary-card">
                <div class="num">{{ $workorderCount ?? 0 }}</div>
                <div class="label">Workorders</div>
            </div>
            <div class="summary-card">
                <div class="num">{{ $purchaseAmount ?? 0 }}</div>
                <div class="label">Purchase Orders Amount</div>
            </div>
        </section>

        <!-- PPM Yearly Table -->
        <h3>PPM Yearly Plan Summary</h3>
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th>PPM Count</th>
                    <th>Chart</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    $ppmData = $ppmYearData ?? [200, 340, 310, 210, 160, 260, 270, 350, 290, 210, 190, 220];
                    $max = max($ppmData) ?: 1;
                @endphp
                @foreach ($months as $i => $m)
                    <tr>
                        <td>{{ $m }}</td>
                        <td>{{ $ppmData[$i] ?? 0 }}</td>
                        <td><span class="bar" style="width:{{ (($ppmData[$i] ?? 0) / $max) * 100 }}%"></span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Tasks per Department -->
        <h3>Tasks per Department</h3>
        <table>
            <thead>
                <tr>
                    <th>Department</th>
                    <th>Tasks</th>
                    <th>Chart</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $dept = $tasksPerDept ?? [
                        'Emergency' => 12,
                        'Surgery' => 9,
                        'Radiology' => 11,
                        'ICU' => 7,
                        'Pharmacy' => 5,
                    ];
                    $maxDept = max($dept) ?: 1;
                @endphp
                @foreach ($dept as $name => $val)
                    <tr>
                        <td>{{ $name }}</td>
                        <td>{{ $val }}</td>
                        <td><span class="bar" style="width:{{ ($val / $maxDept) * 100 }}%"></span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Work Orders Table -->
        <h3>Recent Maintenance Activities</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Department</th>
                    <th>Issue</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Duration</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workorders ?? [] as $wo)
                    @php
                        $class = match (strtolower($wo->status)) {
                            'completed' => 'completed',
                            'in progress' => 'inprogress',
                            default => 'pending',
                        };
                    @endphp
                    <tr>
                        <td>{{ $wo->id }}</td>
                        <td>{{ $wo->department }}</td>
                        <td>{{ $wo->issue }}</td>
                        <td>{{ ucfirst($wo->priority) }}</td>
                        <td><span class="status {{ $class }}">{{ ucfirst($wo->status) }}</span></td>
                        <td>{{ $wo->duration ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:#777;">No records available.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <footer>
            Maternity Hospital – Biomedical Department • Generated by CMMS System
        </footer>
    </div>
</body>

</html>
