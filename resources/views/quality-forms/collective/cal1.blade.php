<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>حصر أجهزة القياس والاختبار (1027/1)</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8.5pt; direction: rtl; color: #0a3f73; }
        .frame { border: 1.2pt solid #1f5fb0; border-radius: 12pt; padding: 6pt 6pt 8pt 6pt; }
        .title { text-align: center; font-size: 12pt; font-weight: bold; color: #0a3f73; margin: 2pt 0 4pt 0; }
        .title .ref { float: left; font-size: 11pt; }
        .division { text-align: right; font-size: 10pt; font-weight: bold; color: #0a3f73; margin: 2pt 0 4pt 0; }

        table.data { width: 100%; border-collapse: collapse; font-size: 7.5pt; color: #000; }
        table.data th, table.data td { border: 0.5pt solid #555; padding: 2pt 3pt; text-align: center; vertical-align: middle; }
        table.data thead th { background-color: #cfe0b8; color: #1a3818; font-weight: bold; }
        table.data td.name { text-align: right; font-size: 7.5pt; }
        table.data td.code { font-family: monospace; font-size: 7.5pt; }
        table.data .tick { font-size: 9pt; }

        .signatures { width: 100%; margin-top: 16pt; }
        .signatures td { border: none; text-align: center; font-size: 9pt; color: #0a3f73; padding: 4pt 8pt; line-height: 1.5; }
    </style>
</head>

<body>

@php
    // Three signers: per-form override (form_data['signatures']) wins, else the
    // global Project settings (support / division / approver). Rank + name print
    // only when filled (blank = wet signature).
    $settingsDefaults = [
        ['title' => trim((string) optional($project)->qf_maintenance_title) ?: 'مدير قسم الصيانة',      'rank' => trim((string) optional($project)->cal_support_rank),  'name' => trim((string) optional($project)->cal_support_name)],
        ['title' => trim((string) optional($project)->cal_division_title) ?: 'مدير الشعبة',                   'rank' => trim((string) optional($project)->cal_division_rank), 'name' => trim((string) optional($project)->cal_division_name)],
        ['title' => trim((string) optional($project)->director_title)     ?: 'مدير إدارة المختبرات الجنائية', 'rank' => trim((string) optional($project)->director_rank),     'name' => trim((string) optional($project)->director_name)],
    ];
    $rows = $d['signatures'] ?? [];
    $sigs = [];
    for ($i = 0; $i < 3; $i++) {
        $s = $rows[$i] ?? [];
        $def = $settingsDefaults[$i];
        $sigs[] = [
            'title' => trim((string) ($s['title'] ?? '')) ?: $def['title'],
            'rank'  => trim((string) ($s['rank'] ?? '')) ?: $def['rank'],
            'name'  => trim((string) ($s['name'] ?? '')) ?: $def['name'],
        ];
    }

    $conds = ['temp', 'dust', 'emag', 'radiation', 'power', 'sound', 'vibration'];
@endphp

{{-- Header/footer injected by the controller via mPDF SetHTMLHeader/Footer. --}}

<div class="frame">
    <div class="title">نموذج حصر أجهزة القياس والاختبار <span class="ref">(1027/1)</span></div>
    <div class="division">شعبة: {{ $specialtyLabel }}</div>

    <table class="data">
        <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">م</th>
                <th rowspan="2" style="width: 18%;">الجهاز</th>
                <th rowspan="2" style="width: 10%;">الكود</th>
                <th rowspan="2" style="width: 9%;">الوكيل/<br>رقم الاتصال</th>
                <th colspan="2">نوع المعايرة/التاريخ</th>
                <th colspan="7">الظروف التي يحتاجها الجهاز</th>
                <th rowspan="2" style="width: 10%;">مسئول الجهاز في المختبر</th>
            </tr>
            <tr>
                <th>داخلية</th>
                <th>خارجية</th>
                <th>الحرارة /<br>الرطوبة</th>
                <th>الغبار</th>
                <th>الكهرو<br>مغناطيسي</th>
                <th>إشعاع</th>
                <th>كهرباء</th>
                <th>صوت</th>
                <th>مستوى<br>الاهتزاز</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($form->devices as $i => $device)
                @php
                    $eq      = $device->equipment;
                    $devName = optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? ('#' . $device->equipment_id);
                    $calDate = trim((string) $device->d('inv_cal_date'));
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="name">{{ $devName }}</td>
                    <td class="code">{{ $device->displayCode() ?: '—' }}</td>
                    <td>{{ $device->d('inv_agent') ?: '—' }}</td>
                    <td class="tick">{{ $device->d('inv_cal_internal') ? ($calDate ?: '✓') : '' }}</td>
                    <td class="tick">{{ $device->d('inv_cal_external') ? ($calDate ?: '✓') : '' }}</td>
                    @foreach ($conds as $c)
                        <td class="tick">{{ $device->d('inv_cond_' . $c) }}</td>
                    @endforeach
                    <td>{{ $device->d('inv_responsible') ?: '' }}</td>
                </tr>
            @empty
                @for ($i = 1; $i <= 20; $i++)
                    <tr>
                        <td>{{ $i }}</td>
                        <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                        <td>&nbsp;</td><td>&nbsp;</td>
                        <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endfor
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            @foreach ($sigs as $s)
                {{-- Positions only (no rank / personal name) — signed by hand.
                     Titles come from Project settings, or this form's own override. --}}
                <td style="width:33%">
                    @if ($loop->last)<strong>يعتمد،،،</strong><br>@endif
                    <strong>{{ $s['title'] }}</strong><br><br><br>
                </td>
            @endforeach
        </tr>
    </table>
</div>

</body>
</html>
