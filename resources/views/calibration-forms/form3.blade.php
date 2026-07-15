<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>نموذج معايرة 3 - متابعة أداء صيانة/معايرة</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; direction: rtl; color: #0a3f73; }

        .frame { border: 1.2pt solid #1f5fb0; border-radius: 12pt; padding: 8pt 12pt 14pt 12pt; page-break-inside: avoid; }
        .title { text-align: center; font-size: 12pt; font-weight: bold; color: #0a3f73; margin: 2pt 0 6pt 0; }
        .title .ref { float: left; font-size: 11pt; }

        .info { width: 100%; margin: 4pt 0 6pt 0; font-size: 10pt; color: #0a3f73; }
        .info td { padding: 2pt 0; }

        table.data { width: 100%; border-collapse: collapse; font-size: 9pt; color: #000; }
        table.data th, table.data td { border: 0.5pt solid #555; padding: 4pt 4pt; text-align: center; vertical-align: middle; }
        table.data thead th { background-color: #cfe0b8; color: #1a3818; font-weight: bold; font-size: 8.5pt; }
        table.data .total { font-weight: bold; background-color: #f5f7fb; }

        .recommendation { margin: 6pt 0 0 0; font-size: 9pt; color: #0a3f73; }

        .signatures { width: 100%; margin-top: 10pt; }
        .signatures td { border: none; text-align: center; font-size: 10pt; color: #0a3f73; padding: 4pt; line-height: 1.5; }
    </style>
</head>

<body>

@php
    $logoPath = $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image)
        : null;
@endphp

{{-- Header/footer injected by controller via mPDF SetHTMLHeader/SetHTMLFooter. --}}

@if ($groups->isEmpty())
    <div class="frame">
        <div class="title">سجل متابعة أداء صيانة / معايرة <span class="ref">(1027/3)</span></div>
        <p style="text-align:center;color:#666;margin:20pt 0;">لا توجد تقييمات مسجلة بعد.</p>
    </div>
@else
    @foreach ($groups as $providerName => $rows)
        @php
            $phone = $rows->pluck('provider_phone')->filter()->first();
            $rec = $rows->pluck('recommendation')->filter()->first();
        @endphp

        @if (!$loop->first)<pagebreak />@endif

        <div class="frame">
            <div class="title">سجل متابعة أداء صيانة / معايرة <span class="ref">(1027/3)</span></div>

            <table class="info">
                <tr>
                    <td style="text-align:right; width:50%"><strong>اسم مقدم الخدمة:</strong> {{ $providerName }}</td>
                    <td style="text-align:left; width:50%"><strong>رقم الاتصال:</strong> {{ $phone ?: '—' }}</td>
                </tr>
            </table>

            <table class="data">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:11%">التاريخ</th>
                        <th rowspan="2" style="width:18%">نوع الخدمة</th>
                        <th rowspan="2" style="width:11%">تاريخ الأداء</th>
                        <th colspan="4">مدى الالتزام (25 لكل بند)</th>
                        <th rowspan="2" style="width:10%">إجمالي التقييم (100)</th>
                        <th rowspan="2" style="width:13%">الاسم / التوقيع</th>
                    </tr>
                    <tr>
                        <th>التعامل</th>
                        <th>الجودة</th>
                        <th>المتابعة</th>
                        <th>الالتزام</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row->record_date?->format('Y/m/d') ?: '—' }}</td>
                            <td>{{ $row->service_type }}</td>
                            <td>{{ $row->performance_date?->format('Y/m/d') ?: '—' }}</td>
                            <td>{{ $row->score_dealing }}</td>
                            <td>{{ $row->score_quality }}</td>
                            <td>{{ $row->score_followup }}</td>
                            <td>{{ $row->score_commitment }}</td>
                            <td class="total">{{ $row->total_score }}</td>
                            <td>{{ $row->signed_by ?: '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($rec)
                <div class="recommendation"><strong>يرفع بالتوصية له:</strong> {{ $rec }}</div>
            @endif

            @php
                $spTitle = trim((string) optional($project)->cal_support_title) ?: 'مدير شعبة الإسناد الفني';
                $spRank  = trim((string) optional($project)->cal_support_rank);
                $spName  = trim((string) optional($project)->cal_support_name);
                $apTitle = trim((string) optional($project)->director_title) ?: 'مدير إدارة المختبرات الجنائية';
                $apRank  = trim((string) optional($project)->director_rank);
                $apName  = trim((string) optional($project)->director_name);
            @endphp
            <table class="signatures">
                <tr>
                    <td style="width:50%;">
                        <strong>{{ $spTitle }}</strong><br><br>
                        @if ($spRank !== ''){{ $spRank }}<br>@endif
                        @if ($spName !== '')<strong>{{ $spName }}</strong>@endif
                    </td>
                    <td style="width:50%;">
                        <strong>يعتمد،،،</strong><br>
                        {{ $apTitle }}<br><br>
                        @if ($apRank !== ''){{ $apRank }}<br>@endif
                        @if ($apName !== '')<strong>{{ $apName }}</strong>@endif
                    </td>
                </tr>
            </table>
        </div>
    @endforeach
@endif

</body>
</html>
