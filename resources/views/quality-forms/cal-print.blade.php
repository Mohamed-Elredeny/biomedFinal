<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>سجل المعايرة ({{ optional($device->qualityForm)->form_template }})</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; color: #000; }

        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 6pt; direction: ltr; }
        table.fsl td { vertical-align: middle; padding: 1pt 0; }
        .ministry { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.5; text-align: left; }
        .meta-ar { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.6; text-align: right; }
        .fsl-en { font-weight: bold; font-size: 9pt; }

        .title { text-align: center; font-size: 14pt; font-weight: bold; color: #0a3f73; margin: 8pt 0 14pt 0; }
        .title .ref { font-size: 11pt; }

        table.kv { width: 100%; border-collapse: collapse; }
        table.kv td { border: 0.6pt solid #000; padding: 6pt 8pt; vertical-align: middle; }
        table.kv .label { width: 32%; font-weight: bold; background: #f3f4f6; }
        .section { background: #d9e2ef; font-weight: bold; padding: 5pt 8pt; border: 0.6pt solid #000; margin-top: 14pt; font-size: 10pt; }

        .badge { display: inline-block; padding: 1pt 8pt; border-radius: 3pt; font-weight: bold; }
        .b-done { background: #d1fae5; color: #065f46; }
        .b-pending { background: #fef3c7; color: #92400e; }
        .b-failed { background: #fee2e2; color: #991b1b; }

        .sign-row { margin-top: 40pt; }
        table.sign { width: 100%; border-collapse: collapse; direction: rtl; text-align: center; }
        table.sign td { padding-top: 28pt; font-weight: bold; font-size: 9.5pt; }
    </style>
</head>

<body>

@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;
    $eq      = $device->equipment;
    $devName = optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? '';
    $manuf   = optional(optional($eq)->manufacturer)->name_en ?? '';

    $statusKey   = (string) $device->d('status');
    $statusLabel = $device->statusLabel();
    $statusClass = ['done' => 'b-done', 'pending' => 'b-pending', 'failed' => 'b-failed'][$statusKey] ?? '';
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('Y-m-d') : '';
@endphp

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
            <div>الوثيقة: {{ optional($device->qualityForm)->form_template }}</div>
        </td>
    </tr>
</table>

<div class="title">سجل معايرة جهاز <span class="ref">({{ optional($device->qualityForm)->form_template }})</span></div>

<div class="section">بيانات الجهاز / Equipment</div>
<table class="kv">
    <tr><td class="label">اسم الجهاز / Equipment</td><td>{{ $devName ?: '—' }}</td></tr>
    <tr><td class="label">الكود / Code</td><td>{{ $device->displayCode() ?: '—' }}</td></tr>
    <tr><td class="label">الرقم التسلسلي / Serial</td><td>{{ optional($eq)->serial_number ?: '—' }}</td></tr>
    <tr><td class="label">الموديل / الشركة</td><td>{{ trim((optional($eq)->model ?? '') . ' ' . $manuf) ?: '—' }}</td></tr>
</table>

<div class="section">بيانات المعايرة / Calibration</div>
<table class="kv">
    <tr><td class="label">تاريخ المعايرة</td><td>{{ $fmt($device->d('calibration_date')) ?: '—' }}</td></tr>
    <tr><td class="label">الحالة</td>
        <td>@if ($statusLabel)<span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>@else — @endif</td></tr>
    <tr><td class="label">رقم الشهادة</td><td>{{ $device->d('certificate_no') ?: '—' }}</td></tr>
    <tr><td class="label">تاريخ المعايرة القادمة</td><td>{{ $fmt($device->d('next_due_date')) ?: '—' }}</td></tr>
    <tr><td class="label">الجهة المنفذة</td><td>{{ $device->d('provider') ?: '—' }}</td></tr>
</table>

@php
    // Support signer (position/rank/name) — controllable from Project settings.
    $spTitle = trim((string) optional($project)->cal_support_title) ?: 'مدير شعبة الإسناد الفني';
    $spRank  = trim((string) optional($project)->cal_support_rank);
    $spName  = trim((string) optional($project)->cal_support_name);
@endphp
<div class="sign-row">
    <table class="sign">
        <tr>
            <td style="width:50%;">المهندس المختص<br>.........................</td>
            <td style="width:50%;">
                {{ $spTitle }}<br>
                @if ($spRank !== ''){{ $spRank }}<br>@endif
                @if ($spName !== ''){{ $spName }}@else.........................@endif
            </td>
        </tr>
    </table>
</div>

</body>
</html>
