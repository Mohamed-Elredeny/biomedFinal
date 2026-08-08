<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>نموذج إنجاز العمل</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11pt; color: #000; }

        .hdr { width: 100%; border-collapse: collapse; margin-bottom: 2pt; }
        .hdr td { vertical-align: top; padding: 2pt 4pt; }
        .ministry { text-align: center; font-weight: bold; font-size: 10pt; line-height: 1.8; }
        .meta { font-size: 9.5pt; font-weight: bold; line-height: 2; }
        .meta .lbl { display: inline-block; min-width: 52pt; }
        .bism { text-align: center; font-weight: bold; font-size: 11pt; margin: 4pt 0 8pt; }

        .title { text-align: center; font-weight: bold; font-size: 13pt; margin: 2pt 0; }
        .subtitle { text-align: center; font-weight: bold; font-size: 11pt; margin: 2pt 0; }
        .period { text-align: center; font-size: 10.5pt; margin: 2pt 0 10pt; line-height: 1.7; }

        table.data { width: 100%; border-collapse: collapse; margin: 0 auto 14pt; }
        table.data th, table.data td { border: 0.8pt solid #000; padding: 5pt 6pt; text-align: center; font-size: 10.5pt; }
        table.data th { background: #e7edf7; font-weight: bold; }
        table.data td.region { text-align: right; font-weight: 600; }
        table.data tfoot td { font-weight: bold; background: #f3f4f6; }

        .sigs { width: 100%; border-collapse: collapse; margin-top: 26pt; }
        .sigs td { width: 50%; vertical-align: top; text-align: center; font-weight: bold; font-size: 11pt; line-height: 2.1; }
    </style>
</head>

<body>
@php
    $logoPath = isset($project) && $project && $project->image && file_exists(storage_path('app/public/' . $project->image))
        ? storage_path('app/public/' . $project->image) : null;
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') . '%';
@endphp

{{-- ── Letterhead ── --}}
<table class="hdr">
    <tr>
        <td style="width:34%;" class="meta">
            <div><span class="lbl">الرقم</span>: {{ $meta['doc_no'] }}</div>
            <div><span class="lbl">التاريخ</span>: {{ $meta['doc_date'] }}</div>
            <div><span class="lbl">المشفوعات</span>: {{ $meta['attachments'] }}</div>
        </td>
        <td style="width:32%;" class="ministry">
            @if ($logoPath)<div><img src="{{ $logoPath }}" style="width:60px; height:auto;"></div>@endif
        </td>
        <td style="width:34%;" class="ministry">
            <div>المملكة العربية السعودية</div>
            <div>وزارة الداخلية</div>
            <div>الأمن العام</div>
            <div>الإدارة العامة للأدلة الجنائية</div>
            <div>إدارة المختبرات الجنائية</div>
        </td>
    </tr>
</table>

<div class="bism">بسم الله الرحمن الرحيم</div>

<div class="title">نموذج إنجاز العمل للمستخلص رقم ( {{ $meta['claim_no'] ?: '—' }} )</div>
<div class="subtitle">العقد رقم {{ $meta['contract_no'] }}</div>
<div class="period">
    للفترة من {{ $meta['from_g'] }} إلى {{ $meta['to_g'] }}
    @if ($meta['from_h'] || $meta['to_h'])
        <br>الموافق للفترة من {{ $meta['from_h'] }} إلى {{ $meta['to_h'] }}
    @endif
</div>

{{-- ── Regions table ── --}}
<table class="data">
    <thead>
        <tr>
            <th style="width:40%;">أسماء المناطق</th>
            <th style="width:22%;">النسبة المئوية المقررة للمناطق</th>
            <th style="width:18%;">معدل الإنجاز</th>
            <th style="width:20%;">نسبة الإنجاز</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td class="region">{{ $row['label'] }}</td>
                <td>{{ $pct($row['approved']) }}</td>
                <td>{{ $pct($row['rate']) }}</td>
                <td>{{ $pct($row['achieved']) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td class="region" style="text-align:center;">المجموع</td>
            <td>{{ $pct($totalApproved) }}</td>
            <td>—</td>
            <td>{{ $pct($totalAchieved) }}</td>
        </tr>
    </tfoot>
</table>

{{-- ── Signatures ── --}}
<table class="sigs">
    <tr>
        <td>
            <div>مدير شعبة الإسناد الفني</div>
            <div>الاسم / {{ $meta['div_name'] }}</div>
            <div>التوقيع :</div>
        </td>
        <td>
            <div>مدير المشروع</div>
            <div>الاسم / {{ $meta['pm_name'] }}</div>
            <div>التوقيع :</div>
        </td>
    </tr>
</table>

</body>
</html>
