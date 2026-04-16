<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'تقرير الأجهزة' }}</title>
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
            min-width: 140px;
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
        .stat-value.purple { color: #6f42c1; }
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
            font-size: 9px;
            font-weight: bold;
        }
        .status-working { background: #28a745; color: white; }
        .status-maintenance { background: #ffc107; color: #333; }
        .status-retired { background: #6c757d; color: white; }
        .status-warranty { background: #6f42c1; color: white; }
        footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>

<body>
    <header>
        <div class="header-title">{{ $system_name ?? 'MOI - Forensic Laboratory Maintenance' }}</div>
        <div class="header-subtitle">{{ $title ?? 'تقرير الأجهزة' }}</div>
        <div class="header-meta">
            تاريخ الإصدار: {{ now()->format('Y-m-d H:i') }}
        </div>
    </header>

    <h2>الإحصائيات العامة</h2>
    <div class="stats-box">
        <div class="stat-item">
            <div class="stat-label">إجمالي الأجهزة</div>
            <div class="stat-value">{{ $stats['total'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">الأجهزة العاملة</div>
            <div class="stat-value green">{{ $stats['working'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">تحت الصيانة</div>
            <div class="stat-value orange">{{ $stats['under_maintenance'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">متقاعدة</div>
            <div class="stat-value red">{{ $stats['retired'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">ضمن الضمان</div>
            <div class="stat-value purple">{{ $stats['warranty'] ?? 0 }}</div>
        </div>
    </div>

    <h2>قائمة الأجهزة</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>الكود</th>
                <th>اسم الجهاز</th>
                <th>الشركة المصنعة</th>
                <th>الموديل</th>
                <th>الموقع</th>
                <th>القسم</th>
                <th>الحالة</th>
                <th>الضمان</th>
            </tr>
        </thead>
        <tbody>
            @forelse($equipments as $index => $eq)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $eq->code ?? '-' }}</td>
                <td>{{ $eq->equipname->name_en ?? '-' }}</td>
                <td>{{ $eq->manufacturer->name_en ?? '-' }}</td>
                <td>{{ $eq->model ?? '-' }}</td>
                <td>{{ $eq->site->name_en ?? '-' }}</td>
                <td>{{ $eq->department->name_en ?? '-' }}</td>
                <td>
                    @switch($eq->equipment_status)
                        @case('Working') <span class="status-badge status-working">يعمل</span> @break
                        @case('Under Maintenance') <span class="status-badge status-maintenance">تحت الصيانة</span> @break
                        @case('Retired') <span class="status-badge status-retired">متقاعد</span> @break
                        @case('Warranty Expired') <span class="status-badge status-warranty">ضمان منتهي</span> @break
                        @default {{ $eq->equipment_status ?? '-' }}
                    @endswitch
                </td>
                <td>
                    @if($eq->warranty && $eq->warranty_end_date && $eq->warranty_end_date->isFuture())
                        <span class="status-badge status-warranty">ساري</span>
                    @else
                        منتهي
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align: center;">لا توجد بيانات</td>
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
