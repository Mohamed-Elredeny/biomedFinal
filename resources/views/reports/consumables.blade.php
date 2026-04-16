<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'تقرير المستهلكات' }}</title>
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
        .status-pending { background: #ffc107; color: #333; }
        .status-approved { background: #28a745; color: white; }
        .status-rejected { background: #dc3545; color: white; }
        .status-closed { background: #6c757d; color: white; }
        .page-break {
            page-break-after: always;
        }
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
        <div class="header-subtitle">{{ $title ?? 'تقرير المستهلكات' }}</div>
        <div class="header-meta">
            الفترة: {{ $start_date ?? '-' }} إلى {{ $end_date ?? '-' }} | 
            تاريخ الإصدار: {{ now()->format('Y-m-d H:i') }}
        </div>
    </header>

    <h2>الإحصائيات العامة</h2>
    <div class="stats-box">
        <div class="stat-item">
            <div class="stat-label">طلبات الأحبار</div>
            <div class="stat-value">{{ $stats['ink_total'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">طلبات الغازات</div>
            <div class="stat-value purple">{{ $stats['gas_total'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">طلبات المستهلكات التقنية</div>
            <div class="stat-value orange">{{ $stats['tech_total'] ?? 0 }}</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">الإجمالي</div>
            <div class="stat-value green">{{ ($stats['ink_total'] ?? 0) + ($stats['gas_total'] ?? 0) + ($stats['tech_total'] ?? 0) }}</div>
        </div>
    </div>

    @if(isset($ink_requests) && $ink_requests->count() > 0)
    <h2>طلبات الأحبار</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>رقم الطلب</th>
                <th>التاريخ</th>
                <th>نوع الحبر</th>
                <th>الكمية</th>
                <th>اللون</th>
                <th>المعده/الاستفيد</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ink_requests as $index => $req)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $req->request_no ?? $req->id }}</td>
                <td>{{ $req->created_at ? $req->created_at->format('Y-m-d') : '-' }}</td>
                <td>{{ $req->ink_type == 'device' ? 'جهاز' : 'مكتب' }}</td>
                <td>{{ $req->quantity ?? '-' }}</td>
                <td>{{ $req->ink_color ?? '-' }}</td>
                <td>{{ $req->ink_type == 'device' ? ($req->equipment->code ?? '-') : ($req->beneficiary_name ?? '-') }}</td>
                <td>
                    @switch($req->status)
                        @case('pending') <span class="status-badge status-pending">قيد الانتظار</span> @break
                        @case('approved') <span class="status-badge status-approved">معتمد</span> @break
                        @case('rejected') <span class="status-badge status-rejected">مرفوض</span> @break
                        @case('closed') <span class="status-badge status-closed">مغلق</span> @break
                        @default {{ $req->status ?? '-' }}
                    @endswitch
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(isset($gas_requests) && $gas_requests->count() > 0)
    <div class="page-break"></div>
    <h2>طلبات الغازات</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>رقم الطلب</th>
                <th>التاريخ</th>
                <th>نوع الغاز</th>
                <th>الكمية</th>
                <th>المعده</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($gas_requests as $index => $req)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $req->request_no ?? $req->id }}</td>
                <td>{{ $req->created_at ? $req->created_at->format('Y-m-d') : '-' }}</td>
                <td>{{ $req->gas_type ?? '-' }}</td>
                <td>{{ $req->quantity ?? '-' }}</td>
                <td>{{ $req->equipment->code ?? '-' }}</td>
                <td>
                    @switch($req->status)
                        @case('pending') <span class="status-badge status-pending">قيد الانتظار</span> @break
                        @case('approved') <span class="status-badge status-approved">معتمد</span> @break
                        @case('rejected') <span class="status-badge status-rejected">مرفوض</span> @break
                        @case('closed') <span class="status-badge status-closed">مغلق</span> @break
                        @default {{ $req->status ?? '-' }}
                    @endswitch
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(isset($tech_requests) && $tech_requests->count() > 0)
    <div class="page-break"></div>
    <h2>طلبات المستهلكات التقنية</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>رقم الطلب</th>
                <th>التاريخ</th>
                <th>اسم المستهلكة</th>
                <th>الكمية</th>
                <th>المعده</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tech_requests as $index => $req)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $req->request_no ?? $req->id }}</td>
                <td>{{ $req->created_at ? $req->created_at->format('Y-m-d') : '-' }}</td>
                <td>{{ $req->consumable_name ?? '-' }}</td>
                <td>{{ $req->quantity ?? '-' }}</td>
                <td>{{ $req->equipment->code ?? '-' }}</td>
                <td>
                    @switch($req->status)
                        @case('pending') <span class="status-badge status-pending">قيد الانتظار</span> @break
                        @case('approved') <span class="status-badge status-approved">معتمد</span> @break
                        @case('rejected') <span class="status-badge status-rejected">مرفوض</span> @break
                        @case('hold') <span class="status-badge status-closed">معلق</span> @break
                        @default {{ $req->status ?? '-' }}
                    @endswitch
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <footer>
        {{ $system_name ?? 'MOI - Forensic Laboratory Maintenance' }} | 
        تقرير إلكتروني | صفحة 1
    </footer>
</body>

</html>
