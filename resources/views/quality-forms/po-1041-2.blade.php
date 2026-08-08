<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>أمر شراء طويل المدى / طلب خدمة معايرة (1041/2)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; color: #000; line-height: 1.7; }

        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 4pt; direction: ltr; }
        table.fsl td { vertical-align: middle; padding: 1pt 0; }
        .ministry { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.5; text-align: left; }
        .meta-ar { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.6; text-align: right; }
        .fsl-en { font-weight: bold; font-size: 9pt; }

        .title { text-align: center; font-size: 13pt; font-weight: bold; color: #0a3f73; margin: 6pt 0 10pt 0; }
        .title .ref { font-size: 10pt; }

        table.info { width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 8pt; }
        table.info td { border: 0.6pt solid #000; padding: 5pt 7pt; vertical-align: middle; }
        table.info .lbl { font-weight: bold; background: #f3f4f6; width: 26%; }
        .box { display: inline-block; width: 11pt; height: 11pt; border: 1pt solid #000; text-align: center; line-height: 11pt; font-weight: bold; margin-left: 4pt; }

        .terms-h { background: #d9e2ef; font-weight: bold; padding: 5pt 7pt; border: 0.6pt solid #000; }
        ol.terms { margin: 6pt 22pt; padding: 0; }
        ol.terms li { margin: 4pt 0; }
        .note { margin: 8pt 0; font-weight: bold; }

        table.sign { width: 100%; border-collapse: collapse; margin-top: 22pt; text-align: center; }
        table.sign td { border: 0.6pt solid #000; padding: 6pt; vertical-align: top; }
        table.sign .role { font-weight: bold; background: #f3f4f6; }
        table.sign .name { height: 46pt; }
    </style>
</head>

<body>

@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('Y-m-d') : '';
    $isPo  = $form->po_service_type === 'long_term_po';
    $isCal = $form->po_service_type === 'calibration_request';

    // Editable signatures (from /quality-forms/{id}); fall back to the standard names.
    $sigs = (array) ($form->form_data['po_signatures'] ?? []);
    $sigApprove = ($sigs['approve'] ?? '') !== '' ? $sigs['approve'] : 'مدير شعبة الإسناد الفني';
    $sigReview  = ($sigs['review']  ?? '') !== '' ? $sigs['review']  : 'رائد / ماجد بن مسلم البلوي';
    $sigPrepare = ($sigs['prepare'] ?? '') !== '' ? $sigs['prepare'] : 'ملازم / زياد بن يحيى اليزيدي';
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
            <div>رقم الوثيقة: (1041/2)</div>
            <div>رقم الإصدار: 3</div>
            <div>رقم الصفحة: 1/1</div>
        </td>
    </tr>
</table>

<div class="title">أمر شراء طويل المدى / طلب خدمة معايرة <span class="ref">(1041/2)</span></div>

<table class="info">
    <tr>
        <td class="lbl">التاريخ</td>
        <td style="width:24%;">{{ $fmt($form->po_date) }}</td>
        <td class="lbl" style="width:16%;">العام</td>
        <td>{{ $form->po_year }}</td>
    </tr>
    <tr>
        <td class="lbl">اسم المورد</td>
        <td colspan="3">{{ $form->po_supplier }}</td>
    </tr>
    <tr>
        <td class="lbl">صلاحية أمر الشراء المفتوح حتى تاريخ</td>
        <td colspan="3">{{ $fmt($form->po_validity) }} <span style="color:#666;">(المعايرة تكون لمدة 10 أشهر)</span></td>
    </tr>
    <tr>
        <td class="lbl">نوع الخدمة</td>
        <td colspan="3">
            <span class="box">{{ $isPo ? '✓' : '' }}</span> أمر شراء طويل المدى رقم:
            <b>{{ $isPo ? $form->po_number : '' }}</b>
            &nbsp;&nbsp;&nbsp;
            <span class="box">{{ $isCal ? '✓' : '' }}</span> طلب خدمة معايرة
        </td>
    </tr>
</table>

<div class="terms-h">شروط وبنود أمر الشراء طويل المدى / طلب خدمة معايرة</div>
<ol class="terms">
    <li>تتم المعايرة عن طريق شركة معتمدة من المركز السعودي للاعتماد.</li>
    <li>الالتزام بتوضيح خطة المعايرة.</li>
    @if (trim((string) $form->po_notes) !== '')
        @foreach (preg_split('/\r\n|\r|\n/', trim($form->po_notes)) as $line)
            @if (trim($line) !== '')<li>{{ trim($line) }}</li>@endif
        @endforeach
    @endif
</ol>

<div class="note">ملاحظة: في حال الخدمة المطلوبة (معايرة) فيلزم تحديد مدى المعايرة.</div>

<table class="sign">
    <tr>
        <td class="role" style="width:33%;">اعتماد</td>
        <td class="role" style="width:33%;">مراجعة وتدقيق</td>
        <td class="role" style="width:34%;">إعداد</td>
    </tr>
    <tr>
        <td class="name">{{ $sigApprove }}</td>
        <td class="name">{{ $sigReview }}</td>
        <td class="name">{{ $sigPrepare }}</td>
    </tr>
</table>

</body>
</html>
