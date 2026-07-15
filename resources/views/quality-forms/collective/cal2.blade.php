<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>سجل ضباط الاتصال للأجهزة (1027/2)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; direction: rtl; color: #0a3f73; }
        .frame { border: 1.2pt solid #1f5fb0; border-radius: 12pt; padding: 8pt 12pt 14pt 12pt; }
        .title { text-align: center; font-size: 13pt; font-weight: bold; color: #0a3f73; margin: 4pt 0 8pt 0; }
        .title .ref { float: left; font-size: 12pt; }

        .info { width: 100%; margin: 4pt 0 8pt 0; font-size: 10pt; color: #0a3f73; }
        .info td { padding: 2pt 0; }

        table.data { width: 100%; border-collapse: collapse; font-size: 10pt; color: #000; }
        table.data th, table.data td { border: 0.5pt solid #555; padding: 5pt 6pt; text-align: center; vertical-align: middle; }
        table.data thead th { background-color: #cfe0b8; color: #1a3818; font-weight: bold; }
        table.data td.name { text-align: right; }
        table.data td.code { font-family: monospace; }

        .signatures { width: 100%; margin-top: 18pt; }
        .signatures td { border: none; text-align: center; font-size: 10.5pt; color: #0a3f73; padding: 4pt; line-height: 1.6; }
    </style>
</head>

<body>

@php
    // Two calibration signers. Per-form override (form_data) wins, else Project settings.
    $approver = $d['approver'] ?? [];
    $apTitle = trim((string) ($approver['title'] ?? '')) ?: (optional($project)->director_title ?: 'مدير إدارة المختبرات الجنائية');
    $apRank  = trim((string) ($approver['rank']  ?? '')) ?: trim((string) optional($project)->director_rank);
    $apName  = trim((string) ($approver['name']  ?? '')) ?: trim((string) optional($project)->director_name);
    $spTitle = trim((string) optional($project)->cal_support_title) ?: 'مدير شعبة الإسناد الفني';
    $spRank  = trim((string) optional($project)->cal_support_rank);
    $spName  = trim((string) optional($project)->cal_support_name);
@endphp

{{-- Header/footer injected by the controller via mPDF SetHTMLHeader/Footer. --}}

<div class="frame">
    <div class="title">سجل ضباط الاتصال للأجهزة <span class="ref">(1027/2)</span></div>

    <table class="info">
        <tr>
            <td style="text-align:right; width:50%"><strong>الشعبة:</strong> {{ $specialtyLabel }}</td>
            <td style="text-align:left; width:50%"><strong>تاريخ الرصد:</strong> {{ ($d['monitoring_date'] ?? '') ?: '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">م</th>
                <th style="width: 38%;">اسم الجهاز</th>
                <th style="width: 17%;">الكود</th>
                <th style="width: 22%;">ضابط الاتصال</th>
                <th style="width: 18%;">رقم الاتصال</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($form->devices as $i => $device)
                @php
                    $eq = $device->equipment;
                    $devName = optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? ('#' . $device->equipment_id);
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="name">{{ $devName }}</td>
                    <td class="code">{{ $device->displayCode() ?: '—' }}</td>
                    <td>{{ $device->d('contact_officer') ?: '—' }}</td>
                    <td>{{ $device->d('contact_number') ?: '—' }}</td>
                </tr>
            @empty
                @for ($i = 1; $i <= 15; $i++)
                    <tr><td>{{ $i }}</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr>
                @endfor
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td style="width:50%">
                <strong>{{ $spTitle }}</strong><br><br>
                @if ($spRank !== ''){{ $spRank }}<br>@endif
                @if ($spName !== '')<strong>{{ $spName }}</strong>@endif
            </td>
            <td style="width:50%">
                <strong>يعتمد،،،</strong><br>
                {{ $apTitle }}<br><br>
                @if ($apRank !== ''){{ $apRank }}<br>@endif
                @if ($apName !== '')<strong>{{ $apName }}</strong>@endif
            </td>
        </tr>
    </table>
</div>

</body>
</html>
