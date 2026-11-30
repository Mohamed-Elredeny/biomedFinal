<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>خطة صيانة ومعايرة الأجهزة الخاصة (1011/4)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 7.5pt; color: #000; }

        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 3pt; direction: ltr; }
        table.fsl td { vertical-align: middle; padding: 1pt 0; }
        .ministry { font-weight: bold; color: #0a3f73; font-size: 7.5pt; line-height: 1.35; text-align: left; }
        .meta-ar { font-weight: bold; color: #0a3f73; font-size: 7.5pt; line-height: 1.45; text-align: right; }
        .fsl-en { font-weight: bold; font-size: 8pt; }

        .title { text-align: center; font-size: 11pt; font-weight: bold; color: #0a3f73; margin: 3pt 0 5pt 0; }
        .title .ref { font-size: 9pt; }

        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 6.5pt; direction: rtl; }
        table.data th, table.data td { border: 0.4pt solid #000; padding: 1pt 1pt; text-align: center; vertical-align: middle; }
        table.data thead th { background: #d9e2ef; font-weight: bold; font-size: 6.5pt; }
        .c-dev  { text-align: right; padding-right: 3pt; }
        .wk { width: 1.55%; }
        .sec td { background: #eef2f7; font-weight: bold; text-align: right; font-size: 8pt; }
    </style>
</head>

<body>

@php
    use App\Models\AuxiliaryInstrument;
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;

    // 12 Hijri months (header), each with 4 weeks the engineer marks by hand.
    $months = ['محرم','صفر','ربيع أول','ربيع ثاني','جمادى أول','جمادى آخر','رجب','شعبان','رمضان','شوال','ذو القعدة','ذو الحجة'];
    $sectionLabels = AuxiliaryInstrument::SECTIONS;   // chemistry => الكيمياء ...
    $year = optional($form->created_at)->format('Y') ?: '';

    // Group selected devices by specialty (lab_specialty).
    $groups = [];
    foreach ($devices as $d) {
        $key = optional($d->equipment)->lab_specialty ?: '_none';
        $groups[$key][] = $d;
    }
    $serial = 0;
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
            <div style="font-size:8pt; font-weight:bold; color:#0a3f73;">بسم الله الرحمن الرحيم</div>
            <div class="fsl-en" style="margin-top:2pt;">Forensic Science Laboratory (FSL)</div>
            @if ($logoPath)<div style="margin-top:3pt;"><img src="{{ $logoPath }}" style="width:42px; height:auto;"></div>@endif
        </td>
        <td style="width:35%;" class="meta-ar">
            <div>اسم اللائحة: الصيانة الفنية</div>
            <div>الرقم: 1011 &nbsp; الإصدار: الثالث</div>
            <div>التاريخ: {{ data_get($form->form_data, 'header_date') ?: optional($form->created_at)->format('Y-m-d') }}</div>
        </td>
    </tr>
</table>

<div class="title">
    خطة صيانة ومعايرة الأجهزة الخاصة بإدارة المختبرات الجنائية لعام ({{ $year }})
    <span class="ref">( 1011 / 4 )</span>
</div>

<table class="data">
    <thead>
        <tr>
            <th rowspan="2" style="width:3%;">ت</th>
            <th rowspan="2" style="width:13%;">اسم الجهاز</th>
            <th rowspan="2" style="width:7%;">الكود</th>
            @foreach ($months as $m)
                <th colspan="4">{{ $m }}</th>
            @endforeach
            <th rowspan="2" style="width:6%;">ملاحظات</th>
        </tr>
        <tr>
            @foreach ($months as $m)
                <th class="wk">1</th><th class="wk">2</th><th class="wk">3</th><th class="wk">4</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($groups as $key => $rows)
            <tr class="sec">
                <td colspan="{{ 3 + (count($months) * 4) + 1 }}">
                    {{ $key === '_none' ? 'غير محدد' : ($sectionLabels[$key] ?? $key) }}
                </td>
            </tr>
            @foreach ($rows as $d)
                @php
                    $eq = $d->equipment; $serial++;
                    $weeks = array_flip(array_map('intval', (array) $d->d('weeks', [])));
                @endphp
                <tr>
                    <td>{{ $serial }}</td>
                    <td class="c-dev">{{ optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? '—' }}</td>
                    <td>{{ $d->displayCode() ?: '—' }}</td>
                    @for ($mi = 0; $mi < count($months); $mi++)
                        @for ($w = 0; $w < 4; $w++)
                            @php $idx = $mi * 4 + $w; @endphp
                            <td class="wk">{{ isset($weeks[$idx]) ? '✓' : '' }}</td>
                        @endfor
                    @endfor
                    <td>{{ $d->d('remarks') }}</td>
                </tr>
            @endforeach
            {{-- Per-specialty approval footer (#10 notes): editable plan-approval date + position. --}}
            <tr>
                <td colspan="{{ 3 + (count($months) * 4) + 1 }}" style="text-align:right; padding:6pt 8pt; font-weight:bold; color:#0a3f73;">
                    تاريخ اعتماد الخطة: {{ data_get($form->form_data, 'plan_approval.' . $key) ?: '............' }}
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; يعتمد،،، مدير إدارة المختبرات الجنائية
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ 3 + (count($months) * 4) + 1 }}" style="padding:14pt;">لا توجد أجهزة مختارة.</td></tr>
        @endforelse
    </tbody>
</table>

<div style="margin-top:6pt; font-size:7.5pt; color:#444;">
    تُحدَّد أسبوع المعايرة/الصيانة لكل جهاز حسب التخصص (✓ في الأسبوع المطلوب).
</div>

{{-- End-of-page signatures: positions only (no personal names), side by side.
     Titles are editable in Project settings. --}}
@php
    $planSigners = [
        trim((string) optional($project ?? null)->qf_maintenance_title) ?: 'مدير قسم الصيانة',
        trim((string) optional($project ?? null)->cal_division_title) ?: 'مدير الشعبة',
        trim((string) optional($project ?? null)->director_title) ?: 'مدير إدارة المختبرات الجنائية',
    ];
@endphp
<table style="width:100%; margin-top:18pt; border:none; page-break-inside:avoid;">
    <tr>
        @foreach ($planSigners as $title)
            <td style="width:33%; border:none; text-align:center; font-size:10pt; font-weight:bold; color:#0a3f73; padding:4pt 8pt 30pt;">
                @if ($loop->last)يعتمد،،،<br>@endif
                {{ $title }}
            </td>
        @endforeach
    </tr>
</table>

</body>
</html>
