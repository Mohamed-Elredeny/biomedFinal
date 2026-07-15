<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>Consumption Report</title>
    <style>
        @page { margin: 60px 26px 50px 26px; }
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
        .stats .label { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 4px; }
        .stats .value { font-size: 17px; font-weight: 700; color: #0f172a; line-height: 1; }
        .accent-blue .value { color: #1e40af; } .accent-green .value { color: #047857; }
        .accent-amber .value { color: #b45309; }

        .section { margin-bottom: 16px; }
        .section-title { font-size: 13px; font-weight: 700; color: #1e40af; margin: 6px 0 8px 0; padding-bottom: 4px; border-bottom: 2px solid #cbd5e1; }
        .section-title .totals { float: left; font-size: 10px; font-weight: 600; color: #475569; }

        table.main { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.main th { background: #1e3a8a; color: #fff; padding: 7px 6px; font-size: 9px; font-weight: 700; border: 1px solid #1e3a8a; }
        table.main td { border: 1px solid #e5e7eb; padding: 5px 6px; font-size: 10px; }
        table.main tbody tr:nth-child(even) { background: #f9fafb; }
        table.main tfoot td { background: #eff6ff; font-weight: 700; border: 1px solid #cbd5e1; }
        .item-name { text-align: right; font-weight: 600; }
        .num { text-align: center; }
        .num-del { text-align: center; color: #047857; font-weight: 700; }
        .num-req { text-align: center; color: #1e40af; font-weight: 700; }

        .region-wrap { margin-top: 6px; }
        .region-head { font-size: 10px; font-weight: 700; color: #334155; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 5px; padding: 5px 8px; margin: 8px 0 4px 0; }
        .region-head .r-tot { float: left; font-weight: 600; color: #64748b; }
        table.mini { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        table.mini th { background: #e2e8f0; color: #334155; padding: 4px 6px; font-size: 8px; font-weight: 700; border: 1px solid #cbd5e1; }
        table.mini td { border: 1px solid #e5e7eb; padding: 4px 6px; font-size: 9px; }

        .sub-label { font-size: 11px; font-weight: 700; color: #64748b; margin: 4px 0 6px 0; }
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
                    @if($project?->image)<img src="{{ storage_path('app/public/') . $project->image }}">@endif
                </td>
                <td class="hdr-right" style="width:35%;">
                    {{ $project?->country_ar }}<br>{{ $project?->ministry_ar }}<br>{{ $project?->project_ar }}<br>{{ $project?->department_ar }}
                </td>
            </tr>
        </table>
    </div>

    <div class="title-bar">
        <h1>تقرير الاستهلاك &mdash; Consumption Report</h1>
        <div class="period">📅 {{ $labelPretty }}
            &nbsp;·&nbsp; 🏷️ {{ $catLabel }}
            @if($zoneName) &nbsp;·&nbsp; 📍 {{ $zoneName }} @else &nbsp;·&nbsp; 📍 كل المناطق / All zones @endif
        </div>
        <div class="generated">تم الإنشاء / Generated: {{ now()->format('Y-m-d H:i') }} — {{ auth()->user()?->name }}</div>
    </div>

    @php
        $grandReq = collect($sections)->sum('total_req');
        $grandDel = collect($sections)->sum('total_del');
        $hasAny   = collect($sections)->contains(fn ($s) => count($s['items']) > 0);
    @endphp

    <table class="stats">
        <tr>
            <td class="accent-blue"><div class="label">أوامر التوريد / Supply WOs</div><div class="value">{{ $woCount }}</div></td>
            <td class="accent-blue"><div class="label">إجمالي المطلوب / Requested</div><div class="value">{{ number_format($grandReq) }}</div></td>
            <td class="accent-green"><div class="label">إجمالي المستلم / Delivered</div><div class="value">{{ number_format($grandDel) }}</div></td>
            <td class="accent-amber"><div class="label">قيد التوريد / Pending</div><div class="value">{{ number_format(max(0, $grandReq - $grandDel)) }}</div></td>
        </tr>
    </table>

    @if(! $hasAny)
        <div class="empty">لا توجد بيانات استهلاك ضمن الفلاتر المحددة<br>No consumption data for the selected filters.</div>
    @endif

    @foreach($sections as $st => $sec)
        @if(count($sec['items']) === 0)
            @continue
        @endif
        <div class="section">
            <div class="section-title">
                <span class="totals">مطلوب: {{ number_format($sec['total_req']) }} · مستلم: {{ number_format($sec['total_del']) }}</span>
                {{ $sec['label'] }}
            </div>

            {{-- Overall totals per item --}}
            <table class="main">
                <thead>
                    <tr>
                        <th style="width:5%;">#</th>
                        <th style="width:47%;">الصنف / Item</th>
                        <th style="width:14%;">مطلوب<br>Requested</th>
                        <th style="width:14%;">مستلم<br>Delivered</th>
                        <th style="width:10%;">أوامر مطلوبة<br>Req WOs</th>
                        <th style="width:10%;">أوامر مستلمة<br>Del WOs</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sec['items'] as $i => $it)
                        <tr>
                            <td class="num">{{ $i + 1 }}</td>
                            <td class="item-name">{{ $it['name'] }}</td>
                            <td class="num-req">{{ number_format($it['req']) }}</td>
                            <td class="num-del">{{ number_format($it['del']) }}</td>
                            <td class="num">{{ $it['req_wos'] }}</td>
                            <td class="num">{{ $it['del_wos'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td class="num" colspan="2" style="text-align:right;">الإجمالي / Total</td>
                        <td class="num-req">{{ number_format($sec['total_req']) }}</td>
                        <td class="num-del">{{ number_format($sec['total_del']) }}</td>
                        <td class="num" colspan="2"></td>
                    </tr>
                </tfoot>
            </table>

            {{-- Per-region breakdown --}}
            @if(count($sec['regions']) > 0)
                <div class="region-wrap">
                    <div class="sub-label">التوزيع حسب المنطقة / Breakdown by region</div>
                    @foreach($sec['regions'] as $reg)
                        <div class="region-head">
                            <span class="r-tot">مطلوب: {{ number_format($reg['req']) }} · مستلم: {{ number_format($reg['del']) }}</span>
                            📍 {{ $reg['name'] }}
                        </div>
                        <table class="mini">
                            <thead>
                                <tr>
                                    <th style="width:60%;">الصنف / Item</th>
                                    <th style="width:20%;">مطلوب / Req</th>
                                    <th style="width:20%;">مستلم / Del</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reg['items'] as $ri)
                                    <tr>
                                        <td style="text-align:right;">{{ $ri['name'] }}</td>
                                        <td class="num-req">{{ number_format($ri['req']) }}</td>
                                        <td class="num-del">{{ number_format($ri['del']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach

    <div class="footer">
        {{ $project?->project_ar ?? '' }} — تقرير الاستهلاك / Consumption Report · {{ $labelPretty }}
    </div>

</body>
</html>
