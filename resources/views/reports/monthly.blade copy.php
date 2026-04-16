<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Hospital Monthly Maintenance Report - {{ $summary['month'] ?? now()->format('F Y') }}</title>
    <style>
        @page {
            margin: 20mm;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            color: #222;
            background: #fff;
            margin: 0;
            font-size: 12px;
        }

        header {
            border-bottom: 2px solid #007bff;
            margin-bottom: 15px;
            padding-bottom: 10px;
        }

        .title {
            font-size: 20px;
            font-weight: 700;
            color: #007bff;
        }

        .subtitle {
            font-size: 15px;
            margin-top: 3px;
        }

        .meta {
            font-size: 11px;
            color: #555;
        }

        .summary {
            display: flex;
            flex-wrap: wrap;
            margin-top: 10px;
        }

        .card {
            flex: 1 1 45%;
            background: #f8f9fb;
            border-radius: 8px;
            padding: 8px 12px;
            margin: 6px;
        }

        .card h3 {
            margin: 0;
            font-size: 14px;
            color: #333;
        }

        .card .value {
            font-size: 18px;
            font-weight: 700;
            color: #0b4fd6;
        }

        h2 {
            color: #007bff;
            font-size: 16px;
            margin-top: 25px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 5px 8px;
            text-align: left;
        }

        th {
            background: #f2f5ff;
            font-weight: bold;
        }

        .bar {
            display: inline-block;
            height: 10px;
            background: #007bff;
        }

        .status {
            display: inline-block;
            padding: 3px 5px;
            border-radius: 4px;
            font-size: 10px;
            color: #fff;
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
            border-top: 1px solid #ddd;
            margin-top: 25px;
            padding-top: 6px;
            font-size: 10px;
            text-align: center;
            color: #555;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    <header>
        <div class="title">Maternity Hospital — Biomedical Engineering Department</div>
        <div class="subtitle">Monthly Maintenance Report — {{ $summary['month'] ?? now()->format('F Y') }}</div>
        <div class="meta">Prepared by CMMS System · Generated: {{ now()->format('d M Y H:i') }}</div>
    </header>

    <!-- Summary KPIs -->
    <section class="summary">
        <div class="card">
            <h3>Total Equipment</h3>
            <div class="value">{{ number_format($summary['equipment_total'] ?? 0) }}</div>
        </div>
        <div class="card">
            <h3>Total Workorders</h3>
            <div class="value">{{ number_format($summary['workorders_total'] ?? 0) }}</div>
        </div>
        <div class="card">
            <h3>Total PPMs (Year)</h3>
            <div class="value">{{ number_format($summary['ppm_total'] ?? 0) }}</div>
        </div>
        <div class="card">
            <h3>Completion Rate</h3>
            <div class="value">{{ $summary['completion_rate'] ?? 0 }}%</div>
        </div>
    </section>

    <!-- Overall Workorder Summary -->
    <h2>Hospital Workorder Overview</h2>
    <table>
        <thead>
            <tr>
                <th>Department</th>
                <th>Total Workorders</th>
                <th>Completed</th>
                <th>Pending</th>
                <th>Completion %</th>
                <th>Chart</th>
            </tr>
        </thead>
        <tbody>
            @php
                // $maxWork = max($departments->pluck('total_workorders')->toArray()) ?: 1;
                $maxWork = 1;
            @endphp
            {{-- @foreach ($departments as $dept)
                @php
                    $completed = $dept->completed_workorders ?? 0;
                    $total = $dept->total_workorders ?? 0;
                    $pending = $total - $completed;
                    $percent = $total ? round(($completed / $total) * 100, 1) : 0;
                @endphp
                <tr>
                    <td>{{ $dept->name }}</td>
                    <td>{{ $total }}</td>
                    <td>{{ $completed }}</td>
                    <td>{{ $pending }}</td>
                    <td>{{ $percent }}%</td>
                    <td><span class="bar" style="width:{{ ($total / $maxWork) * 100 }}%"></span></td>
                </tr>
            @endforeach --}}
        </tbody>
    </table>

    <!-- Page Break before Department Details -->
    <div class="page-break"></div>

    <!-- Department Breakdown -->
    {{-- @foreach ($departments as $dept)
        <h2>{{ $dept->name }} Department</h2>
        <p style="font-size:12px;">
            Total Workorders: <b>{{ $dept->total_workorders ?? 0 }}</b> |
            Completed: <b>{{ $dept->completed_workorders ?? 0 }}</b> |
            Pending: <b>{{ $dept->total_workorders - $dept->completed_workorders ?? 0 }}</b>
        </p>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Issue</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Duration</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($dept->workorders()->latest()->take(10)->get() as $wo)
                    @php
                        $cls = match (strtolower($wo->status)) {
                            'completed' => 'completed',
                            'in progress' => 'inprogress',
                            default => 'pending',
                        };
                    @endphp
                    <tr>
                        <td>{{ $wo->id }}</td>
                        <td>{{ $wo->issue }}</td>
                        <td>{{ ucfirst($wo->priority) }}</td>
                        <td><span class="status {{ $cls }}">{{ ucfirst($wo->status) }}</span></td>
                        <td>{{ $wo->duration ?? '-' }}</td>
                        <td>{{ $wo->created_at->format('d M Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="page-break"></div>
    @endforeach --}}

    <footer>
        Maternity Hospital – Biomedical Department • Automatically generated by CMMS System © {{ now()->year }}
    </footer>
</body>

</html>
