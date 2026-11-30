<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>إخطار لموعد صيانة وقائية / معايرة (1011/5)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11pt; color: #000; line-height: 1.9; }

        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 6pt; direction: ltr; }
        table.fsl td { vertical-align: middle; padding: 1pt 0; }
        .ministry { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.5; text-align: left; }
        .meta-ar { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.6; text-align: right; }
        .fsl-en { font-weight: bold; font-size: 9pt; }

        .title { text-align: center; font-size: 14pt; font-weight: bold; color: #0a3f73; margin: 8pt 0 14pt 0; }
        .title .ref { font-size: 11pt; }

        .body p { margin: 6pt 0; }
        .fill { display: inline-block; min-width: 120pt; border-bottom: 1pt dotted #555; text-align: center; font-weight: bold; }
        .fill-sm { display: inline-block; min-width: 70pt; border-bottom: 1pt dotted #555; }
        .sign { margin-top: 18pt; font-weight: bold; }

        .resp { margin-top: 22pt; border-top: 1pt solid #999; padding-top: 10pt; }
        .opt { margin: 4pt 0; }
        .box { display: inline-block; width: 11pt; height: 11pt; border: 1pt solid #000; margin-left: 6pt; vertical-align: middle; }

        .footer { margin-top: 26pt; }
        table.foot { width: 100%; border-collapse: collapse; direction: rtl; font-size: 8.5pt; color: #0a3f73; font-weight: bold; }
        .phones { text-align: left; direction: ltr; }
    </style>
</head>

<body>

@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;
    $devName = optional(optional($device->equipment)->equipname)->name_en ?? optional($device->equipment)->model ?? '';
    $devCode = $device->displayCode();
    // Hand-entered "مدير شعبة" takes precedence over the equipment's department.
    $section = trim((string) $device->d('section')) ?: (optional(optional($device->equipment)->subdepartment)->name_en
            ?? optional(optional($device->equipment)->department)->name_en ?? '');
    $schDay  = trim((string) $device->d('scheduled_day'));
    $schDate = trim((string) $device->d('scheduled_date'));
    $notes   = trim((string) $device->d('notes'));
    // Pre-selected response (engineer can tick a box from the editor); blank = manual tick.
    $approval = trim((string) $device->d('approval'));
@endphp

{{-- FSL header --}}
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
            @if ($logoPath)<div style="margin-top:4pt;"><img src="{{ $logoPath }}" style="width:50px; height:auto;"></div>@endif
        </td>
        <td style="width:35%;" class="meta-ar">
            <div>اسم اللائحة: الصيانة الفنية</div>
            <div>الرقم: 1011</div>
            <div>الإصدار: الثالث</div>
            <div>التاريخ: {{ data_get(optional($device->qualityForm)->form_data, 'header_date') ?: optional(optional($device->qualityForm)->created_at)->format('Y-m-d') }}</div>
        </td>
    </tr>
</table>

<div class="title">إخطار لموعد صيانة وقائية / معايرة <span class="ref">(1011/5)</span></div>

<div class="body">
    <p>سعادة مدير شعبة: <span class="fill">{{ $section ?: '&nbsp;' }}</span> &nbsp;&nbsp; المحترم</p>
    <p>السلام عليكم ورحمة الله وبركاته،،،</p>
    <p>
        رجاء الإحاطة بأنه سيتم إجراء صيانة وقائية / معايرة على جهاز
        <span class="fill">{{ $devName ?: '&nbsp;' }}</span>
        رقم ( <span class="fill-sm">{{ $devCode ?: '&nbsp;' }}</span> )
    </p>
    <p>وذلك يوم <span class="fill-sm">{{ $schDay ?: '&nbsp;' }}</span> الموافق: <span class="fill-sm">{{ $schDate ?: '&nbsp;/&nbsp;/&nbsp;144' }}</span>هـ</p>
    <p>رجاء اتخاذ اللازم نحو ذلك وتفريغ البيانات (إن وجدت).</p>
    @if ($notes)<p>ملاحظات: {{ $notes }}</p>@endif
    <p>مع وافر التحية والتقدير لسعادتكم،،،</p>
    <div class="sign">{{ trim((string) optional($project ?? null)->qf_support_title) ?: 'مدير قسم الدعم الفني' }}</div>

    <div class="resp">
        <div class="opt"><span class="box">{{ $approval === 'approve' ? '✓' : '' }}</span> نوافق على التاريخ المقترح.</div>
        <div class="opt"><span class="box">{{ $approval === 'disapprove' ? '✓' : '' }}</span> لا نوافق على التاريخ المقترح، وأقترح بدلاً منه يوم <span class="fill-sm">&nbsp;</span> الموافق: &nbsp;/&nbsp;/&nbsp;144هـ</div>
        <p>وذلك نظراً لـ <span class="fill">&nbsp;</span></p>
        <div class="sign">مدير شعبة: <span class="fill-sm">&nbsp;</span></div>
    </div>
</div>

<div class="footer">
    <table class="foot">
        <tr>
            <td style="width:50%;">
                <div>اسم اللائحة: الصيانة الفنية &nbsp; الرقم: 1011</div>
                <div>الإصدار: الثالث &nbsp; التاريخ: {{ data_get(optional($device->qualityForm)->form_data, 'header_date') ?: optional(optional($device->qualityForm)->created_at)->format('Y-m-d') }}</div>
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
