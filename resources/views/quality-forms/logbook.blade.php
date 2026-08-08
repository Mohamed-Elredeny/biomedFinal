<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Equipment Log Book (1011/3)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #000; }

        table.fsl { width: 100%; border-collapse: collapse; margin-bottom: 4pt; }
        table.fsl td { vertical-align: middle; padding: 1pt 0; }
        .ministry { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.5; text-align: left; }
        .meta-ar { font-weight: bold; color: #0a3f73; font-size: 8.5pt; line-height: 1.6; text-align: right; }
        .fsl-en { font-weight: bold; font-size: 9pt; }

        .title { text-align: center; font-size: 13pt; font-weight: bold; color: #0a3f73; margin: 4pt 0; }
        .title .ar { font-family: 'DejaVu Sans'; }
        .title .ref { font-size: 11pt; }

        .section { background: #d9e2ef; font-weight: bold; padding: 4pt 6pt; border: 0.6pt solid #000; margin-top: 10pt; font-size: 9.5pt; }

        table.kv, table.log { width: 100%; border-collapse: collapse; }
        table.kv td, table.log th, table.log td { border: 0.6pt solid #000; padding: 4pt 6pt; vertical-align: top; }
        table.kv .label { width: 34%; font-weight: bold; background: #f3f4f6; }
        table.log th { background: #eef2f7; font-weight: bold; text-align: center; font-size: 8.5pt; }
        table.log td { text-align: center; height: 16pt; }
        table.log td.l { text-align: left; }
        .muted { color: #666; }
    </style>
</head>

<body>

@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;
    $eq = $device->equipment;

    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('Y-m-d') : '';

    $details = [
        'Equipment Name / Code'      => trim((optional(optional($eq)->equipname)->name_en ?? '') . ' / ' . ($device->displayCode() ?: '')),
        'Serial Number'              => optional($eq)->serial_number,
        'Model and Make'             => trim((optional($eq)->model ?? '') . ' ' . (optional(optional($eq)->manufacturer)->name_en ?? '')),
        'Receiving Date'             => $fmt(optional($eq)->purchase_date ?? optional($eq)->transfer_in_date ?? optional($eq)->install_date),
        'Location'                   => optional($eq)->room ?? optional(optional($eq)->site)->name_en,
        'Installation Date / Year'   => $fmt(optional($eq)->install_date),
        'Warranty Period'            => $fmt(optional($eq)->warranty_end_date),
        'Cost'                       => optional($eq)->price,
        'Company Origin'             => optional(optional($eq)->manufacturer)->name_en,
        'Condition When Received'    => optional($eq)->acqusition_method,
        'Specifications'             => '',
        'Supplier Name'              => optional(optional($eq)->company)->name_en,
        'Supplier Contact Information' => optional(optional($eq)->company)->phone ?? '',
        'Calibration Frequency'      => optional($eq)->ppm_frequency,
        'Manual(s) available'        => $device->d('manuals'),
        'Other Related Information'  => optional($eq)->note,
    ];
    // Specifications can be hand-entered on the edit screen.
    if (trim((string) $device->d('specifications')) !== '') {
        $details['Specifications'] = $device->d('specifications');
    }

    // Saved calibration-record rows (edit screen). Pad to 8 rows for writing.
    $calRecords = (array) $device->d('cal_records', []);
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
            <div>التاريخ: {{ data_get(optional($device->qualityForm)->form_data, 'header_date') ?: optional(optional($device->qualityForm)->created_at)->format('Y-m-d') }}</div>
        </td>
    </tr>
</table>

<div class="title">Equipment Log Book &nbsp; <span class="ar">سجل المعدات والأجهزة</span> <span class="ref">(1011/3)</span></div>

<div class="section">Equipment Details Record</div>
<table class="kv">
    @foreach ($details as $label => $value)
        <tr>
            <td class="label">{{ $label }}</td>
            <td>{{ ($value === null || $value === '') ? '' : $value }}</td>
        </tr>
    @endforeach
</table>

<div class="section">Equipment Maintenance / Service Record (History Sheet)</div>
<table class="log">
    <thead>
        <tr>
            <th style="width:6%;">Sr. No.</th>
            <th style="width:14%;">Date</th>
            <th style="width:48%;">Maintenance / Service Done</th>
            <th style="width:16%;">Signature</th>
            <th style="width:16%;">Remarks</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($history as $i => $wo)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $fmt($wo->wo_date) }}</td>
                <td class="l">
                    {{ trim((string) ($wo->repair ?: $wo->engineer_comment)) ?: ($wo->type . ' workorder') }}
                    @if (optional($wo->engineer)->name_en)
                        <span class="muted">— {{ $wo->engineer->name_en }}</span>
                    @endif
                </td>
                <td></td>
                <td>{{ $wo->type }} / {{ $wo->wo_status }}</td>
            </tr>
        @empty
            @for ($r = 0; $r < 6; $r++)
                <tr><td></td><td></td><td></td><td></td><td></td></tr>
            @endfor
        @endforelse
        @if ($history->count())
            @for ($r = 0; $r < 3; $r++)
                <tr><td></td><td></td><td></td><td></td><td></td></tr>
            @endfor
        @endif
    </tbody>
</table>

<div class="section">Equipment Calibration Record (for measuring equipment only)</div>
<table class="log">
    <thead>
        <tr>
            <th style="width:6%;">Sr. No.</th>
            <th style="width:22%;">Parameters checked / calibrated</th>
            <th style="width:14%;">Calibration Date</th>
            <th style="width:14%;">Uncertainty</th>
            <th style="width:18%;">Calibrated by</th>
            <th style="width:14%;">Next Date</th>
            <th style="width:12%;">Remarks</th>
        </tr>
    </thead>
    <tbody>
        @php $calRowCount = max(8, count($calRecords)); @endphp
        @for ($r = 0; $r < $calRowCount; $r++)
            @php $rec = $calRecords[$r] ?? []; @endphp
            <tr>
                <td>{{ array_filter($rec) ? $r + 1 : '' }}</td>
                <td class="l">{{ $rec['param'] ?? '' }}</td>
                <td>{{ !empty($rec['cal_date']) ? $fmt($rec['cal_date']) : '' }}</td>
                <td>{{ $rec['uncertainty'] ?? '' }}</td>
                <td>{{ $rec['calibrated_by'] ?? '' }}</td>
                <td>{{ !empty($rec['next_date']) ? $fmt($rec['next_date']) : '' }}</td>
                <td>{{ $rec['remarks'] ?? '' }}</td>
            </tr>
        @endfor
    </tbody>
</table>

</body>
</html>
