<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>طلب معايرة #{{ $calibration->id }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10pt; direction: rtl; color: #0a3f73; }
        .frame { border: 1.2pt solid #1f5fb0; border-radius: 12pt; padding: 8pt 12pt 14pt 12pt; }
        .title { text-align: center; font-size: 13pt; font-weight: bold; color: #0a3f73; margin: 4pt 0 8pt 0; }

        .info { width: 100%; border-collapse: collapse; margin: 4pt 0 10pt 0; font-size: 10pt; color: #000; }
        .info td { border: 0.5pt solid #555; padding: 5pt 8pt; }
        .info .lbl { background: #eef2f7; font-weight: bold; width: 22%; color: #0a3f73; }

        table.data { width: 100%; border-collapse: collapse; font-size: 10pt; color: #000; }
        table.data th, table.data td { border: 0.5pt solid #555; padding: 5pt 6pt; text-align: center; vertical-align: middle; }
        table.data thead th { background-color: #cfe0b8; color: #1a3818; font-weight: bold; }
        table.data td.name { text-align: right; }
        table.data td.code { font-family: monospace; }

        .signatures { width: 100%; margin-top: 26pt; }
        .signatures td { border: none; text-align: center; font-size: 10.5pt; color: #0a3f73; padding: 6pt; line-height: 1.7; }
    </style>
</head>

<body>

@php
    $statusMap = [
        'pending_manager'  => 'بانتظار اعتماد المدير',
        'manager_approved' => 'معتمد من المدير',
        'rejected_manager' => 'مرفوض (المدير)',
        'em_accepted'      => 'مقبول من الإسناد الفني',
        'on_hold'          => 'معلّق — بانتظار الشركة',
        'rejected_em'      => 'مرفوض (الإسناد الفني)',
        'company_assigned' => 'تم الإسناد لشركة',
        'completed'        => 'مكتمل',
    ];
    $statusLabel = $statusMap[$calibration->status] ?? $calibration->status;
@endphp

{{-- Header/footer injected by the controller via mPDF SetHTMLHeader/Footer. --}}

<div class="frame">
    <div class="title">
        {{ $isAux ? 'طلب معايرة أجهزة مساندة' : 'طلب معايرة أجهزة تحليل' }}
    </div>

    <table class="info">
        <tr>
            <td class="lbl">رقم الطلب</td><td>{{ $calibration->id }}</td>
            <td class="lbl">الشعبة / التخصص</td><td>{{ $specialtyLabel ?: '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">مقدّم الطلب</td><td>{{ optional($calibration->requestedBy)->name ?: '—' }}</td>
            <td class="lbl">التاريخ</td><td>{{ optional($calibration->created_at)->format('Y-m-d') ?: '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">الحالة</td><td colspan="3">{{ $statusLabel }}</td>
        </tr>
        @if (trim((string) $calibration->notes) !== '')
            <tr><td class="lbl">ملاحظات</td><td colspan="3" style="text-align:right">{{ $calibration->notes }}</td></tr>
        @endif
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:6%">م</th>
                <th>اسم الجهاز</th>
                @if ($isAux)
                    <th style="width:18%">الكمية</th>
                @else
                    <th style="width:24%">الكود</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($devices as $i => $row)
                @php
                    if ($isAux) {
                        $inst = $row->auxiliaryInstrument;
                        $label = $inst?->instrument_name ?? '—';
                        $qty = (int) ($row->quantity ?? $inst?->quantity ?? 1);
                    } else {
                        $eq = $row->equipment;
                        $label = optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? '—';
                        $code = optional($eq)->code ?? '—';
                    }
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="name">{{ $label }}</td>
                    @if ($isAux)
                        <td>{{ $qty }}</td>
                    @else
                        <td class="code">{{ $code }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="3" style="color:#666">لا توجد أجهزة مرفقة بالطلب.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Two configurable signers (position + optional rank/name) from Project settings. --}}
    @php
        $spTitle = trim((string) optional($project)->cal_support_title) ?: 'مدير شعبة الإسناد الفني';
        $spRank  = trim((string) optional($project)->cal_support_rank);
        $spName  = trim((string) optional($project)->cal_support_name);
        $apTitle = trim((string) optional($project)->director_title) ?: 'مدير إدارة المختبرات الجنائية';
        $apRank  = trim((string) optional($project)->director_rank);
        $apName  = trim((string) optional($project)->director_name);
    @endphp
    <table class="signatures">
        <tr>
            <td style="width:50%; padding-top:30pt">
                <strong>{{ $spTitle }}</strong><br><br>
                @if ($spRank !== ''){{ $spRank }}<br>@endif
                @if ($spName !== '')<strong>{{ $spName }}</strong>@endif
            </td>
            <td style="width:50%; padding-top:30pt">
                <strong>يعتمد ،،، {{ $apTitle }}</strong><br><br>
                @if ($apRank !== ''){{ $apRank }}<br>@endif
                @if ($apName !== '')<strong>{{ $apName }}</strong>@endif
            </td>
        </tr>
    </table>
</div>

</body>
</html>
