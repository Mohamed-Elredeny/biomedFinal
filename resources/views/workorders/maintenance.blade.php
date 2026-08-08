<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Maintenance Request</title>
    <style>
        .tbl_part_no {
            width: 24.4pt;
            border-top-style: solid;
            border-top-width: 0.75pt;
            border-left-style: solid;
            border-left-width: 0.75pt;
            border-bottom-style: solid;
            border-bottom-width: 0.75pt;
            padding-right: 5.03pt;
            padding-left: 5.03pt;
            vertical-align: top;

        }

        .tbl_part_no p,
        .tbl_part_name p,
        .tbl_part_price p,
        .tbl_part_qty p,
        .tbl_part_total p,
        .tbl_head p {
            margin-top: 0pt;
            margin-bottom: 0pt;
            text-align: center;
            font-size: 12pt;
        }

        .tbl_part_name {
            width: 161.05pt;
            border-style: solid;
            border-width: 0.75pt;
            padding-right: 5.03pt;
            padding-left: 5.03pt;
            vertical-align: top;
        }



        .tbl_part_price {
            width: 65.7pt;
            border-style: solid;
            border-width: 0.75pt;
            padding-right: 5.03pt;
            padding-left: 5.03pt;
            vertical-align: top;
        }


        .tbl_part_qty {
            width: 31.45pt;
            border-style: solid;
            border-width: 0.75pt;
            padding-right: 5.03pt;
            padding-left: 5.03pt;
            vertical-align: top;
        }

        .tbl_part_total {
            width: 68.45pt;
            border-style: solid;
            border-width: 0.75pt;
            padding-right: 5.03pt;
            padding-left: 5.03pt;
            vertical-align: top;
        }

        .tbl_part_detail {
            width: 122.6pt;
            border-top-style: solid;
            border-top-width: 0.75pt;
            border-right-style: solid;
            border-right-width: 0.75pt;
            border-bottom-style: solid;
            border-bottom-width: 0.75pt;
            padding-right: 5.03pt;
            padding-left: 5.03pt;
            vertical-align: top;
        }
    </style>

</head>

<body>
    @php

        if ($workorder->req_sign_user) {
            $image_user = $workorder->req_sign_user; // your base64 encoded
            $image_user = str_replace('data:image/png;base64,', '', $image_user);
            $image_user = str_replace(' ', '+', $image_user);
            // $imageName_user = 'user' . $workorder->id . '.' . 'png';
            $imageName_user = 'user' . 'png';

            \File::put(storage_path() . '/tmp/' . $imageName_user, base64_decode($image_user));
        }
        if ($workorder->req_sign_manager) {
            $image_manager = $workorder->req_sign_manager; // your base64 encoded
            $image_manager = str_replace('data:image/png;base64,', '', $image_manager);
            $image_manager = str_replace(' ', '+', $image_manager);
            // $imageName_manager = 'manager' . $workorder->id . '.' . 'png';
            $imageName_manager = 'manager' . 'png';

            \File::put(storage_path() . '/tmp/' . $imageName_manager, base64_decode($image_manager));
        }
    @endphp
    <div dir="rtl">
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
                                <strong><span style="font-size: 12pt">وزارة الداخلية</span></strong>
                            </p>
                            <p dir="rtl">
                                <strong><span style="font-size: 12pt">الامن العام </span></strong>
                            </p>
                            <p dir="rtl">
                                <strong><span style="font-size: 12pt">الإدارة العامة للأدلة الجنائية
                                        &nbsp;</span></strong>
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
                                    vertical-align: top;
                                        text-align: center;
                                    ">
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 10pt">
                                &nbsp;
                            </p>
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 10pt">

                                <img src="{{ storage_path('app/public/') . $project->image }}" style="width:120px;">

                            </p>
                            <p dir="rtl" style="
                                margin-top: 0pt;
                                margin-bottom: 0pt;
                                text-align: center;
                                font-size: 10pt;
                                   ">
                                &nbsp;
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
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <span style="font-weight: bold" dir="ltr">&nbsp;</span>
                            </p>
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <strong><span
                                        style="font-family: 'Royal Arabic'">الرقــم</span></strong><strong>:</strong><strong><span
                                        style="width: 61.17pt; display: inline-block">{{ $workorder->id }}</span></strong>
                            </p>
                            <p dir="rtl" style="
                                    margin-top: 0pt;
                                    margin-bottom: 0pt;
                                    text-align: center;
                                    font-size: 12pt;
                                       ">
                                <strong>&nbsp;</strong>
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
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <span style="font-weight: bold" dir="ltr">&nbsp;</span>
                            </p>
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <strong><span
                                        style="font-family: 'Royal Arabic'">التاريخ</span></strong><strong>:</strong><strong><span
                                        style="width: 52.54pt; display: inline-block">{{ $workorder->wo_date ? $workorder->wo_date->format('Y-m-d') : '' }}</span></strong>
                            </p>
                            <p dir="rtl" style="
                                    margin-top: 0pt;
                                    margin-bottom: 0pt;
                                    text-align: center;
                                    font-size: 12pt;
                                         ">
                                <span style="font-weight: bold" dir="ltr">&nbsp;</span>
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
                            @php
                                // الجهة — formal forensic-entity name. Rules live in
                                // Site::forensicEntityName(): regions → "إدارة ... منطقة",
                                // governorates (Jeddah/Taif) → "شعبة ... محافظة",
                                // central lab → "الإدارة العامة للأدلة الجنائية".
                                $jihaText = $workorder->equipment?->site?->forensicEntityName()
                                    ?? 'الإدارة العامة للأدلة الجنائية';
                            @endphp
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <strong><span
                                        style="font-family: 'Royal Arabic'">الجهـة</span></strong><strong>:</strong><strong><span
                                        style="width: 13.91pt; display: inline-block">&nbsp;</span></strong>
                                <strong>{{ $jihaText }}&nbsp;</strong>
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p dir="rtl" style="
                    margin-top: 0pt;
                    margin-right: 0pt;
                    margin-bottom: 0pt;
                    text-indent: -54pt;
                    text-align: center;
                    font-size: 12pt;
                    ">
            <strong><span style="font-family: MunaBlack">نموذج طلب اصلاح</span></strong><span
                style="font-family: MunaBlack">&nbsp;&nbsp; </span></strong><span
                style="font-family: MunaBlack; font-weight: bold" dir="ltr">&nbsp;&nbsp;&nbsp;</span>
            <strong><span style="font-family: 'Royal Arabic'"> </span></strong><span
                dir="ltr">&nbsp;&nbsp;</span><strong>( 1 / 1011 ) Equipment Maintenance Request Form</strong>
        </p>

        <p dir="rtl" style="
                margin-top: 0pt;
                margin-bottom: 0pt;
                text-align: center;
                font-size: 12pt;
              ">
            <strong><span style="font-family: 'Royal Arabic'">طلب رقم
                </span></strong><strong>(</strong><strong>{{ $workorder->id }}</strong><strong>)</strong>
        </p>
        <div dir="rtl" style="text-align: left">
            <table cellspacing="0" cellpadding="0" style="
                        width: 553.6pt;
                        border: 0.75pt solid #000000;
                        border-collapse: collapse;
                        ">
                <tbody>
                    <tr style="height: 170.3pt">
                        <td style="
                                    width: 542.05pt;
                                    border-bottom-style: solid;
                                    border-bottom-width: 0.75pt;
                                    padding-right: 5.03pt;
                                    padding-left: 5.03pt;
                                    vertical-align: top;
                                    ">

                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                        border: 0.75pt solid rgb(0, 0, 0);
                                        border-collapse: collapse;
                                        width: 100%;
                                        ">
                                    <tbody>
                                        <tr style="height: 19pt">
                                            <td style="
                                                        width: 163.45pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: middle;
                                                        ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">اسم
                                                            الجهاز</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 107.15pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: middle;
                                                    ">
                                                <p dir="rtl" style="
                                                    margin-top: 0pt;
                                                    margin-bottom: 0pt;
                                                    text-align: center;
                                                    font-size: 12pt;
                                                    ">
                                                    <strong><span style="font-family: 'Royal Arabic'">الرقم
                                                            التسلسلي</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 111.25pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: middle;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">كود
                                                            الجهاز</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 116.5pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: middle;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span
                                                            style="font-family: 'Royal Arabic'">الشعبة</span></strong><strong>/&nbsp;</strong><strong><span
                                                            style="font-family: 'Royal Arabic'">القسم</span></strong>
                                                </p>
                                            </td>
                                        </tr>
                                        <tr style="height: 16.75pt">
                                            <td style="
                                                                width: 163.45pt;
                                                                border-top-style: solid;
                                                                border-top-width: 0.75pt;
                                                                border-left-style: solid;
                                                                border-left-width: 0.75pt;
                                                                padding-right: 5.03pt;
                                                                padding-left: 5.03pt;
                                                                vertical-align: top;
                                                            ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong>{{ $workorder->equipment?->equipname?->name_en ?? '-' }}</strong>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 107.15pt;
                                                        border-top-style: solid;
                                                        border-top-width: 0.75pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                        ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span
                                                            style="width: 107.1pt; display: inline-block">{{ $workorder->equipment?->serial_number ?? '-' }}</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 111.25pt;
                                                        border-top-style: solid;
                                                        border-top-width: 0.75pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong>{{ $workorder->equipment?->code ?? '-' }}</strong>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 116.5pt;
                                                    border-top-style: solid;
                                                    border-top-width: 0.75pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    @php
                                                        $clean = function ($val) {
                                                            $v = trim((string) $val);
                                                            if ($v === '') {
                                                                return null;
                                                            }
                                                            return in_array(strtoupper($v), ['NA', 'N/A', 'NULL', 'NONE', '-', '--']) ? null : $v;
                                                        };
                                                        $rawOnly = function ($val) {
                                                            $v = trim((string) $val);
                                                            return $v === '' ? null : $v;
                                                        };
                                                        $equip = $workorder->equipment;
                                                        // Prefer cleaned (non-"NA") values; fall back to raw (even "NA") so the cell isn't empty.
                                                        $sub = $clean($workorder->subdepartment?->name_ar) ?? $clean($workorder->subdepartment?->name_en)
                                                            ?? $clean($equip?->subdepartment?->name_ar) ?? $clean($equip?->subdepartment?->name_en)
                                                            ?? $rawOnly($workorder->subdepartment?->name_ar) ?? $rawOnly($workorder->subdepartment?->name_en)
                                                            ?? $rawOnly($equip?->subdepartment?->name_ar) ?? $rawOnly($equip?->subdepartment?->name_en);
                                                        $dep = $clean($workorder->department?->name_ar) ?? $clean($workorder->department?->name_en)
                                                            ?? $clean($equip?->department?->name_ar) ?? $clean($equip?->department?->name_en)
                                                            ?? $clean($equip?->subdepartment?->department?->name_ar) ?? $clean($equip?->subdepartment?->department?->name_en)
                                                            ?? $rawOnly($workorder->department?->name_ar) ?? $rawOnly($workorder->department?->name_en)
                                                            ?? $rawOnly($equip?->department?->name_ar) ?? $rawOnly($equip?->department?->name_en);
                                                        // Last resort: show the site (branch) so the cell isn't empty
                                                        $siteName = $clean($equip?->site?->name_ar) ?? $clean($equip?->site?->name_en);
                                                        if (!$sub && !$dep && $siteName) {
                                                            $sub = $siteName;
                                                        }
                                                        $depDisplay = trim(($sub ?: '-') . ' / ' . ($dep ?: '-'));
                                                    @endphp
                                                    <strong>{{ $depDisplay }}</strong>
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <strong>&nbsp;</strong>
                            </p>
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                        border: 0.75pt solid rgb(0, 0, 0);
                                        border-collapse: collapse;
                                        width: 100%;
                                        ">
                                    <tbody>
                                        <tr style="height: 70.25pt">
                                            <td style="
                                                        width: 527.7pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            font-size: 12pt;
                                                            ">
                                                    <strong><span style="font-family: 'Royal Arabic'">نوع
                                                            العطل</span></strong><strong>:</strong><span
                                                        style="font-weight: bold"
                                                        dir="ltr">&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                                </p>
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    {{-- <span dir="ltr"> {!! $workorder->complain !!} </span> --}}
                                                    <span dir="ltr"> {!! $workorder->complain !!} </span>
                                                </p>
                                                @if($workorder->supply_type === 'gas' && !empty($workorder->gas_items) && is_array($workorder->gas_items))
                                                <p dir="rtl" style="margin-top: 6pt; margin-bottom: 2pt; font-size: 12pt;">
                                                    <strong><span style="font-family: 'Royal Arabic'">الغازات المطلوبة</span></strong><strong> / Gas Items:</strong>
                                                </p>
                                                <table cellspacing="0" cellpadding="0" style="border: 0.5pt solid #000; border-collapse: collapse; width: 60%; margin-top: 4pt;">
                                                    <thead>
                                                        <tr>
                                                            <th style="border: 0.5pt solid #000; padding: 3pt 6pt; font-size: 10pt; text-align: left;">#</th>
                                                            <th style="border: 0.5pt solid #000; padding: 3pt 6pt; font-size: 10pt; text-align: left;">Gas Type</th>
                                                            <th style="border: 0.5pt solid #000; padding: 3pt 6pt; font-size: 10pt; text-align: center;">Qty</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($workorder->gas_items as $idx => $gasItem)
                                                        <tr>
                                                            <td style="border: 0.5pt solid #000; padding: 3pt 6pt; font-size: 10pt;">{{ $idx + 1 }}</td>
                                                            <td style="border: 0.5pt solid #000; padding: 3pt 6pt; font-size: 10pt;">{{ $gasItem['gas_type'] ?? '-' }}</td>
                                                            <td style="border: 0.5pt solid #000; padding: 3pt 6pt; font-size: 10pt; text-align: center;">{{ $gasItem['quantity'] ?? 0 }}</td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                @endif
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong>&nbsp;</strong>
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            {{-- <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                        border: 0.75pt solid rgb(0, 0, 0);
                                        border-collapse: collapse;
                                        width: 100%;
                                        ">
                                    <tbody>
                                        <tr style="height: 70.25pt">
                                            <td style="
                                                        width: 527.7pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            font-size: 12pt;
                                                            ">
                                                    <strong><span style="font-family: 'Royal Arabic'">
                                                            التشخيص</span></strong><strong>:</strong><span
                                                        style="font-weight: bold"
                                                        dir="ltr">&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                                </p>
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <span dir="ltr"> {!! $workorder->repair !!} </span>
                                                </p>
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong>&nbsp;</strong>
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div> --}}
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <strong>&nbsp;</strong>
                            </p>
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                            border: 0.75pt solid rgb(0, 0, 0);
                                            border-collapse: collapse;
                                            width: 100%;
                                            ">
                                    <tbody>
                                        <tr style="height: 19.75pt">
                                            <td style="
                                                    width: 92.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    border-bottom-style: solid;
                                                    border-bottom-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                      ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">طالب
                                                            الإصلاح</span></strong><strong>:</strong><span
                                                        style="font-weight: bold" dir="ltr">&nbsp;&nbsp;</span>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 169.2pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    border-bottom-style: solid;
                                                    border-bottom-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                      ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <a
                                                        name="RequestBy"><strong>{{ $workorder->user->name ?? $workorder->req_name_user ?? '-' }}</strong></a>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 115.2pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    @php
                                                        $userStatus = $workorder->approved_at_manager ? 'موافق عليه' : ($workorder->approval_status === 'Rejected' ? 'مرفوض' : 'قيد الانتظار');
                                                    @endphp
                                                    <strong><span style="font-family: 'Royal Arabic'">حالة
                                                            الطلب</span></strong><strong>: {{ $userStatus }}</strong>
                                                </p>
                                            </td>
                                            <td style="
                                                            width: 118.15pt;
                                                            border-right-style: solid;
                                                            border-right-width: 0.75pt;
                                                            border-bottom-style: solid;
                                                            border-bottom-width: 0.75pt;
                                                            padding-right: 5.03pt;
                                                            padding-left: 5.03pt;
                                                            vertical-align: top;
                                                        ">
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            font-size: 12pt;
                                                            ">
                                                    <strong><span
                                                            style="font-family: 'Royal Arabic'">التاريخ</span></strong><strong>:</strong><span
                                                        style="font-weight: bold"
                                                        dir="ltr">{{ $workorder->wo_date ? $workorder->wo_date->format('d-m-Y H:i') : '' }}</span>
                                                </p>
                                            </td>
                                        </tr>
                                        <tr style="height: 20.55pt">
                                            <td style="
                                                        width: 92.8pt;
                                                        border-top-style: solid;
                                                        border-top-width: 0.75pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">مدير
                                                            الشعبة </span></strong><span
                                                        style="font-family: 'Royal Arabic'; font-weight: bold"
                                                        dir="ltr">&nbsp;&nbsp;</span>:<span style="font-weight: bold"
                                                        dir="ltr">&nbsp;&nbsp;&nbsp;</span>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 169.15pt;
                                                    border-top-style: solid;
                                                    border-top-width: 0.75pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong>{{ $workorder->approvedByManager->name ?? $workorder->req_name_manager ?? '-' }}</strong>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 115.2pt;
                                                    border-top-style: solid;
                                                    border-top-width: 0.75pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                       ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    @php
                                                        $managerStatus = $workorder->approved_at_manager ? 'موافق عليه' : ($workorder->approval_status === 'Rejected' ? 'مرفوض' : 'قيد الانتظار');
                                                    @endphp
                                                    <strong><span style="font-family: 'Royal Arabic'">حالة
                                                            الطلب</span></strong><strong>: {{ $managerStatus }}</strong>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 118.15pt;
                                                        border-top-style: solid;
                                                        border-top-width: 0.75pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                            vertical-align: top;
                                                        ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span
                                                            style="font-family: 'Royal Arabic'">التاريخ</span></strong><strong>:</strong><span
                                                        style="font-weight: bold"
                                                        dir="ltr">{{ $workorder->approved_at_manager ? $workorder->approved_at_manager->format('d-m-Y H:i') : '' }}</span>
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <br />
                            </p>
                        </td>
                    </tr>
                    <tr style="height: 82.2pt">
                        <td style="
                                width: 542.05pt;
                                border-top-style: solid;
                                border-top-width: 0.75pt;
                                border-bottom-style: solid;
                                border-bottom-width: 0.75pt;
                                padding-right: 5.03pt;
                                padding-left: 5.03pt;
                                vertical-align: middle;
                                ">
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="border-collapse: collapse; width: 100%">
                                    <tbody>
                                        <tr>
                                            <td style="
                                                    width: 164.75pt;
                                                    border-style: solid;
                                                    border-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">تشخيص شركة
                                                            الصيانة
                                                        </span></strong><strong>:</strong>
                                                </p>
                                            </td>
                                            {{-- تشخيص شركة الصيانة: داخل/خارج المختبر - ديناميك بناءً على Zone Engineer
                                            --}}
                                            @php
                                                // zone_engineer_resolved_at = تم الحل داخل المختبر
                                                // escalated_to_central_at = تم تحويله خارج (مختبر مركزي)
                                                $inLab = (bool) $workorder->zone_engineer_resolved_at;
                                                $outLab = (bool) $workorder->escalated_to_central_at;
                                                $zoneEngName = $workorder->engineer?->name_en ?? '-';
                                            @endphp
                                            <td colspan="2" style="
                                                    width: 172.45pt;
                                                    border-style: solid;
                                                    border-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                     ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">الصيانة داخل
                                                            المختبر</span></strong>
                                                    &nbsp;<strong>{{ $inLab ? '✓' : '' }}</strong>
                                                    @if($inLab)<br><small>{{ $workorder->zone_engineer_resolved_at->format('d-m-Y') }}</small>@endif
                                                </p>
                                            </td>
                                            <td colspan="2" style="
                                                        width: 168.65pt;
                                                        border-style: solid;
                                                        border-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">الصيانة خارج
                                                            المختبر</span></strong>
                                                    &nbsp;<strong>{{ $outLab ? '✓' : '' }}</strong>
                                                    @if($outLab)<br><small>{{ $workorder->escalated_to_central_at->format('d-m-Y') }}</small>@endif
                                                </p>
                                            </td>
                                        </tr>
                                        <tr>
                                            {{-- قطعة منفصلة: ديناميك بناءً على needparts --}}
                                            @php
                                                $hasNeedparts = $needparts->count() > 0;
                                            @endphp
                                            <td style="
                                                    width: 164.75pt;
                                                    border-style: solid;
                                                    border-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                      ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: 'Royal Arabic'">قطعة
                                                            منفصلة</span></strong>&nbsp;:
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 110.1pt;
                                                        border-style: solid;
                                                        border-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong>نعم {{ $hasNeedparts ? '✓' : '' }}</strong>
                                                </p>
                                            </td>
                                            <td colspan="2" style="
                                                    width: 110.1pt;
                                                    border-style: solid;
                                                    border-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                ">
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            font-size: 12pt;
                                                            ">
                                                    <strong><span
                                                            style="font-family: 'Royal Arabic'">لا</span></strong>&nbsp;<strong>{{ !$hasNeedparts ? '✓' : '' }}</strong>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 110.1pt;
                                                    border-style: solid;
                                                    border-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span
                                                            style="font-family: 'Royal Arabic'">استهلاك</span></strong>
                                                </p>
                                            </td>
                                        </tr>
                                        <tr style="height: 59pt">
                                            <td colspan="5" style="
                                                        width: 527.45pt;
                                                        border-style: solid;
                                                        border-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-left: 6.3pt;
                                                        margin-bottom: 0pt;
                                                        text-align: left;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span
                                                            style="font-family: 'Royal Arabic'">&nbsp;&nbsp;</span></strong><a
                                                        name="JobDiagnosis"></a>
                                                </p>
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        font-size: 12pt;
                                                        ">
                                                    <span style="font-family: 'Royal Arabic'; font-weight: bold"
                                                        dir="ltr">&nbsp;</span>
                                                </p>
                                            </td>
                                        </tr>
                                        <tr style="height: 0pt">
                                            <td style="width: 175.55pt"><br /></td>
                                            <td style="width: 120.9pt"><br /></td>
                                            <td style="width: 62.35pt"><br /></td>
                                            <td style="width: 58.55pt"><br /></td>
                                            <td style="width: 120.9pt"><br /></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p dir="ltr" style="
                                        margin-top: 0pt;
                                        margin-left: 288pt;
                                        margin-bottom: 0pt;
                                        text-align: right;
                                        font-size: 12pt;
                                    ">
                                <strong><span style="font-family: 'Royal Arabic'">&nbsp;</span></strong>
                            </p>
                        </td>
                    </tr>
                    <tr style="height: 32.05pt">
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
                                    ">
                            <p dir="rtl" style="
                                    margin-top: 0pt;
                                    margin-bottom: 0pt;
                                    text-align: center;
                                    font-size: 12pt;
                                ">
                                <strong><span style="font-family: MunaBlack">قطع الغيار</span></strong>
                            </p>
                            <div dir="rtl" style="text-align: left">
                                <table cellspacing="0" cellpadding="0" style="
                                        width: 539.2pt;
                                        border: 0.75pt solid #000000;
                                        border-collapse: collapse;
                                        ">
                                    <tbody>
                                        <tr style="height: 13.7pt">
                                            <td style="
                                                    width: 24.4pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    border-bottom-style: solid;
                                                    border-bottom-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                       ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: MunaBlack">الرقم</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 161.05pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    border-bottom-style: solid;
                                                    border-bottom-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                    margin-top: 0pt;
                                                    margin-bottom: 0pt;
                                                    text-align: center;
                                                    font-size: 12pt;
                                                    ">
                                                    <strong><span style="font-family: MunaBlack">المصدر</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 65.7pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    border-bottom-style: solid;
                                                    border-bottom-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                     ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: MunaBlack">السعر
                                                            الإفرادي</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 31.45pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    border-bottom-style: solid;
                                                    border-bottom-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                   ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: MunaBlack">الكمية</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                    width: 68.45pt;
                                                    border-right-style: solid;
                                                    border-right-width: 0.75pt;
                                                    border-left-style: solid;
                                                    border-left-width: 0.75pt;
                                                    border-bottom-style: solid;
                                                    border-bottom-width: 0.75pt;
                                                    padding-right: 5.03pt;
                                                    padding-left: 5.03pt;
                                                    vertical-align: top;
                                                      ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span
                                                            style="font-family: MunaBlack">الأجمالي</span></strong>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 122.6pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    <strong><span style="font-family: MunaBlack">التفصيل</span></strong>
                                                </p>
                                            </td>
                                        </tr>

                                        @if ($count >= 1)
                                            @if ($count >= 5)
                                                @foreach ($needparts as $index => $needpart)
                                                    <tr style="height: 13.7pt">
                                                        <td class="tbl_part_no">
                                                            <p dir="rtl">
                                                                <span dir="ltr">{{ $loop->iteration }}</span>
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_name">
                                                            <p dir="rtl">
                                                                <a name="SDName1"></a>{{ $needpart->name_en }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_price">
                                                            <p dir="rtl">
                                                                <a name="SDUnitPrice1"></a>{{ $needpart->part_price }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_qty">
                                                            <p dir="rtl">
                                                                <a name="SDQty1"></a>{{ $needpart->need_qty }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_total">
                                                            <p dir="rtl">
                                                                <a name="SDTotal1"></a>{{ $needpart->total_part_price }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_detail">
                                                            <p dir="rtl">
                                                                <a name="SDDetail1"></a>{{ $needpart->note }}
                                                            </p>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @else
                                                @foreach ($needparts as $index => $needpart)
                                                    <tr style="height: 13.7pt">
                                                        <td class="tbl_part_no">
                                                            <p dir="rtl">
                                                                <span dir="ltr">{{ $loop->iteration }}</span>
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_name">
                                                            <p dir="rtl">
                                                                <a name="SDName1"></a>{{ $needpart->name_en }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_price">
                                                            <p dir="rtl">
                                                                <a name="SDUnitPrice1"></a>{{ $needpart->part_price }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_qty">
                                                            <p dir="rtl">
                                                                <a name="SDQty1"></a>{{ $needpart->need_qty }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_total">
                                                            <p dir="rtl">
                                                                <a name="SDTotal1"></a>{{ $needpart->total_part_price }}
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_detail">
                                                            <p dir="rtl">
                                                                <a name="SDDetail1"></a>{{ $needpart->note }}
                                                            </p>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                @for ($i = 1; $i < 3; $i++)
                                                    <tr style="height: 13.7pt">
                                                        <td class="tbl_part_no">
                                                            <p dir="rtl">
                                                                <span dir="ltr"></span>
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_name">
                                                            <p dir="rtl">
                                                                <a name="SDName1"></a>
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_price">
                                                            <p dir="rtl">
                                                                <a name="SDUnitPrice1"></a>
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_qty">
                                                            <p dir="rtl">
                                                                <a name="SDQty1"></a>
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_total">
                                                            <p dir="rtl">
                                                                <a name="SDTotal1"></a>
                                                            </p>
                                                        </td>
                                                        <td class="tbl_part_detail">
                                                            <p dir="rtl">
                                                                <a name="SDDetail1"></a>
                                                            </p>
                                                        </td>
                                                    </tr>
                                                @endfor

                                            @endif
                                        @else
                                            @for ($i = 1; $i < 6; $i++)
                                                <tr style="height: 13.7pt">
                                                    <td class="tbl_part_no">
                                                        <p dir="rtl">
                                                            <span dir="ltr"></span>{{ $i }}
                                                        </p>
                                                    </td>
                                                    <td class="tbl_part_name">
                                                        <p dir="rtl">
                                                            <a name="SDName1"></a>
                                                        </p>
                                                    </td>
                                                    <td class="tbl_part_price">
                                                        <p dir="rtl">
                                                            <a name="SDUnitPrice1"></a>
                                                        </p>
                                                    </td>
                                                    <td class="tbl_part_qty">
                                                        <p dir="rtl">
                                                            <a name="SDQty1"></a>
                                                        </p>
                                                    </td>
                                                    <td class="tbl_part_total">
                                                        <p dir="rtl">
                                                            <a name="SDTotal1"></a>
                                                        </p>
                                                    </td>
                                                    <td class="tbl_part_detail">
                                                        <p dir="rtl">
                                                            <a name="SDDetail1"></a>
                                                        </p>
                                                    </td>
                                                </tr>
                                            @endfor




                                        @endif





                                        <tr style="height: 13.7pt">
                                            <td colspan="4" style="
                                                        width: 315pt;
                                                        border-top-style: solid;
                                                        border-top-width: 0.75pt;
                                                        border-left-style: solid;
                                                        border-left-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            text-align: center;
                                                            font-size: 12pt;
                                                            ">
                                                    <span dir="ltr">Grand Total</span>
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 68.45pt;
                                                        border-style: solid;
                                                        border-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            text-align: center;
                                                            font-size: 12pt;
                                                            ">
                                                    <a name="SDGrandTotal"></a>{{ $total }}
                                                </p>
                                            </td>
                                            <td style="
                                                        width: 122.6pt;
                                                        border-top-style: solid;
                                                        border-top-width: 0.75pt;
                                                        border-right-style: solid;
                                                        border-right-width: 0.75pt;
                                                        border-bottom-style: solid;
                                                        border-bottom-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                    ">
                                                <p dir="rtl" style="
                                                        margin-top: 0pt;
                                                        margin-bottom: 0pt;
                                                        text-align: center;
                                                        font-size: 12pt;
                                                        ">
                                                    &nbsp;
                                                </p>
                                            </td>
                                        </tr>
                                        <tr style="height: 57.2pt">
                                            <td colspan="6" style="
                                                        width: 527.65pt;
                                                        border-top-style: solid;
                                                        border-top-width: 0.75pt;
                                                        padding-right: 5.03pt;
                                                        padding-left: 5.03pt;
                                                        vertical-align: top;
                                                        font-family: MunaBlack;
                                                        ">
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            font-size: 14pt;
                                                            ">
                                                    <strong>
                                                        مدير شعبة الإسناد الفني
                                                        <span>
                                                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                        </span></strong>
                                                    <strong>يعتمد الإصلاح ,,, مدير إدارة المختبرات الجنائية

                                                        </span></strong><strong>

                                                        </span></strong>
                                                    <span style="font-family: MunaBlack; font-weight: bold"
                                                        dir="ltr">&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                                </p>
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            font-size: 15pt;
                                                            ">
                                                    {{-- <strong>رائد /</strong> --}}
                                                    <strong> {{ $project->support_rank }}</strong>

                                                    <strong><span style="font-family: MunaBlack">
                                                        </span></strong><strong><span style="font-family: MunaBlack">
                                                        </span></strong><strong></strong><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</strong><strong><span
                                                            style="font-family: MunaBlack">{{ $project->wo_director_rank ?: $project->director_rank }}
                                                        </span></strong><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</strong>
                                                </p>
                                                <p dir="rtl" style="
                                                            margin-top: 0pt;
                                                            margin-bottom: 0pt;
                                                            font-size: 15pt;
                                                            ">
                                                    <strong><span style="font-weight: bold" dir="ltr"></span>
                                                        {{ $project->support_name }}</strong>
                                                    <strong><span style="font-family: MunaBlack">

                                                        </span></strong><strong><span
                                                            style="font-family: MunaBlack">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                        </span></strong><strong><span
                                                            style="font-family: MunaBlack">{{ $project->wo_director_name ?: $project->director_name }}
                                                        </span></strong><strong><span
                                                            style="font-family: MunaBlack">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                                        </span></strong>
                                                </p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 14pt">
                                <strong><span style="font-family: 'Royal Arabic'">&nbsp;</span></strong><strong><span
                                        style="font-family: MunaBlack; font-size: 3pt">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                    </span></strong>
                            </p>
                        </td>
                    </tr>
                    <tr style="height: 90.05pt">
                        <td style="
              width: 542.05pt;
              border-top-style: solid;
              border-top-width: 0.75pt;
              padding-right: 5.03pt;
              padding-left: 5.03pt;
              vertical-align: top;
            ">
                            @php
                                $isClosed = $workorder->wo_status === 'Closed';
                                $isRejected = $workorder->approval_status === 'Rejected';
                                $showBottom = $isClosed || $isRejected;
                            @endphp

                            @if($showBottom)
                                <p dir="rtl" style="
                                        margin-top: 0pt;
                                        margin-right: 18pt;
                                        margin-bottom: 0pt;
                                        font-size: 12pt;
                                      ">
                                    <strong><span style="font-family: MunaBlack">تم الإصلاح والاستلام</span></strong>
                                </p>
                                <p dir="rtl" style="
                                        margin-top: 0pt;
                                        margin-right: 18pt;
                                        margin-bottom: 0pt;
                                        font-size: 12pt;
                                      ">
                                    <strong><span style="font-family: MunaBlack">لم يتم الإصلاح للأسباب
                                            التالية</span></strong><strong>:</strong><strong><span
                                            style="font-size: 3pt">.</span></strong><strong>&nbsp;
                                        @if($isRejected)
                                            {{ $workorder->hold_reason ?? $workorder->rejection_reason_type ?? '...' }}
                                        @else
                                            ....................................................................................
                                        @endif
                                    </strong>
                                </p>
                                <div dir="rtl" style="text-align: left">
                                    <table cellspacing="0" cellpadding="0" style="
                                          border: 0.75pt solid rgb(0, 0, 0);
                                          border-collapse: collapse;
                                          width: 100%;
                                        ">
                                        <tbody>
                                            <tr style="height: 23.9pt">
                                                <td style="
                                                width: 168.6pt;
                                                border-left-style: solid;
                                                border-left-width: 0.75pt;
                                                border-bottom-style: solid;
                                                border-bottom-width: 0.75pt;
                                                padding-right: 5.03pt;
                                                padding-left: 5.03pt;
                                                vertical-align: top;
                                              ">
                                                    <p dir="rtl" style="
                                                  margin-top: 0pt;
                                                  margin-bottom: 0pt;
                                                  font-size: 14pt;
                                                ">
                                                        <strong><span style="font-family: 'Royal Arabic'">اسم طالب
                                                                الإصلاح</span></strong><strong>:
                                                            {{ $workorder->user->name ?? '-' }}</strong>
                                                    </p>
                                                </td>
                                                <td style="
                                                width: 168.6pt;
                                                border-right-style: solid;
                                                border-right-width: 0.75pt;
                                                border-left-style: solid;
                                                border-left-width: 0.75pt;
                                                border-bottom-style: solid;
                                                border-bottom-width: 0.75pt;
                                                padding-right: 5.03pt;
                                                padding-left: 5.03pt;
                                                vertical-align: top;
                                              ">
                                                    <p dir="rtl" style="
                                                  margin-top: 0pt;
                                                  margin-bottom: 0pt;
                                                  font-size: 14pt;
                                                ">
                                                        @php
                                                            $closureUserStatus = $isRejected ? 'مرفوض' : ($isClosed ? 'تم الإغلاق' : 'قيد الانتظار');
                                                        @endphp
                                                        <strong><span style="font-family: 'Royal Arabic'">حالة
                                                                الطلب</span></strong><strong>:
                                                            {{ $closureUserStatus }}</strong>
                                                    </p>
                                                </td>
                                                <td style="
                                                width: 168.65pt;
                                                border-right-style: solid;
                                                border-right-width: 0.75pt;
                                                border-bottom-style: solid;
                                                border-bottom-width: 0.75pt;
                                                padding-right: 5.03pt;
                                                padding-left: 5.03pt;
                                                vertical-align: top;
                                              ">
                                                    <p dir="rtl" style="
                                                  margin-top: 0pt;
                                                  margin-bottom: 0pt;
                                                  font-size: 14pt;
                                                ">
                                                        <strong><span
                                                                style="font-family: 'Royal Arabic'">التاريخ</span></strong><strong>:
                                                            {{ $workorder->closed_at ? $workorder->closed_at->format('d-m-Y') : ($workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '') }}</strong>
                                                    </p>
                                                </td>
                                            </tr>
                                            <tr style="height: 18.05pt">
                                                <td style="
                                                width: 168.6pt;
                                                border-top-style: solid;
                                                border-top-width: 0.75pt;
                                                border-left-style: solid;
                                                border-left-width: 0.75pt;
                                                padding-right: 5.03pt;
                                                padding-left: 5.03pt;
                                                vertical-align: top;
                                              ">
                                                    <p dir="rtl" style="
                                                  margin-top: 0pt;
                                                  margin-bottom: 0pt;
                                                  font-size: 14pt;
                                                ">
                                                        <strong><span style="font-family: 'Royal Arabic'">مدير
                                                                الشعبة</span></strong><strong>:
                                                            {{ $workorder->approvedByManager->name ?? '-' }}</strong>
                                                    </p>
                                                </td>
                                                <td style="
                                                width: 168.6pt;
                                                border-top-style: solid;
                                                border-top-width: 0.75pt;
                                                border-right-style: solid;
                                                border-right-width: 0.75pt;
                                                border-left-style: solid;
                                                border-left-width: 0.75pt;
                                                padding-right: 5.03pt;
                                                padding-left: 5.03pt;
                                                vertical-align: top;
                                              ">
                                                    <p dir="rtl" style="
                                                  margin-top: 0pt;
                                                  margin-bottom: 0pt;
                                                  font-size: 14pt;
                                                ">
                                                        @php
                                                            $closureManagerStatus = $isRejected ? 'مرفوض' : ($workorder->approved_at_manager ? 'موافق عليه' : 'قيد الانتظار');
                                                        @endphp
                                                        <strong><span style="font-family: 'Royal Arabic'">حالة
                                                                الطلب</span></strong><strong>:
                                                            {{ $closureManagerStatus }}</strong>
                                                    </p>
                                                </td>
                                                <td style="
                                                width: 168.65pt;
                                                border-top-style: solid;
                                                border-top-width: 0.75pt;
                                                border-right-style: solid;
                                                border-right-width: 0.75pt;
                                                padding-right: 5.03pt;
                                                padding-left: 5.03pt;
                                                vertical-align: top;
                                              ">
                                                    <p dir="rtl" style="
                                                  margin-top: 0pt;
                                                  margin-bottom: 0pt;
                                                  font-size: 14pt;
                                                ">
                                                        <strong><span
                                                                style="font-family: 'Royal Arabic'">التاريخ</span></strong><strong>:
                                                            {{ $workorder->approved_at_manager ? $workorder->approved_at_manager->format('d-m-Y') : '' }}</strong>
                                                    </p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                {{-- الطلب لسه مش متغلق أو مترفض --}}
                                <p dir="rtl"
                                    style="margin-top: 10pt; margin-right: 18pt; margin-bottom: 0pt; font-size: 12pt; color: #888;">
                                    <strong><span style="font-family: MunaBlack">لم يتم إغلاق الطلب بعد</span></strong>
                                </p>
                            @endif
                            <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt; font-size: 12pt">
                                <br />
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p dir="rtl" style="margin-top: 0pt; margin-bottom: 0pt">
            <span dir="ltr">&nbsp;</span>
        </p>
    </div>
</body>

</html>