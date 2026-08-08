<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Attendance Report</title>
    <style>
        @page {
            margin: 60px 30px 50px 30px;
        }
        body {
            font-family: 'Arial', sans-serif;
            color: #1f2937;
            font-size: 11px;
            margin: 0;
        }

        /* ────── Header ────── */
        .hdr {
            padding: 0 0 10px 0;
            border-bottom: 3px solid #1e40af;
            margin-bottom: 14px;
        }
        .hdr-table { width: 100%; }
        .hdr-table td { padding: 0; vertical-align: middle; }
        .hdr-left { font-size: 9px; color: #475569; line-height: 1.4; }
        .hdr-center { text-align: center; }
        .hdr-center img { max-width: 110px; max-height: 70px; }
        .hdr-right { font-size: 9px; color: #475569; text-align: right; line-height: 1.4; }

        /* ────── Title bar ────── */
        .title-bar {
            background: #1e40af;
            color: #fff;
            padding: 10px 16px;
            border-radius: 6px;
            margin-bottom: 12px;
        }
        .title-bar h1 {
            font-size: 18px;
            margin: 0;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .title-bar .period {
            font-size: 11px;
            opacity: 0.9;
            margin-top: 3px;
        }
        .title-bar .generated {
            font-size: 9px;
            opacity: 0.75;
            margin-top: 2px;
        }

        /* ────── Stats Cards ────── */
        .stats { width: 100%; margin-bottom: 16px; border-collapse: separate; border-spacing: 6px 0; }
        .stats td {
            padding: 10px 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            text-align: center;
            vertical-align: top;
        }
        .stats .label {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.4px;
            margin-bottom: 4px;
        }
        .stats .value {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1;
        }
        .stats .accent-blue .value { color: #1e40af; }
        .stats .accent-green .value { color: #047857; }
        .stats .accent-amber .value { color: #b45309; }
        .stats .accent-red .value { color: #b91c1c; }
        .stats .accent-purple .value { color: #7e22ce; }

        /* ────── Main Table ────── */
        table.main {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.main th {
            background: #1e3a8a;
            color: #fff;
            padding: 8px 6px;
            font-size: 10px;
            text-align: center;
            font-weight: 700;
            border: 1px solid #1e3a8a;
        }
        table.main td {
            border: 1px solid #e5e7eb;
            padding: 6px 5px;
            text-align: center;
            font-size: 10px;
        }
        table.main tbody tr:nth-child(even) { background: #f9fafb; }

        /* ────── Badges ────── */
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }
        .b-present { background: #d1fae5; color: #065f46; }
        .b-late    { background: #fef3c7; color: #92400e; }
        .b-absent  { background: #fee2e2; color: #991b1b; }
        .b-leave   { background: #dbeafe; color: #1e40af; }
        .b-half    { background: #ede9fe; color: #6b21a8; }

        .empty-row td {
            padding: 40px;
            text-align: center;
            color: #94a3b8;
            font-style: italic;
        }

        /* ────── Section Title ────── */
        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: #1e40af;
            margin: 6px 0 8px 0;
            padding-bottom: 4px;
            border-bottom: 2px solid #cbd5e1;
        }

        /* ────── Page Footer ────── */
        .footer {
            position: fixed;
            bottom: -40px;
            left: 0;
            right: 0;
            padding: 8px 0;
            border-top: 1px solid #cbd5e1;
            font-size: 9px;
            color: #64748b;
        }
        .footer-table { width: 100%; }
        .footer-table td { padding: 0; }
    </style>
</head>
<body>

    {{-- Header --}}
    <div class="hdr">
        <table class="hdr-table">
            <tr>
                <td class="hdr-left" style="width: 35%;">
                    {{ $project?->country_en }}<br>
                    {{ $project?->ministry_en }}<br>
                    {{ $project?->project_en }}<br>
                    {{ $project?->department_en }}
                </td>
                <td class="hdr-center" style="width: 30%;">
                    @if($project?->image)
                        <img src="{{ storage_path('app/public/') . $project->image }}">
                    @endif
                </td>
                <td class="hdr-right" style="width: 35%;">
                    {{ $project?->country_ar }}<br>
                    {{ $project?->ministry_ar }}<br>
                    {{ $project?->project_ar }}<br>
                    {{ $project?->department_ar }}
                </td>
            </tr>
        </table>
    </div>

    {{-- Title --}}
    <div class="title-bar">
        <h1>Attendance Report &mdash; تقرير الحضور والانصراف</h1>
        <div class="period">📅 {{ $labelPretty }} &nbsp;·&nbsp; {{ $stats['days_covered'] }} day(s) covered</div>
        @isset($scopeLabel)
            <div class="period">👤 Scope: {{ $scopeLabel }}</div>
        @endisset
        <div class="generated">Generated: {{ now()->format('Y-m-d H:i') }} by {{ auth()->user()?->name }}</div>
    </div>

    {{-- Stats Cards --}}
    <table class="stats">
        <tr>
            <td class="accent-blue">
                <div class="label">Total Records</div>
                <div class="value">{{ $stats['total'] }}</div>
            </td>
            <td class="accent-purple">
                <div class="label">Unique People</div>
                <div class="value">{{ $stats['unique_people'] }}</div>
            </td>
            <td class="accent-green">
                <div class="label">Present</div>
                <div class="value">{{ $stats['present'] }}</div>
            </td>
            <td class="accent-amber">
                <div class="label">Late</div>
                <div class="value">{{ $stats['late'] }}</div>
            </td>
            <td class="accent-red">
                <div class="label">Absent</div>
                <div class="value">{{ $stats['absent'] }}</div>
            </td>
            <td>
                <div class="label">Leave</div>
                <div class="value">{{ $stats['leave'] }}</div>
            </td>
            <td>
                <div class="label">Half Day</div>
                <div class="value">{{ $stats['half'] }}</div>
            </td>
        </tr>
    </table>

    {{-- Details --}}
    <div class="section-title">📋 Detailed Records &mdash; تفاصيل السجلات</div>

    <table class="main">
        <thead>
            <tr>
                <th style="width: 3%;">#</th>
                <th style="width: 9%;">Date</th>
                <th style="width: 6%;">Day</th>
                <th style="width: 19%;">Name / الاسم</th>
                <th style="width: 10%;">Role</th>
                <th style="width: 13%;">Group / Site</th>
                <th style="width: 8%;">Check In</th>
                <th style="width: 8%;">Check Out</th>
                <th style="width: 7%;">Hours</th>
                <th style="width: 8%;">Status</th>
                <th>Note</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($attendances as $attendance)
                @php
                    $name = $attendance->engineer?->name_ar ?? $attendance->engineer?->name_en ?? $attendance->user?->name ?? '-';
                    $role = $attendance->engineer ? 'Engineer' : ($attendance->user ? 'User' : '-');
                    $groupSite = $attendance->engineer?->enggroup?->name_en
                        ?? $attendance->engineer?->site?->name_en
                        ?? $attendance->user?->site?->name_en
                        ?? '-';

                    $hours = '-';
                    if ($attendance->check_in && $attendance->check_out) {
                        try {
                            $ci = \Carbon\Carbon::parse($attendance->check_in);
                            $co = \Carbon\Carbon::parse($attendance->check_out);
                            $diff = $ci->diffInMinutes($co);
                            $hours = sprintf('%d:%02d', intdiv($diff, 60), $diff % 60);
                        } catch (\Throwable $e) {
                            $hours = '-';
                        }
                    }

                    $status = $attendance->status;
                    $badgeClass = match($status) {
                        'Present'  => 'b-present',
                        'Late'     => 'b-late',
                        'Absent'   => 'b-absent',
                        'Leave'    => 'b-leave',
                        'Half Day' => 'b-half',
                        default    => 'b-present',
                    };
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $attendance->date?->format('Y-m-d') }}</td>
                    <td>{{ $attendance->date?->format('D') }}</td>
                    <td style="text-align: right;"><strong>{{ $name }}</strong></td>
                    <td>{{ $role }}</td>
                    <td>{{ $groupSite }}</td>
                    <td>{{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i') : '—' }}</td>
                    <td>{{ $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('H:i') : '—' }}</td>
                    <td>{{ $hours }}</td>
                    <td>
                        @if($status)
                            <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td style="text-align: right; max-width: 140px;">{!! $attendance->note ?: '—' !!}</td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="11">No attendance records found for this period.<br>لا توجد سجلات حضور لهذه الفترة.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Footer (fixed to page bottom via @page + position fixed) --}}
    <div class="footer">
        <table class="footer-table">
            <tr>
                <td style="text-align: left; width: 33%;">MOI &mdash; Forensic Lab Maintenance</td>
                <td style="text-align: center; width: 34%;">Confidential</td>
                <td style="text-align: right; width: 33%;">Page {PAGENO} of {nbpg}</td>
            </tr>
        </table>
    </div>

</body>
</html>
