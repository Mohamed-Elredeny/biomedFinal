@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image)
        : null;
@endphp
<table style="width:100%; border-collapse:collapse; font-family: DejaVu Sans, Arial, sans-serif;">
    <tr>
        <td style="width:36%; text-align:right; vertical-align:top; padding:2pt 4pt; font-size:9pt; font-weight:bold; color:#0a3f73; line-height:1.4;">
            <div>المملكة العربية السعودية</div>
            <div>وزارة الداخلية/الأمن العام</div>
            <div>الإدارة العامة للأدلة الجنائية</div>
            <div>إدارة المختبرات الجنائية</div>
            @if (!empty($specialtyLabel ?? null))
                <div>شعبة: {{ $specialtyLabel }}</div>
            @endif
            <div>المنظومة الإدارية المتكاملة</div>
        </td>
        <td style="width:28%; text-align:center; vertical-align:top; padding:2pt 4pt;">
            <div style="font-size:10pt; font-weight:bold; color:#0a3f73; margin-bottom:2pt;">بسم الله الرحمن الرحيم</div>
            @if ($logoPath)
                <img src="{{ $logoPath }}" style="width:52px; height:auto;">
            @endif
            <div style="margin-top:3pt;">
                <span style="display:inline-block; border:1px solid #c00; color:#c00; font-weight:bold; font-size:9pt; padding:1pt 10pt;">سري وليس للنشر</span>
            </div>
        </td>
        <td style="width:36%; text-align:right; vertical-align:top; padding:2pt 4pt; font-size:9pt; font-weight:bold; color:#0a3f73; line-height:1.5;">
            <div><span style="display:inline-block; min-width:50pt;">اسم اللائحة:</span> المعـايرة</div>
            <div><span style="display:inline-block; min-width:50pt;">الرقم:</span> 1027</div>
            <div><span style="display:inline-block; min-width:50pt;">الإصـدار:</span> الثالث</div>
            <div><span style="display:inline-block; min-width:50pt;">التاريخ:</span> {{ ($docDate ?? null) ?: (optional($project)->calibration_doc_date ?: '1448/01/21هـ') }}</div>
        </td>
    </tr>
</table>
