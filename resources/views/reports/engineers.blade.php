<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'تقرير أداء المهندسين' }}</title>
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
        th, td {
            border: 1px solid #ccc;
            padding: 8px 10px;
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
        .engineer-card {
            background: white;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .engineer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .engineer-name {
            font-size: 16px;
            font-weight: bold;
            color: #2c3e50;
        }
        .engineer-site {
            font-size: 12px;
            color: #666;
        }
        .overall-score {
            font-size: 28px;
            font-weight: bold;
            padding: 10px 20px;
            border-radius: 8px;
        }
        .score-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: bold;
            color: white;
        }
        .score-green { background: #28a745; }
        .score-yellow { background: #ffc107; color: #333; }
        .score-red { background: #dc3545; }
        .performance-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        .performance-item {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
        }
        .performance-label {
            font-size: 10px;
            color: #666;
            margin-bottom: 5px;
        }
        .performance-value {
            font-size: 16px;
            font-weight: bold;
            color: #007bff;
        }
        .rating-badge {
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .rating-excellent { background: #28a745; color: white; }
        .rating-good { background: #ffc107; color: #333; }
        .rating-poor { background: #dc3545; color: white; }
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
        <div class="header-subtitle">{{ $title ?? 'تقرير أداء المهندسين' }}</div>
        <div class="header-meta">
            الفترة: {{ $start_date ?? '-' }} إلى {{ $end_date ?? '-' }} | 
            تاريخ الإصدار: {{ now()->format('Y-m-d H:i') }}
        </div>
    </header>

    @forelse($engineers_data as $data)
    <div class="engineer-card">
        <div class="engineer-header">
            <div>
                <div class="engineer-name">{{ $data['engineer']->name_en ?? '-' }}</div>
                <div class="engineer-site">
                    {{ $data['engineer']->site->name_en ?? '-' }} | 
                    {{ $data['engineer']->enggroup->name_en ?? '-' }}
                </div>
            </div>
            <div style="text-align: center;">
                <div class="score-circle {{ $data['completion_rate'] >= 80 ? 'score-green' : ($data['completion_rate'] >= 60 ? 'score-yellow' : 'score-red') }}">
                    {{ $data['completion_rate'] }}%
                </div>
                <div style="margin-top: 5px;">
                    @if($data['completion_rate'] >= 80)
                        <span class="rating-badge rating-excellent">ممتاز</span>
                    @elseif($data['completion_rate'] >= 60)
                        <span class="rating-badge rating-good">جيد</span>
                    @else
                        <span class="rating-badge rating-poor">يحتاج تحسين</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="performance-grid">
            <div class="performance-item">
                <div class="performance-label">إجمالي أوامر العمل</div>
                <div class="performance-value">{{ $data['total_workorders'] ?? 0 }}</div>
            </div>
            <div class="performance-item">
                <div class="performance-label">مكتملة</div>
                <div class="performance-value green">{{ $data['completed'] ?? 0 }}</div>
            </div>
            <div class="performance-item">
                <div class="performance-label">نسبة الإنجاز</div>
                <div class="performance-value {{ $data['completion_rate'] >= 80 ? 'score-excellent' : ($data['completion_rate'] >= 60 ? 'score-good' : 'score-poor') }}">
                    {{ $data['completion_rate'] }}%
                </div>
            </div>
            <div class="performance-item">
                <div class="performance-label">الموقع</div>
                <div class="performance-value">{{ $data['engineer']->site->name_en ?? '-' }}</div>
            </div>
        </div>
    </div>
    @empty
    <div style="text-align: center; padding: 40px;">
        <h3>لا توجد بيانات</h3>
    </div>
    @endforelse

    <footer>
        {{ $system_name ?? 'MOI - Forensic Laboratory Maintenance' }} | 
        تقرير إلكتروني | صفحة 1
    </footer>
</body>

</html>
