<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'تقرير أوامر العمل' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
            color: #333;
            font-size: 12px;
        }
        header {
            border-bottom: 3px solid #007bff;
            padding-bottom: 15px;
            margin-bottom: 20px;
            text-align: center;
        }
        .header-title {
            font-size: 24px;
            font-weight: bold;
            color: #1a5a7a;
            margin-bottom: 5px;
        }
        .header-subtitle {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .header-meta {
            font-size: 11px;
            color: #666;
        }
        h1, h2, h3 {
            text-align: center;
            color: #2c3e50;
            margin: 20px 0 10px;
        }
        .stats-box {
            display: flex;
            justify-content: space-around;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        .stat-item {
            background: #f8f9fa;
            padding: 15px 25px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            text-align: center;
            margin: 5px;
            min-width: 120px;
        }
        .stat-label {
            font-size: 11px;
            color: #666;
            margin-bottom: 5px;
        }
        .stat-value {
            font-size: 20px;
            font-weight: bold;
            color: #007bff;
        }
        .stat-value.green { color: #28a745; }
        .stat-value.red { color: #dc3545; }
        .stat-value.orange { color: #fd7e14; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 10px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 6px 8px;
            text-align: center;
        }
        th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e9ecef;
        }
        .status-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .status-new { background: #17a2b8; color: white; }
        .status-in-process { background: #ffc107; color: #333; }
        .status-closed { background: #28a745; color: white; }
        .status-urgent { background: #dc3545; color: white; }
        .status-hold { background: #6c757d; color: white; }
        footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
            font-size: 10px;
            color: #666;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    <header>
        <div class="header-title">{{ $system_name ?? 'MOI - Forensic Laboratory Maintenance' }}</div>
        <div class="header-subtitle">{{ $title ?? 'تقرير أوامر العمل' }}</div>
        <div class="header-meta">
            الفترة: {{ $start_date ?? '-' }} إلى {{ $end_date ?? '-' }} | 
            تاريخ الإصدار: {{ now()->format('Y-m-d H:i') }}
        </div>
    </header>

    <h2>الإحصائيات العامة</h2>
    <div class="stats-box">
        <div class="stat-item">
            <div class="stat-label">إجمالي أوامر العمل</div>
            <div class="stat-value">{{ $stats['total'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">إصلاحية</div>
            <div class="stat-value">{{ $stats['corrective'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">صيانة وقائية</div>
            <div class="stat-value">{{ $stats['ppm'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">توريد</div>
            <div class="stat-value">{{ $stats['supply'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">خدمات</div>
            <div class="stat-value">{{ $stats['services'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">مغلقة</div>
            <div class="stat-value green">{{ $stats['closed'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">مفتوحة</div>
            <div class="stat-value orange">{{ $stats['open'] ?? 0 }}</div>
        </div>
    </div>

    <h2>تفاصيل أوامر العمل</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>رقم الأمر</th>
                <th>التاريخ</th>
                <th>النوع</th>
                <th>المعدة</th>
                <th>المهندس</th>
                <th>الحالة</th>
                <th>الأولوية</th>
            </tr>
        </thead>
        <tbody>
            @forelse($workorders as $index => $wo)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $wo->no ?? $wo->id }}</td>
                <td>{{ $wo->wo_date ? $wo->wo_date->format('Y-m-d') : '-' }}</td>
                <td>
                    @switch($wo->type)
                        @case('Corrective') إصلاحية @break
                        @case('PPM') صيانة وقائية @break
                        @case('Supply') توريد @break
                        @case('Services') خدمات @break
                        @default {{ $wo->type }}
                    @endswitch
                </td>
                <td>{{ $wo->equipment->code ?? '-' }} / {{ $wo->equipment->equipname->name_en ?? '-' }}</td>
                <td>{{ $wo->engineer->name_en ?? '-' }}</td>
                <td>
                    @switch($wo->wo_status)
                        @case('New') <span class="status-badge status-new">جديد</span> @break
                        @case('In Process') <span class="status-badge status-in-process">قيد التنفيذ</span> @break
                        @case('Closed') <span class="status-badge status-closed">مغلق</span> @break
                        @case('Hold') <span class="status-badge status-hold">معلق</span> @break
                        @case('Urgent') <span class="status-badge status-urgent">عاجل</span> @break
                        @default {{ $wo->wo_status }}
                    @endswitch
                </td>
                <td>{{ $wo->priority ?? 'Normal' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center;">لا توجد بيانات</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <footer>
        {{ $system_name ?? 'MOI - Forensic Laboratory Maintenance' }} | 
        تقرير إلكتروني | صفحة 1
    </footer>
</body>

</html>
