<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>نموذج معايرة 1 - حصر أجهزة القياس والاختبار</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8.5pt; direction: rtl; color: #0a3f73; }

        /* ─── Body content (page header/footer set programmatically) ─── */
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

        .page-break { page-break-after: always; }
    </style>
</head>

<body>

@php
    $logoPath = $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image)
        : null;

    $dnaAgent = '0112396161';
    $dnaResp  = 'خالد الزهراني';
    $dnaTicks = ['✓','-','✓','✓','-','-','✓','-','-'];

    $dnaRows = [
        ['Hamilton Micro Lab Star Autolyse', 'RUH-DNA-18'],
        ['Hamilton Micro Lab Star Autolyse', 'RUH-DNA-20'],
        ['Hamilton Micro Lab Star Autolyse', 'RUH-DNA-22'],
        ['Automate Express',                 'RUH-DNA-23'],
        ['Real Time 7500 PCR System',        'RUH-DNA-24'],
        ['Real Time 7500 PCR System',        'RUH-DNA-25'],
        ['Real Time 7500 PCR System',        'RUH-DNA-26'],
        ['Automate Express',                 'RUH-DNA-31'],
        ['Hamilton Micro Lab Star Let',      'RUH-DNA-32'],
        ['PCR 9700',                         'RUH-DNA-35'],
        ['PCR 9700',                         'RUH-DNA-36'],
        ['PCR 9700',                         'RUH-DNA-37'],
        ['Hamilton Micro Lab Star CE Setup', 'RUH-DNA-43'],
        ['Biomek 3000',                      'RUH-DNA-44'],
        ['Genetic Analyzer 3500XL',          'RUH-DNA-45'],
        ['Genetic Analyzer 3500XL',          'RUH-DNA-46'],
        ['Hamilton Sample Access Manager',   'RUH-DNA-47'],
        ['Hamilton Sample Access Manager',   'RUH-DNA-48'],
        ['REMP Sample Management',           'RUH-DNA-52'],
        ['Genetic Analyzer 3500XL',          'RUH-DNA-54'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-55'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-56'],
        ['Genetic Analyzer 3500XL',          'RUH-DNA-60'],
        ['Biomek 3000',                      'RUH-DNA-61'],
        ['BSD Punching Machine',             'RUH-DNA-62'],
        ['Hamilton Micro Lab Star Let Easy Punch', 'RUH-DNA-63'],
        ['Hamilton Micro Lab Star Let Easy Punch', 'RUH-DNA-64'],
        ['Hamilton Micro Lab Star Let Easy Punch', 'RUH-DNA-65'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-70'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-71'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-72'],
        ['Hamilton Micro Lab Star Autolyse', 'RUH-DNA-77'],
        ['Hamilton Micro Lab Star Let',      'RUH-DNA-78'],
        ['Automate Express',                 'RUH-DNA-79'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-80'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-81'],
        ['Veriti 96 well Thermal Cycler',    'RUH-DNA-82'],
        ['Genetic Analyzer 3500XL',          'RUH-DNA-83'],
        ['Genetic Analyzer 3500XL',          'RUH-DNA-84'],
        ['Hamilton Micro Lab Star Let Easy Punch', 'RUH-DNA-86'],
        ['Hamilton Micro Lab Star Let Easy Punch', 'RUH-DNA-87'],
    ];

    $divisions = [
        ['name' => 'الفحوص الوراثية',          'rows' => $dnaRows],
        ['name' => 'السموم والمخدرات',         'rows' => []],
        ['name' => 'الكيميائية الجنائية',      'rows' => []],
        ['name' => 'قواعد المعلومات الوراثية', 'rows' => []],
        ['name' => 'الطب الشرعي',              'rows' => []],
    ];
@endphp

{{-- Page header/footer are injected programmatically by the controller via
     mPDF's SetHTMLHeader/SetHTMLFooter so they repeat on every page. --}}

@foreach ($divisions as $divIdx => $div)
    @if (!$loop->first)<pagebreak />@endif

    <div class="frame">
        <div class="title">نموذج حصر أجهزة القياس والاختبار <span class="ref">(1027/1)</span></div>
        <div class="division">شعبة: {{ $div['name'] }}</div>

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
                @if (count($div['rows']) > 0)
                    @foreach ($div['rows'] as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="name">{{ $row[0] }}</td>
                            <td class="code">{{ $row[1] }}</td>
                            <td>{{ $dnaAgent }}</td>
                            @foreach ($dnaTicks as $tick)
                                <td class="tick">{{ $tick }}</td>
                            @endforeach
                            <td>{{ $dnaResp }}</td>
                        </tr>
                    @endforeach
                @else
                    @for ($i = 1; $i <= 28; $i++)
                        <tr>
                            <td>{{ $i }}</td>
                            <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                            <td>&nbsp;</td><td>&nbsp;</td>
                            <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                            <td>&nbsp;</td>
                        </tr>
                    @endfor
                @endif
            </tbody>
        </table>

        @if ($loop->last)
            @php
                // All three signers controllable from Project settings; rank/name
                // print only when filled (blank = wet signature).
                $spTitle = trim((string) optional($project)->cal_support_title)  ?: 'مدير شعبة الإسناد الفني';
                $spRank  = trim((string) optional($project)->cal_support_rank);
                $spName  = trim((string) optional($project)->cal_support_name);
                $dvTitle = trim((string) optional($project)->cal_division_title) ?: 'مدير الشعبة';
                $dvRank  = trim((string) optional($project)->cal_division_rank);
                $dvName  = trim((string) optional($project)->cal_division_name);
                $apTitle = trim((string) optional($project)->director_title)     ?: 'مدير إدارة المختبرات الجنائية';
                $apRank  = trim((string) optional($project)->director_rank);
                $apName  = trim((string) optional($project)->director_name);
            @endphp
            <table class="signatures">
                <tr>
                    <td>
                        <strong>{{ $spTitle }}</strong><br>
                        @if ($spRank !== ''){{ $spRank }}<br>@endif<br>
                        @if ($spName !== '')<strong>{{ $spName }}</strong>@endif
                    </td>
                    <td>
                        <strong>{{ $dvTitle }}</strong><br>
                        @if ($dvRank !== ''){{ $dvRank }}<br>@endif<br>
                        @if ($dvName !== '')<strong>{{ $dvName }}</strong>@endif
                    </td>
                    <td>
                        <strong>{{ $apTitle }}</strong><br>
                        @if ($apRank !== ''){{ $apRank }}<br>@endif<br>
                        @if ($apName !== '')<strong>{{ $apName }}</strong>@endif
                    </td>
                </tr>
            </table>
        @endif
    </div>
@endforeach

</body>
</html>
