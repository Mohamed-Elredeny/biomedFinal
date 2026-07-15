<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>نموذج تقرير فني (1011/2)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; color: #000; }

        .basmala { text-align: center; font-weight: bold; font-size: 14pt; margin: 0 0 6pt; letter-spacing: 0.5pt; }

        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 4pt; }
        table.fsl td { vertical-align: middle; padding: 2pt 4pt; }
        .ministry { font-weight: bold; font-size: 9pt; line-height: 1.7; text-align: center; }
        .meta { font-weight: bold; font-size: 9.5pt; line-height: 1.9; }
        .meta .lbl { display: inline-block; min-width: 56pt; }

        .title { text-align: center; font-weight: bold; font-size: 12pt; margin: 6pt 0 6pt; }
        .title .en { font-size: 11pt; }

        table.box { width: 100%; border-collapse: collapse; margin-bottom: 6pt; }
        table.box td, table.box th { border: 0.7pt solid #000; padding: 4pt 5pt; vertical-align: top; font-size: 10pt; }
        table.box th { background: #eef2f7; text-align: center; font-weight: bold; }
        .lbl-cell { font-weight: bold; white-space: nowrap; }
        .center { text-align: center; }
        .chk { display: inline-block; width: 11pt; height: 11pt; border: 0.7pt solid #000; text-align: center; line-height: 11pt; font-weight: bold; margin: 0 3pt; }
        .area { min-height: 46pt; white-space: pre-line; }
        table.parts td, table.parts th { border: 0.7pt solid #000; padding: 4pt 5pt; font-size: 9.5pt; }
        table.parts { width: 100%; border-collapse: collapse; margin-bottom: 6pt; }
        table.parts th { background: #eef2f7; text-align: center; font-weight: bold; }
        .row-h { height: 20pt; }
    </style>
</head>

<body>
@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;
    $equip      = $workorder->equipment;
    $headerDate = data_get($form->form_data, 'header_date') ?: optional($workorder->wo_date)->format('Y-m-d');
    $jiha       = $equip?->site?->forensicEntityName() ?? 'الإدارة العامة للأدلة الجنائية';
    $chk        = fn ($v) => '<span class="chk">' . ($v ? '✓' : '') . '</span>';
    $partTypeSpare = ($data['part_type'] ?? 'spare') === 'spare';
    $approver = trim((string) ($data['approver_name'] ?? '')) !== '' ? $data['approver_name'] : 'ملازم / زياد بن يحيى البيزيدي';

    // Hijri (Umm al-Qura) equivalent of the header date — shown as «الموافق … هـ».
    $hijri = null;
    if ($headerDate && class_exists('IntlDateFormatter')) {
        try {
            $fmt = new \IntlDateFormatter('en_US@calendar=islamic-umalqura', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, 'Asia/Riyadh', \IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd');
            $hijri = $fmt->format(\Illuminate\Support\Carbon::parse($headerDate));
        } catch (\Throwable $e) {
            $hijri = null;
        }
    }
@endphp

{{-- ── Official FSL header — بسم الله centered on top, above the enlarged emblem ── --}}
<div class="basmala">بسم الله الرحمن الرحيم</div>
<table class="fsl">
    <tr>
        <td style="width:35%;" class="meta">
            <div><span class="lbl">رقم التقرير</span>: {{ $workorder->id }}</div>
            <div><span class="lbl">التاريخ</span>: {{ $headerDate }}</div>
            @if ($hijri)<div><span class="lbl">الموافق</span>: {{ $hijri }} هـ</div>@endif
            <div><span class="lbl">الجهة</span>: {{ $jiha }}</div>
        </td>
        <td style="width:30%; vertical-align:middle;" class="center">
            @if ($logoPath)<img src="{{ $logoPath }}" style="width:125px; height:auto;">@endif
        </td>
        <td style="width:35%;" class="ministry">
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
    نموذج تقرير فني &nbsp;&nbsp; <span class="en">( 1011 / 2 ) Report Maintenance Request Form</span>
</div>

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

{{-- ── Diagnosis ── --}}
<table class="box">
    <tr>
        <td style="width:34%;"><span class="lbl-cell">تشخيص شركة الصيانة:</span></td>
        <td style="width:33%;">{!! $chk($data['in_lab']) !!} الصيانة داخل المختبر</td>
        <td style="width:33%;">{!! $chk($data['out_lab']) !!} الصيانة خارج المختبر</td>
    </tr>
    <tr>
        <td colspan="3">
            <span class="lbl-cell">تشخيص العطل:</span>
            <div class="area">{{ $data['fault_diagnosis'] }}</div>
        </td>
    </tr>
</table>

{{-- ── Parts requirement ── --}}
<table class="box">
    <tr>
        <td style="width:50%;">
            <span class="lbl-cell">هل يتطلب توفير قطع غيار وفق تشخيص مهندس شركة الصيانة:</span>
            &nbsp; {!! $chk($data['needs_parts'] === 'yes') !!} نعم
            &nbsp; {!! $chk($data['needs_parts'] === 'no') !!} لا
        </td>
        <td style="width:50%;">
            <span class="lbl-cell">نوع القطعة المطلوبة:</span>
            &nbsp; {!! $chk($partTypeSpare) !!} قطعة غيار
            &nbsp; {!! $chk(! $partTypeSpare) !!} قطعة استهلاكية
        </td>
    </tr>
    <tr>
        <td colspan="2">
            <span class="lbl-cell">اسم مهندس الصيانة:</span> {{ $data['engineer_name'] }}
            &nbsp;&nbsp;&nbsp; <span class="lbl-cell">التوقيع:</span>
        </td>
    </tr>
</table>

{{-- ── Spare parts table ── --}}
<div style="font-weight:bold; margin-bottom:3pt;">يتطلب تأمين قطع الغيار التالية (إذا تطلب الأمر ذلك):</div>
<table class="parts">
    <tr>
        <th style="width:7%;">الرقم</th>
        <th style="width:40%;">اسم القطعة المطلوبة</th>
        <th style="width:12%;">الكمية</th>
        <th style="width:18%;">رقم القطعة</th>
        <th style="width:23%;">سبب الاستبدال</th>
    </tr>
    @foreach ($data['parts'] as $i => $row)
        <tr class="row-h">
            <td class="center">{{ $i + 1 }}</td>
            <td>{{ $row['name'] }}</td>
            <td class="center">{{ $row['qty'] }}</td>
            <td class="center">{{ $row['part_no'] }}</td>
            <td>{{ $row['reason'] }}</td>
        </tr>
    @endforeach
</table>

{{-- ── Device status + verification ── --}}
<table class="box">
    <tr>
        <td style="width:50%;">
            <span class="lbl-cell">حالة الجهاز بعد تغيير قطعة الغيار:</span><br>
            {!! $chk($data['device_status'] === 'works') !!} يعمل وفق المواصفات التشغيلية
            &nbsp;&nbsp; {!! $chk($data['device_status'] === 'not_working') !!} لا يعمل
        </td>
        <td style="width:50%;">
            <span class="lbl-cell">تم إجراء اختبار التحقق من الأداء بعد الانتهاء من الصيانة:</span><br>
            {!! $chk($data['verification_done'] === 'yes') !!} نعم
            &nbsp;&nbsp; {!! $chk($data['verification_done'] === 'no') !!} لا
        </td>
    </tr>
    <tr>
        <td colspan="2"><span class="lbl-cell">نوع اختبار التحقق (Verification Test):</span> {{ $data['verification_type'] }}</td>
    </tr>
    <tr>
        <td colspan="2">
            <span class="lbl-cell">ملاحظات فنية وتوصيات (إن وجدت):</span>
            <div class="area">{{ $data['notes'] }}</div>
        </td>
    </tr>
</table>

{{-- ── Signatures ── --}}
<table class="box">
    <tr>
        <td style="width:50%;"><span class="lbl-cell">مهندس شركة الصيانة:</span> {{ $data['engineer_name'] }} &nbsp;&nbsp;&nbsp; <span class="lbl-cell">التوقيع:</span></td>
        <td style="width:50%;"><span class="lbl-cell">يعتمد مدير قسم الصيانة:</span> {{ $approver }} &nbsp;&nbsp;&nbsp; <span class="lbl-cell">التوقيع:</span></td>
    </tr>
    <tr><td colspan="2" class="center"><span class="lbl-cell">الختم</span></td></tr>
</table>

</body>
</html>
