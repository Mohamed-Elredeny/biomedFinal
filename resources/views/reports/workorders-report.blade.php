<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Work Orders Report</title>
    <style>
        @page { margin: 60px 26px 50px 26px; }
        body { font-family: 'Arial', sans-serif; color: #1f2937; font-size: 10px; margin: 0; }

        .hdr { padding: 0 0 10px 0; border-bottom: 3px solid #1e40af; margin-bottom: 12px; }
        .hdr-table { width: 100%; }
        .hdr-table td { padding: 0; vertical-align: middle; }
        .hdr-left { font-size: 9px; color: #475569; line-height: 1.4; }
        .hdr-center { text-align: center; }
        .hdr-center img { max-width: 100px; max-height: 64px; }
        .hdr-right { font-size: 9px; color: #475569; text-align: right; line-height: 1.4; }

        .title-bar { background: #1e40af; color: #fff; padding: 9px 16px; border-radius: 6px; margin-bottom: 12px; }
        .title-bar h1 { font-size: 17px; margin: 0; font-weight: 700; }
        .title-bar .period { font-size: 10px; opacity: 0.9; margin-top: 3px; }
        .title-bar .generated { font-size: 9px; opacity: 0.75; margin-top: 2px; }

        .stats { width: 100%; margin-bottom: 12px; border-collapse: separate; border-spacing: 5px 0; }
        .stats td { padding: 8px 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; text-align: center; vertical-align: top; }
        .stats .label { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 4px; }
        .stats .value { font-size: 17px; font-weight: 700; color: #0f172a; line-height: 1; }
        .accent-blue .value { color: #1e40af; } .accent-green .value { color: #047857; }
        .accent-amber .value { color: #b45309; } .accent-red .value { color: #b91c1c; }
        .accent-purple .value { color: #7e22ce; } .accent-teal .value { color: #0f766e; }

        /* Budget bar */
        .budget { width: 100%; border-collapse: collapse; margin-bottom: 14px; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; }
        .budget td { padding: 8px 12px; font-size: 11px; vertical-align: middle; }
        .budget .b-lbl { color: #475569; font-weight: 600; font-size: 9px; text-transform: uppercase; }
        .budget .b-val { font-size: 15px; font-weight: 800; }
        .bar { height: 12px; background: #e2e8f0; border-radius: 6px; overflow: hidden; }
        .bar-fill { height: 12px; background: #1e40af; }

        table.main { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.main th { background: #1e3a8a; color: #fff; padding: 7px 5px; font-size: 9px; text-align: center; font-weight: 700; border: 1px solid #1e3a8a; }
        table.main td { border: 1px solid #e5e7eb; padding: 5px 4px; text-align: center; font-size: 9px; }
        table.main tbody tr:nth-child(even) { background: #f9fafb; }

        .badge { display: inline-block; padding: 2px 7px; border-radius: 10px; font-size: 8px; font-weight: 700; white-space: nowrap; }
        .t-cor { background: #fee2e2; color: #991b1b; } .t-sup { background: #d1fae5; color: #065f46; }
        .t-svc { background: #dbeafe; color: #1e40af; } .t-ppm { background: #ede9fe; color: #6b21a8; }
        .f-delayed { background: #fef3c7; color: #92400e; } .f-urgent { background: #fee2e2; color: #991b1b; }
        .s-closed { background: #d1fae5; color: #065f46; } .s-open { background: #e2e8f0; color: #334155; }

        .section-title { font-size: 12px; font-weight: 700; color: #1e40af; margin: 4px 0 8px 0; padding-bottom: 4px; border-bottom: 2px solid #cbd5e1; }
        .empty-row td { padding: 36px; text-align: center; color: #94a3b8; font-style: italic; }

        .footer { position: fixed; bottom: -40px; left: 0; right: 0; padding: 8px 0; border-top: 1px solid #cbd5e1; font-size: 9px; color: #64748b; }
        .footer-table { width: 100%; } .footer-table td { padding: 0; }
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
                    @if($project?->image)<img src="{{ storage_path('app/public/') . $project->image }}">@endif
                </td>
                <td class="hdr-right" style="width:35%;">
                    {{ $project?->country_ar }}<br>{{ $project?->ministry_ar }}<br>{{ $project?->project_ar }}<br>{{ $project?->department_ar }}
                </td>
            </tr>
        </table>
    </div>

    <div class="title-bar">
        <h1>Work Orders Report &mdash; تقرير أوامر العمل</h1>
        <div class="period">📅 {{ $labelPretty }}
            @if($typeFilter !== 'all') &nbsp;·&nbsp; {{ $typeLabels[$typeFilter] ?? $typeFilter }} @endif
            @if(!empty($activeFilters['zone'])) &nbsp;·&nbsp; 📍 {{ $activeFilters['zone'] }} @endif
            @if(!empty($activeFilters['status'])) &nbsp;·&nbsp; {{ $activeFilters['status'] }} @endif
            @if(!empty($activeFilters['priority'])) &nbsp;·&nbsp; Priority: {{ $activeFilters['priority'] }} @endif
        </div>
        <div class="generated">Generated: {{ now()->format('Y-m-d H:i') }} by {{ auth()->user()?->name }}</div>
    </div>

    {{-- Stats --}}
    <table class="stats">
        <tr>
            <td class="accent-blue"><div class="label">Total</div><div class="value">{{ $stats['total'] }}</div></td>
            <td class="accent-red"><div class="label">Repair</div><div class="value">{{ $stats['repair'] }}</div></td>
            <td class="accent-green"><div class="label">Consumables</div><div class="value">{{ $stats['consumables'] }}</div></td>
            <td class="accent-blue"><div class="label">IT</div><div class="value">{{ $stats['it'] }}</div></td>
            <td class="accent-purple"><div class="label">PPM</div><div class="value">{{ $stats['ppm'] }}</div></td>
            <td class="accent-amber"><div class="label">Delayed</div><div class="value">{{ $stats['delayed'] }}</div></td>
            <td class="accent-red"><div class="label">Urgent</div><div class="value">{{ $stats['urgent'] }}</div></td>
            <td class="accent-green"><div class="label">Closed</div><div class="value">{{ $stats['closed'] }}</div></td>
            <td class="accent-teal"><div class="label">Parts Cost (SAR)</div><div class="value">{{ number_format($stats['parts_cost']) }}</div></td>
        </tr>
    </table>

    {{-- Budget --}}
    <table class="budget">
        <tr>
            <td style="width:18%;"><div class="b-lbl">Maintenance Budget</div><div class="b-val" style="color:#1e40af;">{{ number_format($budget['total']) }}</div></td>
            <td style="width:18%;"><div class="b-lbl">Spent (YTD)</div><div class="b-val" style="color:#b91c1c;">{{ number_format($budget['spent']) }}</div></td>
            <td style="width:18%;"><div class="b-lbl">Remaining</div><div class="b-val" style="color:#047857;">{{ number_format($budget['remaining']) }}</div></td>
            <td>
                <div class="b-lbl">Used {{ $budget['percent'] }}% &nbsp;·&nbsp; Spare Parts {{ number_format($budget['parts']) }} + Purchase Orders {{ number_format($budget['po']) }}</div>
                <div class="bar"><div class="bar-fill" style="width: {{ min(100, $budget['percent']) }}%; @if($budget['percent'] >= 90) background:#b91c1c; @elseif($budget['percent'] >= 70) background:#b45309; @endif"></div></div>
            </td>
        </tr>
    </table>

    <div class="section-title">📋 Work Orders &mdash; تفاصيل أوامر العمل</div>

    <table class="main">
        <thead>
            <tr>
                <th style="width:3%;">#</th>
                <th style="width:5%;">WO #</th>
                <th style="width:9%;">Type</th>
                <th style="width:6%;">Priority</th>
                <th style="width:10%;">Status</th>
                <th style="width:8%;">Code</th>
                <th style="width:13%;">Equipment</th>
                <th style="width:9%;">Zone</th>
                <th style="width:8%;">Date</th>
                <th style="width:10%;">Engineer</th>
                <th style="width:4%;">Parts</th>
                <th style="width:7%;">Parts Cost</th>
                <th>Flags</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($workorders as $wo)
                @php
                    $tClass = match($wo->type) {
                        'Corrective' => 't-cor', 'Supply' => 't-sup', 'Services' => 't-svc', 'PPM' => 't-ppm', default => 't-svc',
                    };
                    $extra = $wo->type === 'Supply' && $wo->supply_type ? ' (' . $wo->supply_type . ')' : '';
                    $woSite = $wo->site ?? optional($wo->equipment)->site;
                    $woZone = $woSite ? ($woSite->name_ar ?: $woSite->name_en) : '—';
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><strong>{{ $wo->id }}</strong></td>
                    <td><span class="badge {{ $tClass }}">{{ $typeLabels[$wo->type] ?? $wo->type }}{{ $extra }}</span></td>
                    <td>{{ $wo->priority }}</td>
                    <td>
                        <span class="badge {{ $wo->wo_status === 'Closed' ? 's-closed' : 's-open' }}">{{ $wo->wo_status }}</span>
                    </td>
                    <td>{{ optional($wo->equipment)->code ?? '—' }}</td>
                    <td style="text-align:right;">{{ optional(optional($wo->equipment)->equipname)->name_en ?? optional($wo->equipment)->model ?? '—' }}</td>
                    <td>{{ $woZone }}</td>
                    <td>{{ optional($wo->wo_date)->format('Y-m-d') }}</td>
                    <td>{{ optional($wo->engineer)->name_en ?? '—' }}</td>
                    <td>{{ $wo->parts_units ?: '—' }}</td>
                    <td>{{ $wo->parts_cost ? number_format($wo->parts_cost) : '—' }}</td>
                    <td>
                        @if($wo->is_delayed)<span class="badge f-delayed">Delayed</span>@endif
                        @if($wo->is_urgent)<span class="badge f-urgent">Urgent</span>@endif
                        @if(!$wo->is_delayed && !$wo->is_urgent)—@endif
                    </td>
                </tr>
            @empty
                <tr class="empty-row"><td colspan="13">No work orders found for this period.<br>لا توجد أوامر عمل لهذه الفترة.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <table class="footer-table">
            <tr>
                <td style="text-align:left; width:33%;">MOI &mdash; Forensic Lab Maintenance</td>
                <td style="text-align:center; width:34%;">Confidential &mdash; سري وليس للنشر</td>
                <td style="text-align:right; width:33%;">Page {PAGENO} of {nbpg}</td>
            </tr>
        </table>
    </div>

</body>
</html>
