<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>PPM Report</title>
    <style>
        @page { margin: 54px 22px 44px 22px; }
        body { font-family: 'Arial', sans-serif; color: #1f2937; font-size: 10px; margin: 0; }

        .hdr { padding: 0 0 8px 0; border-bottom: 3px solid #1e40af; margin-bottom: 10px; }
        .hdr-table { width: 100%; }
        .hdr-table td { padding: 0; vertical-align: middle; }
        .hdr-left, .hdr-right { font-size: 9px; color: #475569; line-height: 1.4; }
        .hdr-center { text-align: center; }
        .hdr-center img { max-width: 90px; max-height: 58px; }

        .title-bar { background: #1e40af; color: #fff; padding: 8px 14px; border-radius: 6px; margin-bottom: 10px; }
        .title-bar h1 { font-size: 15px; margin: 0; font-weight: 700; }
        .title-bar .period { font-size: 10px; opacity: 0.9; margin-top: 3px; }
        .title-bar .generated { font-size: 9px; opacity: 0.75; margin-top: 2px; }

        .stats { width: 100%; margin-bottom: 12px; border-collapse: separate; border-spacing: 5px 0; }
        .stats td { padding: 8px 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; text-align: center; vertical-align: top; }
        .stats .label { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 4px; }
        .stats .value { font-size: 17px; font-weight: 700; color: #0f172a; line-height: 1; }
        .accent-blue .value { color: #1e40af; } .accent-green .value { color: #047857; }
        .accent-amber .value { color: #b45309; } .accent-red .value { color: #b91c1c; }

        .section-title { font-size: 12px; font-weight: 700; color: #1e40af; margin: 6px 0 6px; padding-bottom: 4px; border-bottom: 2px solid #cbd5e1; }

        table.main { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.main th { background: #1e3a8a; color: #fff; padding: 6px 5px; font-size: 9px; font-weight: 700; border: 1px solid #1e3a8a; text-align: center; }
        table.main td { border: 1px solid #e5e7eb; padding: 5px 5px; font-size: 9px; }
        table.main tbody tr:nth-child(even) { background: #f9fafb; }
        .num { text-align: center; }
        .right { text-align: right; }

        table.region { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.region th { background: #e2e8f0; color: #334155; padding: 5px 6px; font-size: 9px; font-weight: 700; border: 1px solid #cbd5e1; }
        table.region td { border: 1px solid #e5e7eb; padding: 5px 6px; font-size: 9px; }
        table.region tfoot td { background: #eff6ff; font-weight: 700; }

        .badge { display: inline-block; padding: 2px 7px; border-radius: 10px; font-size: 8px; font-weight: 700; white-space: nowrap; }
        .b-confirmed { background: #d1fae5; color: #065f46; }
        .b-pending   { background: #fef3c7; color: #92400e; }
        .b-issue     { background: #fee2e2; color: #991b1b; }

        .bar { height: 9px; background: #e2e8f0; border-radius: 5px; overflow: hidden; width: 90px; display: inline-block; vertical-align: middle; }
        .bar-fill { height: 9px; background: #047857; }
        .empty { padding: 26px; text-align: center; color: #94a3b8; font-style: italic; border: 1px dashed #cbd5e1; border-radius: 8px; }
        .footer { position: fixed; bottom: -34px; left: 0; right: 0; padding: 6px 0; border-top: 1px solid #cbd5e1; font-size: 9px; color: #64748b; text-align: center; }
    </style>
</head>
<body>

@php
    $statusBadge = function ($s) {
        return match ($s) {
            'confirmed' => '<span class="badge b-confirmed">مؤكدة / Confirmed</span>',
            'issue'     => '<span class="badge b-issue">ملاحظة / Issue</span>',
            default     => '<span class="badge b-pending">قيد الانتظار / Pending</span>',
        };
    };
    $fmt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '—';
@endphp

<div class="hdr">
    <table class="hdr-table">
        <tr>
            <td class="hdr-left" style="width:35%;">
                {{ $project?->country_en }}<br>{{ $project?->ministry_en }}<br>{{ $project?->project_en }}<br>{{ $project?->department_en }}
            </td>
            <td class="hdr-center" style="width:30%;">
                @if($project?->image)<img src="{{ storage_path('app/public/') . $project->image }}">@endif
            </td>
            <td class="hdr-right" style="width:35%;">
                {{ $project?->country_ar }}<br>{{ $project?->ministry_ar }}<br>{{ $project?->project_ar }}<br>{{ $project?->department_ar }}
            </td>
        </tr>
    </table>
</div>

<div class="title-bar">
    <h1>تقرير الصيانة الوقائية &mdash; PPM Report</h1>
    <div class="period">📅 {{ $labelPretty }}
        @if($statusFilter !== 'all') &nbsp;·&nbsp; 🏷️ {{ $statusLabel }} @endif
        @if($zoneName) &nbsp;·&nbsp; 📍 {{ $zoneName }} @else &nbsp;·&nbsp; 📍 كل المناطق / All zones @endif
    </div>
    <div class="generated">تم الإنشاء / Generated: {{ now()->format('Y-m-d H:i') }} — {{ auth()->user()?->name }}</div>
</div>

<table class="stats">
    <tr>
        <td class="accent-blue"><div class="label">إجمالي المجدول / Scheduled</div><div class="value">{{ $stats['total'] }}</div></td>
        <td class="accent-green"><div class="label">مؤكدة / Confirmed</div><div class="value">{{ $stats['confirmed'] }}</div></td>
        <td class="accent-amber"><div class="label">قيد الانتظار / Pending</div><div class="value">{{ $stats['pending'] }}</div></td>
        <td class="accent-red"><div class="label">بها ملاحظة / Issues</div><div class="value">{{ $stats['issue'] }}</div></td>
        <td class="accent-green"><div class="label">نسبة الإنجاز / Completion</div><div class="value">{{ $stats['completion'] }}%</div></td>
    </tr>
</table>

@if($stats['total'] === 0)
    <div class="empty">لا توجد أجهزة صيانة وقائية ضمن الفلاتر المحددة<br>No PPM items for the selected filters.</div>
@else
    {{-- Per-region breakdown --}}
    <div class="section-title">🗺️ التوزيع حسب المنطقة / Breakdown by region</div>
    <table class="region">
        <thead>
            <tr>
                <th style="width:34%; text-align:right;">المنطقة / Region</th>
                <th style="width:11%;">المجدول</th>
                <th style="width:11%;">مؤكدة</th>
                <th style="width:11%;">قيد الانتظار</th>
                <th style="width:11%;">ملاحظة</th>
                <th style="width:22%;">نسبة الإنجاز / Completion</th>
            </tr>
        </thead>
        <tbody>
            @foreach($regions as $r)
                <tr>
                    <td class="right">{{ $r['name'] }}</td>
                    <td class="num">{{ $r['total'] }}</td>
                    <td class="num" style="color:#047857;font-weight:700;">{{ $r['confirmed'] }}</td>
                    <td class="num" style="color:#b45309;font-weight:700;">{{ $r['pending'] }}</td>
                    <td class="num" style="color:#b91c1c;font-weight:700;">{{ $r['issue'] }}</td>
                    <td class="num">
                        <span class="bar"><span class="bar-fill" style="width:{{ $r['completion'] }}%;"></span></span>
                        {{ $r['completion'] }}%
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td class="right">الإجمالي / Total</td>
                <td class="num">{{ $stats['total'] }}</td>
                <td class="num">{{ $stats['confirmed'] }}</td>
                <td class="num">{{ $stats['pending'] }}</td>
                <td class="num">{{ $stats['issue'] }}</td>
                <td class="num">{{ $stats['completion'] }}%</td>
            </tr>
        </tfoot>
    </table>

    {{-- Detail --}}
    <div class="section-title">🛠️ تفاصيل الأجهزة / PPM devices</div>
    <table class="main">
        <thead>
            <tr>
                <th style="width:4%;">#</th>
                <th style="width:11%;">كود الجهاز</th>
                <th style="width:19%;">اسم الجهاز</th>
                <th style="width:16%;">المنطقة</th>
                <th style="width:13%;">المهندس</th>
                <th style="width:9%;">الشهر</th>
                <th style="width:11%;">الحالة</th>
                <th style="width:8%;">تاريخ التأكيد</th>
                <th style="width:9%;">ملاحظة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $i => $it)
                @php $eq = $it->equipment; @endphp
                <tr>
                    <td class="num">{{ $i + 1 }}</td>
                    <td class="num">{{ optional($eq)->code ?? '—' }}</td>
                    <td>{{ optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? '—' }}</td>
                    <td>{{ optional(optional($eq)->site)->name_ar ?? optional(optional($eq)->site)->name_en ?? '—' }}</td>
                    <td>{{ optional($it->engineer)->name_ar ?? optional($it->engineer)->name_en ?? '—' }}</td>
                    <td class="num">{{ optional($it->cycle)->label ?? '—' }}</td>
                    <td class="num">{!! $statusBadge($it->status) !!}</td>
                    <td class="num">{{ $it->status === 'confirmed' ? $fmt($it->confirmed_at) : '—' }}</td>
                    <td>{{ $it->status === 'issue' ? ($it->issue_note ?: '—') : ($it->notes ?: '—') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<div class="footer">
    {{ $project?->project_ar ?? '' }} — تقرير الصيانة الوقائية / PPM Report · {{ $labelPretty }}
</div>

</body>
</html>
