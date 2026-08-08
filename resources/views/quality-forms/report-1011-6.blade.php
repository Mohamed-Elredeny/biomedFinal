<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>تقرير شهري عن أعمال الصيانة (1011/6)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #000; }

        /* ── Official institution header (LTR, matching the approved 1011/7 header) ── */
        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 4pt; direction: ltr; }
        table.fsl td { vertical-align: middle; padding: 1pt 0; }
        .ministry { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.5; text-align: left; }
        .meta-ar { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.6; text-align: right; }
        .fsl-en { font-weight: bold; font-size: 9pt; }

        .title { text-align: center; font-size: 13pt; font-weight: bold; margin: 6pt 0; color: #0a3f73; }
        .title .ref { font-size: 11pt; }
        .title .month { border-bottom: 0.6pt solid #000; padding: 0 18pt; }

        /* ── Report grid (RTL Arabic) ── */
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8pt; direction: rtl; }
        table.data th, table.data td { border: 0.6pt solid #000; padding: 3pt 3pt; text-align: center; vertical-align: top; }
        table.data thead th { background-color: #d9e2ef; font-weight: bold; font-size: 8.5pt; text-align: center; }
        .c-serial { width: 4%; }
        .c-device { width: 16%; }
        .c-date   { width: 9%; }
        .c-fault  { width: 27%; }
        .c-parts  { width: 16%; }
        .c-team   { width: 16%; }
        .c-resp   { width: 12%; }
        .cell-r { text-align: right; }
        .muted { color: #666; }
        .code { font-weight: bold; }
        .role { font-weight: bold; }

        /* ── Footer ── */
        .footer { margin-top: 10pt; }
        table.foot { width: 100%; border-collapse: collapse; direction: rtl; font-size: 8pt; color: #0a3f73; font-weight: bold; }
        table.foot td { padding: 1pt 2pt; vertical-align: top; }
        .phones { text-align: left; direction: ltr; }
    </style>
</head>

<body>

@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image)
        : null;

    // Prefer the explicitly-selected report month/year; fall back to created_at.
    $month = $form->report_month
        ? str_pad((string) $form->report_month, 2, '0', STR_PAD_LEFT) . ' / ' . ($form->report_year ?: optional($form->created_at)->format('Y'))
        : (optional($form->created_at)->format('m / Y') ?: '..................');

    // Build the work-team list (role => name) for a workorder, non-null only.
    $teamOf = function ($wo) {
        $rows = [];
        if (optional($wo->engineer)->name_en)        $rows[] = ['مهندس المنطقة', $wo->engineer->name_en];
        if (optional($wo->centralEngineer)->name_en) $rows[] = ['المهندس المركزي', $wo->centralEngineer->name_en];
        if (optional($wo->engineerManager)->name)    $rows[] = ['مدير المهندسين', $wo->engineerManager->name];
        return $rows;
    };

    $respOf = function ($wo) {
        return optional($wo->engineerManager)->name
            ?: (optional($wo->centralEngineer)->name_en ?: '—');
    };
@endphp

{{-- ── Official FSL header ── --}}
<table class="fsl">
    <tr>
        <td style="width:35%;" class="ministry">
            <div>المملكة العربية السعودية</div>
            <div>وزارة الداخلية / الأمن العام</div>
            <div>الإدارة العامة للأدلة الجنائية</div>
            <div>إدارة المختبرات الجنائية</div>
            <div>المنظومة الإدارية المتكاملة</div>
        </td>
        <td style="width:30%; text-align:center;">
            <div style="font-size:9pt; font-weight:bold; color:#0a3f73;">بسم الله الرحمن الرحيم</div>
            <div class="fsl-en" style="margin-top:2pt;">Forensic Science Laboratory (FSL)</div>
            @if ($logoPath)
                <div style="margin-top:4pt;"><img src="{{ $logoPath }}" style="width:54px; height:auto;"></div>
            @endif
        </td>
        <td style="width:35%;" class="meta-ar">
            <div>اسم اللائحة: الصيانة الفنية</div>
            <div>الرقم: 1011</div>
            <div>الإصدار: الثالث</div>
            <div>التاريخ: 21/01/1446هـ</div>
        </td>
    </tr>
</table>

<div class="title">
    تقرير شهري عن أعمال الصيانة لشهر <span class="month">{{ $month }}</span>
    <span class="ref">( 1011 / 6 )</span>
</div>

{{-- ── Report table ── --}}
<table class="data">
    <thead>
        <tr>
            <th class="c-serial">ت</th>
            <th class="c-device">الجهاز</th>
            <th class="c-date">تاريخه</th>
            <th class="c-fault">نوع العطل والأعمال المنفذة</th>
            <th class="c-parts">قطع الغيار المستخدمة</th>
            <th class="c-team">فريق العمل</th>
            <th class="c-resp">مسئول الصيانة</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($workorders as $i => $wo)
            @php
                $devName = optional(optional($wo->equipment)->equipname)->name_en ?? optional($wo->equipment)->model;
                $devCode = optional($wo->equipment)->code;
                $fault   = optional($wo->failurecode)->name_ar ?: optional($wo->failurecode)->name_en;
                $works   = trim((string) ($wo->engineer_comment ?: $wo->repair));
                $parts   = $wo->usedparts ?? collect();
                $team    = $teamOf($wo);
            @endphp
            <tr>
                <td class="c-serial">{{ $i + 1 }}</td>

                <td class="c-device cell-r">
                    <div>{{ $devName ?: '—' }}</div>
                    @if ($devCode)<div class="code muted">{{ $devCode }}</div>@endif
                </td>

                <td class="c-date">{{ optional($wo->wo_date)->format('Y-m-d') ?: '—' }}</td>

                <td class="c-fault cell-r">
                    @if ($fault)<div><span class="role">نوع العطل:</span> {{ $fault }}</div>@endif
                    @if ($works)<div style="margin-top:2pt;">{{ $works }}</div>@endif
                    @if (!$fault && !$works)<span class="muted">—</span>@endif
                </td>

                <td class="c-parts cell-r">
                    @forelse ($parts as $p)
                        <div>{{ optional($p->sparepart)->name_en ?? '—' }} <span class="muted">(×{{ $p->taken_qty ?? 0 }})</span></div>
                    @empty
                        <span class="muted">—</span>
                    @endforelse
                </td>

                <td class="c-team cell-r">
                    @forelse ($team as $member)
                        <div><span class="role">{{ $member[0] }}:</span> {{ $member[1] }}</div>
                    @empty
                        <span class="muted">—</span>
                    @endforelse
                </td>

                <td class="c-resp">{{ $respOf($wo) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted" style="padding:14pt;">لا توجد أوامر شغل مختارة.</td></tr>
        @endforelse
    </tbody>
</table>

{{-- ── Footer ── --}}
<div class="footer">
    <table class="foot">
        <tr>
            <td style="width:50%;">
                <div>اسم اللائحة: الصيانة الفنية</div>
                <div>الرقم: 1011 &nbsp;&nbsp; الإصدار: الثالث &nbsp;&nbsp; التاريخ: {{ data_get($form->form_data, 'header_date') ?: optional($form->created_at)->format('Y-m-d') }}</div>
            </td>
            <td style="width:50%;" class="phones">
                <div>ت / (011)4639732</div>
                <div>فاكس / (011)2465662</div>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
