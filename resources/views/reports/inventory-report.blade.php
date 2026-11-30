<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>Inventory Report</title>
    <style>
        @page { margin: 60px 22px 50px 22px; }
        body { font-family: 'Arial', sans-serif; color: #1f2937; font-size: 10px; margin: 0; }

        .hdr { padding: 0 0 10px 0; border-bottom: 3px solid #1e40af; margin-bottom: 12px; }
        .hdr-table { width: 100%; }
        .hdr-table td { padding: 0; vertical-align: middle; }
        .hdr-left, .hdr-right { font-size: 9px; color: #475569; line-height: 1.4; }
        .hdr-center { text-align: center; }
        .hdr-center img { max-width: 100px; max-height: 64px; }

        .title-bar { background: #1e40af; color: #fff; padding: 9px 16px; border-radius: 6px; margin-bottom: 12px; }
        .title-bar h1 { font-size: 16px; margin: 0; font-weight: 700; }
        .title-bar .period { font-size: 10px; opacity: 0.9; margin-top: 3px; }
        .title-bar .generated { font-size: 9px; opacity: 0.75; margin-top: 2px; }

        .stats { width: 100%; margin-bottom: 14px; border-collapse: separate; border-spacing: 5px 0; }
        .stats td { padding: 8px 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; text-align: center; vertical-align: top; }
        .stats .label { font-size: 8px; color: #64748b; font-weight: 600; margin-bottom: 4px; }
        .stats .value { font-size: 16px; font-weight: 700; color: #0f172a; line-height: 1; }
        .accent-blue .value { color: #1e40af; } .accent-green .value { color: #047857; }
        .accent-amber .value { color: #b45309; } .accent-red .value { color: #b91c1c; }

        .section-title { font-size: 13px; font-weight: 700; color: #1e40af; margin: 10px 0 6px 0; padding-bottom: 4px; border-bottom: 2px solid #cbd5e1; }
        .section-title .totals { float: left; font-size: 10px; font-weight: 600; color: #475569; }

        table.main { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.main th { background: #1e3a8a; color: #fff; padding: 6px 4px; font-size: 8.5px; font-weight: 700; border: 1px solid #1e3a8a; }
        table.main td { border: 1px solid #e5e7eb; padding: 4px 5px; font-size: 9.5px; }
        table.main tbody tr:nth-child(even) { background: #f9fafb; }
        table.main tfoot td { background: #eff6ff; font-weight: 700; border: 1px solid #cbd5e1; }
        .item-name { text-align: right; font-weight: 600; }
        .num { text-align: center; }
        .out { color: #b91c1c; font-weight: 700; }
        .low { color: #b45309; font-weight: 700; }
        .ok { color: #047857; font-weight: 700; }
        .muted { color: #94a3b8; }
        .empty { padding: 26px; text-align: center; color: #94a3b8; font-style: italic; border: 1px dashed #cbd5e1; border-radius: 8px; }

        .footer { position: fixed; bottom: -40px; left: 0; right: 0; padding: 8px 0; border-top: 1px solid #cbd5e1; font-size: 9px; color: #64748b; text-align: center; }
    </style>
</head>
<body>

    <div class="hdr">
        <table class="hdr-table">
            <tr>
                <td class="hdr-left" style="width:35%;">
                    {{ $project?->country_en }}<br>{{ $project?->ministry_en }}<br>{{ $project?->project_en }}<br>{{ $project?->department_en }}
                </td>
                <td class="hdr-center" style="width:30%;">
                    @if($project?->image)<img src="{{ storage_path('app/public/') . $project->image }}" style="width:70px;height:auto;">@endif
                </td>
                <td class="hdr-right" style="width:35%;">
                    {{ $project?->country_ar }}<br>{{ $project?->ministry_ar }}<br>{{ $project?->project_ar }}<br>{{ $project?->department_ar }}
                </td>
            </tr>
        </table>
    </div>

    <div class="title-bar">
        <h1>تقرير المخزون &mdash; Inventory Report</h1>
        <div class="period">الحركة خلال / Movement in: {{ $labelPretty }} &nbsp;·&nbsp; {{ $catLabel }} &nbsp;·&nbsp; {{ $viewLabel }}</div>
        <div class="generated">تم الإنشاء / Generated: {{ now()->format('Y-m-d H:i') }} — {{ auth()->user()?->name }}</div>
    </div>

    <table class="stats">
        <tr>
            <td class="accent-blue"><div class="label">عدد الأصناف / Items</div><div class="value">{{ number_format($totals['items']) }}</div></td>
            <td class="accent-green"><div class="label">قيمة المخزون / Stock value (SAR)</div><div class="value">{{ number_format($totals['value'], 2) }}</div></td>
            <td class="accent-blue"><div class="label">وارد في الفترة / Received</div><div class="value">{{ number_format($totals['in']) }}</div></td>
            <td class="accent-amber"><div class="label">منصرف في الفترة / Issued</div><div class="value">{{ number_format($totals['out']) }}</div></td>
            <td class="accent-amber"><div class="label">منخفض / Low</div><div class="value">{{ number_format($totals['low']) }}</div></td>
            <td class="accent-red"><div class="label">غير متوفر / Out</div><div class="value">{{ number_format($totals['out_of_stock']) }}</div></td>
            <td><div class="label">راكد / No movement</div><div class="value">{{ number_format($totals['stagnant']) }}</div></td>
        </tr>
    </table>

    @forelse ($sections as $section)
        <div class="section-title">
            {{ $section['label'] }}
            <span class="totals">{{ count($section['rows']) }} صنف · القيمة {{ number_format($section['value'], 2) }} SAR</span>
        </div>
        <table class="main">
            <thead>
                <tr>
                    <th style="width:3%;">#</th>
                    <th>الصنف / Item</th>
                    <th style="width:14%;">المجموعة / Group</th>
                    <th style="width:7%;">الرصيد<br>On hand</th>
                    <th style="width:7%;">محجوز<br>Reserved</th>
                    <th style="width:7%;">متاح<br>Available</th>
                    <th style="width:6%;">الحد الأدنى<br>Min</th>
                    <th style="width:6%;">وارد<br>In</th>
                    <th style="width:6%;">منصرف<br>Out</th>
                    <th style="width:9%;">القيمة<br>Value</th>
                    <th style="width:9%;">آخر حركة<br>Last move</th>
                    <th style="width:9%;">الحالة<br>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($section['rows'] as $row)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td class="item-name">{{ $row['name'] }}</td>
                        <td class="num">{{ $row['group'] ?: '—' }}</td>
                        <td class="num {{ $row['qty'] <= 0 ? 'out' : '' }}">{{ $row['qty'] }}</td>
                        <td class="num">{{ $row['reserved'] ?: '—' }}</td>
                        <td class="num">{{ $row['available'] }}</td>
                        <td class="num">{{ $row['min'] ?: '—' }}</td>
                        <td class="num">{{ $row['in'] ?: '—' }}</td>
                        <td class="num">{{ $row['out'] ?: '—' }}</td>
                        <td class="num">{{ $row['value'] > 0 ? number_format($row['value'], 2) : '—' }}</td>
                        <td class="num {{ $row['last_move'] ? '' : 'muted' }}">{{ $row['last_move'] ?: 'لا يوجد' }}</td>
                        <td class="num {{ $row['status_class'] }}">{{ $row['status'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;">الإجمالي / Total</td>
                    <td class="num">{{ number_format(collect($section['rows'])->sum('qty')) }}</td>
                    <td class="num">{{ number_format(collect($section['rows'])->sum('reserved')) }}</td>
                    <td class="num">{{ number_format(collect($section['rows'])->sum('available')) }}</td>
                    <td></td>
                    <td class="num">{{ number_format(collect($section['rows'])->sum('in')) }}</td>
                    <td class="num">{{ number_format(collect($section['rows'])->sum('out')) }}</td>
                    <td class="num">{{ number_format($section['value'], 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    @empty
        <div class="empty">لا توجد أصناف مطابقة / No matching items.</div>
    @endforelse

    <div class="footer">
        {{ $project?->project_ar ?? '' }} — تقرير المخزون / Inventory Report · {{ $labelPretty }}
    </div>

</body>
</html>
