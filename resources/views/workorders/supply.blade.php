<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Supply Consumables / IT Systems Request</title>
    <style>
        @page {
            margin: 15mm 10mm 10mm 10mm;
        }
        body {
            font-family: 'Arial', sans-serif;
            font-size: 12pt;
            margin: 0;
            padding: 0;
            direction: rtl;
        }
        .tbl_head p {
            margin-top: 0pt;
            margin-bottom: 0pt;
            text-align: center;
            font-size: 12pt;
        }
        /* Label cells styling */
        .label-cell {
            background-color: #d9d9d9;
            font-weight: bold;
            padding: 4pt 6pt;
            border: 0.75pt solid #000;
            vertical-align: middle;
            font-size: 11pt;
        }
        .value-cell {
            padding: 4pt 6pt;
            border: 0.75pt solid #000;
            vertical-align: middle;
            font-size: 11pt;
        }
        .section-title {
            font-size: 13pt;
            font-weight: bold;
            margin-top: 6pt;
            margin-bottom: 2pt;
            text-align: right;
        }
        .footer-header {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
            padding: 4pt;
            border: 0.75pt solid #000;
            font-size: 12pt;
        }
        .footer-cell {
            padding: 5pt;
            border: 0.75pt solid #000;
            vertical-align: top;
            font-size: 10pt;
        }
    </style>
</head>

<body>
    @php
        $isSupply = $workorder->type === 'Supply';
        $isServices = $workorder->type === 'Services';
        $supplyType = $workorder->supply_type ?? '-';

        $isClosed = $workorder->wo_status === 'Closed';
        $isRejected = $workorder->approval_status === 'Rejected';
        // "تم الصرف" stamp shows ONLY after the Engineer Manager has fully RESOLVED the
        // workorder (i.e. central_engineer_resolved_at is set). Just confirming receipt
        // or rejecting is NOT enough — the supply hasn't actually been issued yet.
        $isApproved = !empty($workorder->central_engineer_resolved_at);

        $supplyTypeLabels = [
            'equipment' => 'معدات / Equipment',
            'gas' => 'غازات / Gas',
            'ink' => 'أحبار / Ink',
            'consumable' => 'مستهلكات / Consumable',
        ];
        $supplyTypeLabel = $supplyTypeLabels[$supplyType] ?? $supplyType;

        $inkTypeLabels = [
            'device' => 'طابعة جهاز / Device',
            'office' => 'طابعة مكتبية / Office',
        ];
        $inkTypeLabel = $inkTypeLabels[$workorder->ink_type ?? ''] ?? '-';
    @endphp
    <div dir="rtl">
        {{-- ============= HEADER ============= --}}
        <div dir="rtl" style="text-align: left">
            <table cellspacing="0" cellpadding="0" style="
                            width: 553.6pt;
                            margin-right: 9pt;
                            margin-left: 9pt;
                            border: 0.75pt solid #000000;
                            border-collapse: collapse;
                            float: right;
                        ">
                <tbody>
                    <tr style="height: 33.9pt">
                        <td rowspan="3" class="tbl_head" style="
                                    width: 199.55pt;
                                    border-left-style: solid;
                                    border-left-width: 0.75pt;
                                    border-bottom-style: solid;
                                    border-bottom-width: 0.75pt;
                                    padding-right: 5.03pt;
                                    padding-left: 5.03pt;
                                    vertical-align: top;
                                    text-align: center;
                                    ">
                            <p dir="rtl">
                                <strong><span style="font-size: 12pt">المملكة العربيــــــة السعودية</span></strong>
                            </p>
                            <p dir="rtl">
                                <strong><span style="font-size: 12pt">وزارة الداخلية/ الأمن العام</span></strong>
                            </p>
                            <p dir="rtl">
                                <strong><span style="font-size: 12pt">الإدارة العامة للأدلة الجنائية</span></strong>
                            </p>
                            <p dir="rtl">
                                <strong><span style="font-size: 12pt">إدارة المختبرات الجنائية&nbsp;</span></strong>
                            </p>
                            <p dir="rtl">
                                <strong>شعبة الإسناد الفني</strong>
                            </p>
                        </td>
                        <td rowspan="3" style="
                                    width: 131.25pt;
                                    border-right-style: solid;
                                    border-right-width: 0.75pt;
                                    border-left-style: solid;
                                    border-left-width: 0.75pt;
                                    border-bottom-style: solid;
                                    border-bottom-width: 0.75pt;
                                    padding-right: 5.03pt;
                                    padding-left: 5.03pt;
                                    vertical-align: middle;
                                    text-align: center;
                                    ">
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 10pt">
                                <img src="{{ storage_path('app/public/') . $project->image }}" style="width:100px;">
                            </p>
                        </td>
                        <td style="
                                    border-right-style: solid;
                                    border-right-width: 0.75pt;
                                    border-bottom-style: solid;
                                    border-bottom-width: 0.75pt;
                                    padding-right: 5.03pt;
                                    padding-left: 5.03pt;
                                    vertical-align: bottom;
                                    ">
                            <p dir="ltr" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 11pt">
                                <strong>Kingdome of Saudi Arabia</strong>
                            </p>
                            <p dir="ltr" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 11pt">
                                <strong>Ministry of Interior/Public Security</strong>
                            </p>
                        </td>
                    </tr>
                    <tr style="height: 28.95pt">
                        <td style="
                                    border-top-style: solid;
                                    border-top-width: 0.75pt;
                                    border-right-style: solid;
                                    border-right-width: 0.75pt;
                                    border-bottom-style: solid;
                                    border-bottom-width: 0.75pt;
                                    padding-right: 5.03pt;
                                    padding-left: 5.03pt;
                                    vertical-align: bottom;
                                    ">
                            <p dir="ltr" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 11pt">
                                <strong>General Department Of Criminal Evidence</strong>
                            </p>
                            <p dir="ltr" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 11pt">
                                <strong>Forensic Laboratories Directorate</strong>
                            </p>
                        </td>
                    </tr>
                    <tr style="height: 29.4pt">
                        <td style="
                                border-top-style: solid;
                                border-top-width: 0.75pt;
                                border-right-style: solid;
                                border-right-width: 0.75pt;
                                padding-right: 5.03pt;
                                padding-left: 5.03pt;
                                vertical-align: bottom;
                                ">
                            <p dir="ltr" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 11pt">
                                <strong>Technical Support Section</strong>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- ============= TITLE ============= --}}
        <p dir="rtl" style="
                    margin-top: 4pt;
                    margin-bottom: 2pt;
                    text-align: center;
                    font-size: 14pt;
                    ">
            <strong>أمر عمل رقم: {{ $workorder->id }}</strong>
        </p>

        {{-- ============= MAIN CONTENT TABLE ============= --}}
        <div dir="rtl" style="text-align: left">
            <table cellspacing="0" cellpadding="0" style="
                        width: 553.6pt;
                        border: 0.75pt solid #000000;
                        border-collapse: collapse;
                        ">
                <tbody>
                    <tr>
                        <td style="
                                    width: 542.05pt;
                                    border-bottom-style: solid;
                                    border-bottom-width: 0.75pt;
                                    padding-right: 5.03pt;
                                    padding-left: 5.03pt;
                                    vertical-align: top;
                                    ">

                            {{-- ======= DATA INFO TABLE ======= --}}
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                        border: 0.75pt solid #000;
                                        border-collapse: collapse;
                                        width: 100%;
                                        ">
                                    <tbody>
                                        {{-- Row 1: نوع الطلب | تاريخ أمر العمل --}}
                                        <tr>
                                            <td class="label-cell" style="width: 120pt;">
                                                <p dir="rtl" style="margin: 0;">نوع الطلب</p>
                                            </td>
                                            <td class="value-cell" style="width: 160pt;">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $isSupply ? 'توريد مستهلكات' : 'انظمه ال IT' }} ({{ $supplyTypeLabel }})
                                                </p>
                                            </td>
                                            <td class="label-cell" style="width: 120pt;">
                                                <p dir="rtl" style="margin: 0;">تاريخ أمر العمل</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '' }}
                                                </p>
                                            </td>
                                        </tr>
                                        {{-- Row 2: الموقع | حالة الطلب --}}
                                        <tr>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">الموقع</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->equipment?->site?->name_en ?? ($workorder->user?->site?->name_en ?? '-') }}
                                                </p>
                                            </td>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">حالة الطلب</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->wo_status ?? 'New' }}
                                                </p>
                                            </td>
                                        </tr>
                                        {{-- Row 3: الجهاز | الموديل --}}
                                        @if($supplyType === 'equipment' || $workorder->type === 'Services')
                                        <tr>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">الجهاز</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->equipment ? (($workorder->equipment->equipname?->name_en ?? '') . ' (' . ($workorder->equipment->code ?? '') . ')') : '-' }}
                                                </p>
                                            </td>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">الموديل</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->equipment?->model ?? '-' }}
                                                </p>
                                            </td>
                                        </tr>
                                        {{-- Row 4: الشركة المصنعة | الرقم التسلسلي --}}
                                        <tr>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">الشركة المصنعة</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->equipment?->manufacturer?->name_en ?? '-' }}
                                                </p>
                                            </td>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">الرقم التسلسلي</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->equipment?->serial_number ?? '-' }}
                                                </p>
                                            </td>
                                        </tr>
                                        {{-- Row 5: كود الجهاز | المعتمدين --}}
                                        <tr>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">كود الجهاز</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->equipment?->code ?? '-' }}
                                                </p>
                                            </td>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">المعتمدين</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->engineer?->name_en ?? '-' }}
                                                </p>
                                            </td>
                                        </tr>
                                        @endif
                                        {{-- Row 6: جهة الطلب | موقع المكلف --}}
                                        <tr>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">جهة الطلب</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->user->name ?? '-' }}
                                                </p>
                                            </td>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">موقع المكلف</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->zoneEngineer?->name_en ?? ($workorder->engineer?->name_en ?? '-') }}
                                                </p>
                                            </td>
                                        </tr>
                                        {{-- Row 7: تاريخ الانتهاء | تاريخ البدء --}}
                                        <tr>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">تاريخ الانتهاء</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->closed_at ? $workorder->closed_at->format('d-m-Y') : '' }}
                                                </p>
                                            </td>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">تاريخ البدء</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    {{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '' }}
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 6pt">&nbsp;</p>

                            {{-- ======= وصف المشكلة / Problem Description ======= --}}
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                        border: 0.75pt solid #000;
                                        border-collapse: collapse;
                                        width: 100%;
                                        ">
                                    <tbody>
                                        <tr>
                                            <td style="
                                                width: 100%;
                                                padding: 5pt;
                                                vertical-align: top;
                                                min-height: 80pt;
                                                ">
                                                <p dir="rtl" class="section-title" style="margin-top: 0; margin-bottom: 4pt;">
                                                    وصف المشكلة
                                                </p>
                                                <p dir="rtl" style="margin: 0; font-size: 11pt;">
                                                    <span dir="ltr">{!! $workorder->complain !!}</span>
                                                </p>

                                                {{-- ======= GAS ITEMS TABLE ======= --}}
                                                @if($supplyType === 'gas' && !empty($workorder->gas_items) && is_array($workorder->gas_items))
                                                <p dir="rtl" style="margin-top: 6pt; margin-bottom: 2pt; font-size: 11pt;">
                                                    <strong>الغازات المطلوبة / Gas Items:</strong>
                                                </p>
                                                <table cellspacing="0" cellpadding="0" style="border: 0.5pt solid #000; border-collapse: collapse; width: 80%; margin-top: 4pt;">
                                                    <thead>
                                                        <tr>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">#</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Equipment</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Gas Type</th>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">Qty</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php $gasIdx = 0; @endphp
                                                        @foreach($workorder->gas_items as $group)
                                                            @php
                                                                $eqLabel = $group['equipment_label'] ?? '-';
                                                                $gases = $group['gases'] ?? [];
                                                                if (empty($gases) && !empty($group['gas_type'])) {
                                                                    $gases = [['gas_type' => $group['gas_type'], 'quantity' => $group['quantity'] ?? 0]];
                                                                }
                                                            @endphp
                                                            @foreach($gases as $gas)
                                                                @php $gasIdx++; @endphp
                                                                <tr>
                                                                    <td class="value-cell" style="text-align: center; font-size: 10pt;">{{ $gasIdx }}</td>
                                                                    <td class="value-cell" style="font-size: 10pt;">{{ $eqLabel }}</td>
                                                                    <td class="value-cell" style="font-size: 10pt;">{{ $gas['gas_type'] ?? '-' }}</td>
                                                                    <td class="value-cell" style="text-align: center; font-size: 10pt;">{{ $gas['quantity'] ?? 0 }}</td>
                                                                </tr>
                                                            @endforeach
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                @endif

                                                {{-- ======= INK / PRINTER ITEMS TABLE ======= --}}
                                                @if($supplyType === 'ink')
                                                <p dir="rtl" style="margin-top: 6pt; margin-bottom: 2pt; font-size: 11pt;">
                                                    <strong>الأحبار المطلوبة / Ink Items:</strong>
                                                    &nbsp;&nbsp; <strong>نوع:</strong> {{ $inkTypeLabel }}
                                                    @if($workorder->ink_type === 'office')
                                                        @if($workorder->beneficiary_name)
                                                            &nbsp;|&nbsp; <strong>المستفيد:</strong> {{ $workorder->beneficiary_name }}
                                                        @endif
                                                        @if($workorder->office_number)
                                                            &nbsp;|&nbsp; <strong>رقم المكتب:</strong> {{ $workorder->office_number }}
                                                        @endif
                                                    @endif
                                                </p>
                                                @if(!empty($workorder->ink_printers) && is_array($workorder->ink_printers))
                                                <table cellspacing="0" cellpadding="0" style="border: 0.5pt solid #000; border-collapse: collapse; width: 90%; margin-top: 4pt;">
                                                    <thead>
                                                        <tr>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">#</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Printer</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Ink</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Colors &amp; Qty</th>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">Ink Photo</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($workorder->ink_printers as $idx => $entry)
                                                        <tr>
                                                            <td class="value-cell" style="text-align: center; font-size: 10pt;">{{ $idx + 1 }}</td>
                                                            <td class="value-cell" style="font-size: 10pt;">{{ $entry['printer'] ?? '-' }}</td>
                                                            <td class="value-cell" style="font-size: 10pt;">{{ $entry['ink'] ?? '-' }}</td>
                                                            <td class="value-cell" style="font-size: 10pt;">
                                                                @if(!empty($entry['colors']) && is_array($entry['colors']))
                                                                    @foreach($entry['colors'] as $c)
                                                                        {{ \App\Models\Workorder::inkColorLabel($c['color'] ?? '') }} &times; {{ $c['qty'] ?? 0 }}@if(!$loop->last)<br>@endif
                                                                    @endforeach
                                                                @else
                                                                    {{ $entry['qty'] ?? 0 }}@if(!empty($entry['extra_black'])) + Extra Black &times; {{ $entry['extra_black_qty'] ?? 0 }}@endif
                                                                @endif
                                                            </td>
                                                            <td class="value-cell" style="text-align: center; font-size: 10pt;">
                                                                @if(!empty($entry['photo']))
                                                                    @if(preg_match('/\.(jpg|jpeg|png|gif|webp|bmp)$/i', $entry['photo']))
                                                                        <img src="{{ public_path('storage/' . $entry['photo']) }}" alt="ink" style="max-width: 80pt; max-height: 80pt; border: 0.5pt solid #000;" />
                                                                    @else
                                                                        attached
                                                                    @endif
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                @endif
                                                @endif

                                                {{-- ======= CONSUMABLE ITEMS TABLE ======= --}}
                                                @if($supplyType === 'consumable' && !empty($workorder->consumable_items) && is_array($workorder->consumable_items))
                                                <p dir="rtl" style="margin-top: 6pt; margin-bottom: 2pt; font-size: 11pt;">
                                                    <strong>المستهلكات المطلوبة / Consumable Items:</strong>
                                                </p>
                                                <table cellspacing="0" cellpadding="0" style="border: 0.5pt solid #000; border-collapse: collapse; width: 80%; margin-top: 4pt;">
                                                    <thead>
                                                        <tr>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">#</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Instrument</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Consumable</th>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">Qty</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php $conIdx = 0; @endphp
                                                        @foreach($workorder->consumable_items as $group)
                                                            @php
                                                                $instLabel = $group['instrument'] ?? '-';
                                                                $consumables = $group['consumables'] ?? [];
                                                            @endphp
                                                            @foreach($consumables as $item)
                                                                @php $conIdx++; @endphp
                                                                <tr>
                                                                    <td class="value-cell" style="text-align: center; font-size: 10pt;">{{ $conIdx }}</td>
                                                                    <td class="value-cell" style="font-size: 10pt;">{{ $instLabel }}</td>
                                                                    <td class="value-cell" style="font-size: 10pt;">{{ $item['name'] ?? '-' }}</td>
                                                                    <td class="value-cell" style="text-align: center; font-size: 10pt;">{{ $item['quantity'] ?? 0 }}</td>
                                                                </tr>
                                                            @endforeach
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                @endif

                                                {{-- ======= OTHER ITEMS TABLE ======= --}}
                                                @if($supplyType === 'other' && !empty($workorder->other_items) && is_array($workorder->other_items))
                                                <p dir="rtl" style="margin-top: 6pt; margin-bottom: 2pt; font-size: 11pt;">
                                                    <strong>الأصناف الأخرى / Other Items:</strong>
                                                </p>
                                                <table cellspacing="0" cellpadding="0" style="border: 0.5pt solid #000; border-collapse: collapse; width: 80%; margin-top: 4pt;">
                                                    <thead>
                                                        <tr>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">#</th>
                                                            <th class="label-cell" style="text-align: left; font-size: 10pt;">Item</th>
                                                            <th class="label-cell" style="text-align: center; font-size: 10pt;">Qty</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($workorder->other_items as $idx => $item)
                                                        <tr>
                                                            <td class="value-cell" style="text-align: center; font-size: 10pt;">{{ $idx + 1 }}</td>
                                                            <td class="value-cell" style="font-size: 10pt;">{{ $item['name'] ?? '-' }}</td>
                                                            <td class="value-cell" style="text-align: center; font-size: 10pt;">{{ $item['quantity'] ?? 0 }}</td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                @endif

                                                {{-- ======= IT SYSTEMS / SERVICES DETAILS ======= --}}
                                                @if($isServices)
                                                <p dir="rtl" style="margin-top: 6pt; margin-bottom: 2pt; font-size: 11pt;">
                                                    <strong>تفاصيل الصيانة / Service Details:</strong>
                                                </p>
                                                <table cellspacing="0" cellpadding="0" style="border: 0.5pt solid #000; border-collapse: collapse; width: 80%; margin-top: 4pt;">
                                                    <tbody>
                                                        @if($workorder->device_type)
                                                        <tr>
                                                            <td class="label-cell" style="width: 130pt;">
                                                                <p dir="rtl" style="margin: 0;">نوع الجهاز / Device Type</p>
                                                            </td>
                                                            <td class="value-cell">
                                                                <p dir="rtl" style="margin: 0;"><strong>{{ $workorder->device_type }}</strong></p>
                                                            </td>
                                                        </tr>
                                                        @endif
                                                        @if($workorder->service_item)
                                                        <tr>
                                                            <td class="label-cell" style="width: 130pt;">
                                                                <p dir="rtl" style="margin: 0;">القطعة / Service Item</p>
                                                            </td>
                                                            <td class="value-cell">
                                                                <p dir="rtl" style="margin: 0;"><strong>{{ $workorder->service_item }}</strong></p>
                                                            </td>
                                                        </tr>
                                                        @endif
                                                    </tbody>
                                                </table>
                                                @endif

                                                {{-- ======= EQUIPMENT SUPPLY ======= --}}
                                                @if(($supplyType === 'equipment' || ($workorder->type === 'Services' && $workorder->equipment)) && $workorder->supply)
                                                <p dir="rtl" style="margin-top: 6pt; margin-bottom: 2pt; font-size: 11pt;">
                                                    <strong>الصنف المطلوب:</strong>
                                                    {{ $workorder->supply->name_en ?? '-' }}
                                                    @if($workorder->supply_qty)
                                                        &nbsp;|&nbsp; <strong>الكمية:</strong> {{ $workorder->supply_qty }}
                                                    @endif
                                                </p>
                                                @endif

                                                <p dir="rtl" style="margin: 0;">&nbsp;</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            {{-- ======= طالب التوريد / مدير الشعبة ======= --}}
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                            border: 0.75pt solid #000;
                                            border-collapse: collapse;
                                            width: 100%;
                                            ">
                                    <tbody>
                                        <tr>
                                            <td class="label-cell" style="width: 92pt;">
                                                <p dir="rtl" style="margin: 0;">طالب التوريد:</p>
                                            </td>
                                            <td class="value-cell" style="width: 170pt;">
                                                <p dir="rtl" style="margin: 0;">
                                                    <strong>{{ $workorder->user->name ?? $workorder->req_name_user ?? '-' }}</strong>
                                                </p>
                                            </td>
                                            <td class="label-cell" style="width: 90pt;">
                                                @php
                                                    $userStatus = $workorder->approved_at_manager ? 'موافق عليه' : ($workorder->approval_status === 'Rejected' ? 'مرفوض' : 'قيد الانتظار');
                                                @endphp
                                                <p dir="rtl" style="margin: 0;">حالة الطلب: {{ $userStatus }}</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    <strong>التاريخ:</strong>
                                                    {{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y H:i') : '' }}
                                                </p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="label-cell">
                                                <p dir="rtl" style="margin: 0;">مدير الشعبة:</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    <strong>{{ $workorder->approvedByManager->name ?? $workorder->req_name_manager ?? '-' }}</strong>
                                                </p>
                                            </td>
                                            <td class="label-cell">
                                                @php
                                                    $managerStatus = $workorder->approved_at_manager ? 'موافق عليه' : ($workorder->approval_status === 'Rejected' ? 'مرفوض' : 'قيد الانتظار');
                                                @endphp
                                                <p dir="rtl" style="margin: 0;">حالة الطلب: {{ $managerStatus }}</p>
                                            </td>
                                            <td class="value-cell">
                                                <p dir="rtl" style="margin: 0;">
                                                    <strong>التاريخ:</strong>
                                                    {{ $workorder->approved_at_manager ? $workorder->approved_at_manager->format('d-m-Y H:i') : '' }}
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 4pt">&nbsp;</p>
                        </td>
                    </tr>

                    {{-- ============= الإجراء المتخذ (Action Taken) ============= --}}
                    <tr style="height: 160pt">
                        <td style="
                                width: 542.05pt;
                                border-top-style: solid;
                                border-top-width: 0.75pt;
                                border-bottom-style: solid;
                                border-bottom-width: 0.75pt;
                                padding-right: 5.03pt;
                                padding-left: 5.03pt;
                                vertical-align: middle;
                                text-align: center;
                                position: relative;
                                ">
                            <p dir="rtl" class="section-title" style="margin-top: 4pt; margin-bottom: 4pt;">
                                الإجراء المتخذ
                            </p>

                            {{-- Stamp if approved --}}
                            @if($isApproved && !$isRejected)
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); margin-top: 20pt;">
                                    <img src="{{ asset('images/stamp_engineer.png') }}" style="width: 180px; height: auto;">
                                </div>
                            @endif
                        </td>
                    </tr>

                    {{-- ============= FOOTER: 3 columns (المدير / القسم / المهندس) ============= --}}
                    <tr>
                        <td style="
                                width: 542.05pt;
                                border-top-style: solid;
                                border-top-width: 0.75pt;
                                padding-right: 5.03pt;
                                padding-left: 5.03pt;
                                vertical-align: top;
                                ">
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                        border: 0.75pt solid #000;
                                        border-collapse: collapse;
                                        width: 100%;
                                        ">
                                    <tbody>
                                        {{-- Header row --}}
                                        <tr>
                                            <td class="footer-header" style="width: 33%;">
                                                <p dir="rtl" style="margin: 0;">المدير</p>
                                            </td>
                                            <td class="footer-header" style="width: 33%;">
                                                <p dir="rtl" style="margin: 0;">القسم</p>
                                            </td>
                                            <td class="footer-header" style="width: 34%;">
                                                <p dir="rtl" style="margin: 0;">المهندس</p>
                                            </td>
                                        </tr>
                                        {{-- Data row --}}
                                        <tr style="height: 60pt">
                                            {{-- المدير (Manager) --}}
                                            <td class="footer-cell">
                                                <p dir="rtl" style="margin: 0 0 2pt 0;">
                                                    <strong>الاسم:</strong>
                                                    {{ $workorder->approvedByManager->name ?? '-' }}
                                                </p>
                                                <p dir="rtl" style="margin: 0 0 2pt 0;">
                                                    <strong>التاريخ:</strong>
                                                    {{ $workorder->approved_at_manager ? $workorder->approved_at_manager->format('d-m-Y') : '' }}
                                                </p>
                                                <p dir="rtl" style="margin: 0;">
                                                    @php
                                                        $mgrStatus = $isRejected ? 'مرفوض' : ($workorder->approved_at_manager ? 'مكتمل' : 'قيد الانتظار');
                                                    @endphp
                                                    <strong>حالة الطلب:</strong> {{ $mgrStatus }}
                                                </p>
                                            </td>
                                            {{-- القسم (User) --}}
                                            <td class="footer-cell">
                                                <p dir="rtl" style="margin: 0 0 2pt 0;">
                                                    <strong>الاسم:</strong>
                                                    {{ $workorder->user->name ?? '-' }}
                                                </p>
                                                <p dir="rtl" style="margin: 0 0 2pt 0;">
                                                    <strong>التاريخ:</strong>
                                                    {{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '' }}
                                                </p>
                                                <p dir="rtl" style="margin: 0;">
                                                    @php
                                                        $userFinalStatus = $isClosed ? 'مكتمل' : ($isRejected ? 'مرفوض' : 'قيد الانتظار');
                                                    @endphp
                                                    <strong>حالة الطلب:</strong> {{ $userFinalStatus }}
                                                </p>
                                            </td>
                                            {{-- المهندس (Engineer) --}}
                                            <td class="footer-cell">
                                                <p dir="rtl" style="margin: 0 0 2pt 0;">
                                                    <strong>الاسم:</strong>
                                                    {{ $workorder->engineer?->name_en ?? $workorder->zoneEngineer?->name_en ?? '-' }}
                                                </p>
                                                <p dir="rtl" style="margin: 0 0 2pt 0;">
                                                    <strong>التاريخ:</strong>
                                                    {{ $workorder->assigned_to_engineer_at ? $workorder->assigned_to_engineer_at->format('d-m-Y') : '' }}
                                                </p>
                                                <p dir="rtl" style="margin: 0;">
                                                    @php
                                                        $engStatus = $isClosed ? 'مكتمل' : ($isRejected ? 'مرفوض' : ($workorder->assigned_to_engineer_at ? 'تم التعيين' : 'قيد الانتظار'));
                                                    @endphp
                                                    <strong>حالة الطلب:</strong> {{ $engStatus }}
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>
