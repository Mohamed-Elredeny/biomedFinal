<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>سجل متابعة العمل على الجهاز (1011/7)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #000; }

        /* ── Official institution header (header1.xml of the template) ── */
        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 4pt; }
        table.fsl td { vertical-align: middle; padding: 1pt 0; }
        /* Left block hugs the far-left edge */
        .ministry { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.5; text-align: left; }
        /* Right block hugs the far-right edge */
        .meta-ar { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.6; text-align: right; }
        .fsl-en { font-weight: bold; font-size: 9pt; }

        /* ── Sub-header: manual / legend / instrument code ── */
        table.subhead { width: 100%; border-collapse: collapse; margin: 4pt 0; }
        table.subhead td { font-size: 8.5pt; vertical-align: middle; padding: 2pt 4pt; }
        .manual { font-weight: bold; }
        .legend { text-align: center; white-space: nowrap; }
        .code { text-align: right; font-weight: bold; }

        .title { text-align: center; font-size: 13pt; font-weight: bold; margin: 4pt 0 6pt 0; }
        .title .ref { font-size: 11pt; }

        /* ── Main grid (all horizontal) ── */
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 9pt; }
        table.data th, table.data td { border: 0.6pt solid #000; padding: 4pt 4pt; text-align: center; vertical-align: middle; }
        table.data thead th { background-color: #e5e7eb; font-weight: bold; }
        .task { text-align: left; }
        .freq { font-weight: bold; font-size: 8pt; }
        .rowlabel { text-align: right; font-weight: bold; }
        .mark-yes { font-weight: bold; font-size: 11pt; }
        .mark-no  { font-weight: bold; font-size: 11pt; }
        .mark-na  { font-size: 8pt; color: #333; }
    </style>
</head>

<body>

@php
    use App\Models\QualityFormDevice;
    $quarters = QualityFormDevice::QUARTERS;   // q1..q4 => Q1..Q4
    $groups   = QualityFormDevice::TASK_GROUPS;

    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image)
        : null;

    $glyph = function ($v) {
        return match ($v) {
            'yes' => ['√',  'mark-yes'],
            'no'  => ['X',  'mark-no'],
            'na'  => ['NA', 'mark-na'],
            default => ['', ''],
        };
    };
@endphp

{{-- ── Official FSL header: left block flush-left, right block flush-right,
        center = bism-Allah + logo + lab name ── --}}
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
            <div>التاريخ: {{ data_get(optional($device->qualityForm)->form_data, 'header_date') ?: optional(optional($device->qualityForm)->created_at)->format('Y-m-d') }}</div>
        </td>
    </tr>
</table>

{{-- ── Manual / legend / instrument code ── --}}
<table class="subhead">
    <tr>
        <td class="manual" style="width:38%;">Chemistry &amp; Toxicology Procedure Manual</td>
        <td class="legend" style="width:34%;">Not Applicable = NA&nbsp;&nbsp;&bull;&nbsp;&nbsp;X = No&nbsp;&nbsp;&bull;&nbsp;&nbsp;&radic; = yes</td>
        <td class="code" style="width:28%;">Instrument Code: {{ $device->displayCode() ?: '________' }}</td>
    </tr>
</table>

<div class="title">سجل متابعة العمل على الجهاز <span class="ref">(1011/7)</span></div>

{{-- ── Main grid: Task | Frequency | Q1..Q4 (all horizontal) ── --}}
<table class="data">
    <colgroup>
        <col style="width:34%;">   {{-- task --}}
        <col style="width:14%;">   {{-- frequency --}}
        @foreach ($quarters as $qKey => $qLabel)<col style="width:13%;">@endforeach
    </colgroup>

    <thead>
        <tr>
            <th class="task">Task</th>
            <th>Frequency</th>
            @foreach ($quarters as $qKey => $qLabel)
                <th>{{ $qLabel }}</th>
            @endforeach
        </tr>
    </thead>

    <tbody>
        {{-- Date / Initials / Comments rows --}}
        @foreach (['date' => 'Date', 'initials' => 'Initials', 'comments' => 'Comments (if any)'] as $field => $label)
            <tr>
                <td class="rowlabel" colspan="2">{{ $label }}</td>
                @foreach ($quarters as $qKey => $qLabel)
                    <td>{{ $field === 'date' ? $device->displayMetaDate($qKey) : $device->meta($qKey, $field) }}</td>
                @endforeach
            </tr>
        @endforeach

        {{-- Task rows grouped by frequency (horizontal, merged frequency cell) --}}
        @foreach ($groups as $group)
            @php $count = count($group['tasks']); @endphp
            @foreach ($group['tasks'] as $i => $task)
                <tr>
                    @if ($group['frequency'] === '')
                        <td class="task" colspan="2" style="font-weight:bold;">{{ $task['label'] }}</td>
                    @else
                        <td class="task">{{ $task['label'] }}</td>
                        @if ($i === 0)
                            <td class="freq" rowspan="{{ $count }}">{{ $group['frequency'] }}</td>
                        @endif
                    @endif

                    @foreach ($quarters as $qKey => $qLabel)
                        @php [$mark, $cls] = $glyph($device->value($qKey, $task['key'])); @endphp
                        <td class="{{ $cls }}">{{ $mark }}</td>
                    @endforeach
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>

</body>
</html>
