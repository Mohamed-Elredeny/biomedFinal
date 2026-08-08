<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>نموذج طلب إصلاح (1011/1)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; color: #000; }

        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 4pt; }
        table.fsl td { vertical-align: top; padding: 2pt 4pt; }
        .ministry { font-weight: bold; font-size: 9pt; line-height: 1.7; text-align: center; }
        .meta { font-weight: bold; font-size: 9.5pt; line-height: 1.9; }
        .meta .lbl { display: inline-block; min-width: 42pt; }

        .title { text-align: center; font-weight: bold; font-size: 12pt; margin: 6pt 0 2pt; }
        .title .en { font-size: 11pt; }
        .reqno { text-align: center; font-weight: bold; font-size: 11pt; margin-bottom: 6pt; }

        table.box { width: 100%; border-collapse: collapse; margin-bottom: 6pt; }
        table.box td, table.box th { border: 0.7pt solid #000; padding: 4pt 5pt; vertical-align: top; font-size: 10pt; }
        table.box th { background: #eef2f7; text-align: center; font-weight: bold; }
        .lbl-cell { font-weight: bold; white-space: nowrap; }
        .val { min-height: 14pt; }
        .center { text-align: center; }
        .chk { display: inline-block; width: 11pt; height: 11pt; border: 0.7pt solid #000; text-align: center; line-height: 11pt; font-weight: bold; margin: 0 3pt; }
        .area { min-height: 54pt; white-space: pre-line; }
        .sig { color: #888; font-size: 8.5pt; }
    </style>
</head>

<body>
@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;
    $equip    = $workorder->equipment;
    $headerDate = data_get($form->form_data, 'header_date') ?: optional($workorder->wo_date)->format('Y-m-d');
    $jiha     = $equip?->site?->forensicEntityName() ?? 'الإدارة العامة للأدلة الجنائية';
    $chk      = fn ($v) => '<span class="chk">' . ($v ? '✓' : '') . '</span>';
    $maintManager = $data['approver_name'] ?? '';
    if (trim((string) $maintManager) === '') {
        $maintManager = 'ملازم / زياد بن يحيى البيزيدي';
    }
@endphp

{{-- ── Official FSL header ── --}}
<table class="fsl">
    <tr>
        <td style="width:36%;" class="meta">
            <div><span class="lbl">الرقم</span>: {{ $workorder->id }}</div>
            <div><span class="lbl">التاريخ</span>: {{ $headerDate }}</div>
            <div><span class="lbl">الجهة</span>: {{ $jiha }}</div>
        </td>
        <td style="width:28%;" class="center">
            @if ($logoPath)<img src="{{ $logoPath }}" style="width:60px; height:auto;">@endif
        </td>
        <td style="width:36%;" class="ministry">
            <div>المملكة العربية السعودية</div>
            <div>وزارة الداخلية</div>
            <div>الأمن العام</div>
            <div>الإدارة العامة للأدلة الجنائية</div>
            <div>إدارة المختبرات الجنائية</div>
            <div>شعبة الإسناد الفني</div>
        </td>
    </tr>
</table>

<div class="title">
    نموذج طلب إصلاح &nbsp;&nbsp; <span class="en">( 1011 / 1 ) Equipment Maintenance Request Form</span>
</div>
<div class="reqno">طلب رقم ( {{ $workorder->id }} )</div>

{{-- ── Device ── --}}
<table class="box">
    <tr>
        <th style="width:30%;">اسم الجهاز</th>
        <th style="width:22%;">الرقم التسلسلي</th>
        <th style="width:22%;">كود الجهاز</th>
        <th style="width:26%;">الشعبة / القسم</th>
    </tr>
    <tr class="center">
        <td>{{ optional(optional($equip)->equipname)->name_en ?? optional($equip)->model ?? '-' }}</td>
        <td>{{ optional($equip)->serial_number ?? '-' }}</td>
        <td>{{ optional($equip)->code ?? '-' }}</td>
        <td>{{ $section ?: '-' }}</td>
    </tr>
</table>

{{-- ── Fault ── --}}
<table class="box">
    <tr><td><span class="lbl-cell">نوع العطل:</span> {{ $data['fault'] }}</td></tr>
</table>

{{-- ── Request + section manager ── --}}
<table class="box">
    <tr>
        <td style="width:50%;"><span class="lbl-cell">طلب الإصلاح:</span> {{ $data['requester_name'] }}</td>
        <td style="width:28%;"><span class="lbl-cell">التاريخ:</span> {{ $data['requester_date'] }}</td>
        <td style="width:22%;"><span class="lbl-cell">التوقيع:</span></td>
    </tr>
    <tr>
        <td><span class="lbl-cell">مدير الشعبة:</span> {{ $data['manager_name'] }}</td>
        <td><span class="lbl-cell">التاريخ:</span> {{ $data['manager_date'] }}</td>
        <td><span class="lbl-cell">التوقيع:</span></td>
    </tr>
</table>

{{-- ── Maintenance-company diagnosis ── --}}
<table class="box">
    <tr>
        <td style="width:34%;"><span class="lbl-cell">تشخيص شركة الصيانة:</span></td>
        <td style="width:33%;">{!! $chk($data['in_lab']) !!} الصيانة داخل المختبر</td>
        <td style="width:33%;">{!! $chk($data['out_lab']) !!} الصيانة خارج المختبر</td>
    </tr>
    <tr>
        <td colspan="3">
            <span class="lbl-cell">تشخيص مهندس شركة الصيانة:</span>
            <div class="area">{{ $data['company_diagnosis'] }}</div>
        </td>
    </tr>
    <tr>
        <td colspan="3">
            <span class="lbl-cell">هل يحتاج قطع منفصلة لتشخيص شركة الصيانة:</span>
            &nbsp;&nbsp; {!! $chk($data['needs_parts'] === 'yes') !!} نعم
            &nbsp;&nbsp; {!! $chk($data['needs_parts'] === 'no') !!} لا
            &nbsp;&nbsp; {!! $chk($data['needs_parts'] === 'consumable') !!} استهلاك
        </td>
    </tr>
    <tr>
        <td colspan="3">
            <span class="lbl-cell">اسم مهندس الصيانة:</span> {{ $data['engineer_name'] }}
            &nbsp;&nbsp;&nbsp; <span class="lbl-cell">التوقيع:</span> &nbsp;&nbsp;&nbsp; <span class="lbl-cell">التاريخ:</span>
        </td>
    </tr>
</table>

{{-- ── Closure ── --}}
<table class="box">
    <tr><td colspan="3">{!! $chk($data['repaired']) !!} <span class="lbl-cell">تم الإصلاح والاستلام</span></td></tr>
    <tr><td colspan="3">{!! $chk(! $data['repaired'] && $data['not_repaired'] !== '') !!} <span class="lbl-cell">لم يتم الإصلاح للأسباب التالية:</span> {{ $data['not_repaired'] }}</td></tr>
    <tr>
        <td style="width:50%;"><span class="lbl-cell">اسم طالب الإصلاح:</span> {{ $data['closure_name'] }}</td>
        <td style="width:28%;"><span class="lbl-cell">التوقيع:</span></td>
        <td style="width:22%;"><span class="lbl-cell">التاريخ:</span> {{ $data['closure_date'] }}</td>
    </tr>
    <tr>
        <td><span class="lbl-cell">مدير قسم الصيانة:</span> {{ $maintManager }}</td>
        <td><span class="lbl-cell">التوقيع:</span></td>
        <td><span class="lbl-cell">التاريخ:</span></td>
    </tr>
</table>

</body>
</html>
