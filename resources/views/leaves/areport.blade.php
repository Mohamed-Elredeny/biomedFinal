<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Leave Requests Report</title>
    <style>
        @page { margin: 60px 30px 50px 30px; }
        body { font-family: 'Arial', sans-serif; color: #1f2937; font-size: 11px; margin: 0; }

        /* Header */
        .hdr { padding: 0 0 10px 0; border-bottom: 3px solid #7c3aed; margin-bottom: 14px; }
        .hdr-table { width: 100%; }
        .hdr-table td { padding: 0; vertical-align: middle; }
        .hdr-left { font-size: 9px; color: #475569; line-height: 1.4; }
        .hdr-center { text-align: center; }
        .hdr-center img { max-width: 110px; max-height: 70px; }
        .hdr-right { font-size: 9px; color: #475569; text-align: right; line-height: 1.4; }

        /* Title Bar */
        .title-bar { background: #7c3aed; color: #fff; padding: 10px 16px; border-radius: 6px; margin-bottom: 12px; }
        .title-bar h1 { font-size: 18px; margin: 0; font-weight: 700; letter-spacing: 0.5px; }
        .title-bar .period { font-size: 11px; opacity: 0.9; margin-top: 3px; }
        .title-bar .generated { font-size: 9px; opacity: 0.75; margin-top: 2px; }

        /* Stats */
        .stats { width: 100%; margin-bottom: 16px; border-collapse: separate; border-spacing: 6px 0; }
        .stats td { padding: 10px 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; text-align: center; vertical-align: top; }
        .stats .label { font-size: 9px; color: #64748b; text-transform: uppercase; font-weight: 600; letter-spacing: 0.4px; margin-bottom: 4px; }
        .stats .value { font-size: 20px; font-weight: 700; color: #0f172a; line-height: 1; }
        .stats .accent-purple .value { color: #7e22ce; }
        .stats .accent-blue .value   { color: #1d4ed8; }
        .stats .accent-amber .value  { color: #b45309; }
        .stats .accent-green .value  { color: #047857; }
        .stats .accent-red .value    { color: #b91c1c; }

        /* Main Table */
        table.main { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.main th {
            background: #5b21b6; color: #fff;
            padding: 8px 6px; font-size: 10px; text-align: center; font-weight: 700;
            border: 1px solid #5b21b6;
        }
        table.main td {
            border: 1px solid #e5e7eb; padding: 6px 5px;
            text-align: center; font-size: 10px;
        }
        table.main tbody tr:nth-child(even) { background: #faf5ff; }

        /* Badges */
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: 700; white-space: nowrap; }
        .b-vac   { background: #dbeafe; color: #1d4ed8; }
        .b-perm  { background: #fef3c7; color: #92400e; }
        .b-ok    { background: #d1fae5; color: #065f46; }
        .b-rej   { background: #fee2e2; color: #991b1b; }
        .b-pend  { background: #e5e7eb; color: #374151; }
        .b-handoverok { background: #ccfbf1; color: #0f766e; }

        .empty-row td { padding: 30px; text-align: center; color: #94a3b8; font-style: italic; }

        .section-title {
            font-size: 13px; font-weight: 700; color: #5b21b6;
            margin: 14px 0 8px 0; padding-bottom: 4px;
            border-bottom: 2px solid #ddd6fe;
        }
        .section-title .count {
            float: right; font-size: 11px; color: #6b7280; font-weight: 500;
        }

        .footer { position: fixed; bottom: -40px; left: 0; right: 0; padding: 8px 0; border-top: 1px solid #cbd5e1; font-size: 9px; color: #64748b; }
        .footer-table { width: 100%; }
        .footer-table td { padding: 0; }

        .label-small { font-size: 8px; color: #6b7280; display: block; margin-top: 1px; }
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
        <h1>
            @if($type === 'vacation')
                Vacation Leave Report &mdash; تقرير الإجازات
            @elseif($type === 'permission')
                Permission Requests Report &mdash; تقرير الاستئذان
            @else
                Leave &amp; Permission Report &mdash; تقرير الإجازات والاستئذان
            @endif
        </h1>
        <div class="period">📅 {{ $labelPretty }}</div>
        @isset($scopeLabel)
            <div class="period">👤 Scope: {{ $scopeLabel }}</div>
        @endisset
        <div class="generated">Generated: {{ now()->format('Y-m-d H:i') }} by {{ auth()->user()?->name }}</div>
    </div>

    {{-- Stats Cards --}}
    <table class="stats">
        <tr>
            <td class="accent-purple">
                <div class="label">Total Requests</div>
                <div class="value">{{ $stats['total'] }}</div>
            </td>
            <td class="accent-blue">
                <div class="label">Vacations</div>
                <div class="value">{{ $stats['vacations'] }}</div>
            </td>
            <td class="accent-amber">
                <div class="label">Permissions</div>
                <div class="value">{{ $stats['permissions'] }}</div>
            </td>
            <td class="accent-green">
                <div class="label">Approved</div>
                <div class="value">{{ $stats['approved'] }}</div>
            </td>
            <td class="accent-red">
                <div class="label">Rejected</div>
                <div class="value">{{ $stats['rejected'] }}</div>
            </td>
            <td>
                <div class="label">Pending</div>
                <div class="value">{{ $stats['pending'] }}</div>
            </td>
            <td>
                <div class="label">Unique Users</div>
                <div class="value">{{ $stats['unique_users'] }}</div>
            </td>
            <td>
                <div class="label">Vacation Days</div>
                <div class="value">{{ $stats['vacation_days_approved'] }}</div>
            </td>
        </tr>
    </table>

    {{-- Vacations Section --}}
    @if($type !== 'permission')
        <div class="section-title">
            🌴 Vacations &mdash; الإجازات
            <span class="count">{{ $vacations->count() }} record(s)</span>
        </div>

        <table class="main">
            <thead>
                <tr>
                    <th style="width: 3%;">#</th>
                    <th style="width: 12%;">Requester</th>
                    <th style="width: 10%;">Sub-Type</th>
                    <th style="width: 8%;">From</th>
                    <th style="width: 8%;">To</th>
                    <th style="width: 5%;">Days</th>
                    <th style="width: 11%;">Handover</th>
                    <th style="width: 9%;">Handover Status</th>
                    <th style="width: 10%;">Overall Status</th>
                    <th style="width: 9%;">Admin Action By</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vacations as $lr)
                    @php
                        $days = ($lr->date_from && $lr->date_to) ? ($lr->date_from->diffInDays($lr->date_to) + 1) : '-';
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td style="text-align:right"><strong>{{ $lr->user?->name ?? '-' }}</strong></td>
                        <td>
                            @if($lr->vacation_type)
                                <span class="badge b-vac">{{ ucfirst($lr->vacation_type) }}</span>
                                @if($lr->vacation_type === 'other' && $lr->other_type_text)
                                    <span class="label-small">{{ $lr->other_type_text }}</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $lr->date_from?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ $lr->date_to?->format('Y-m-d') ?? '—' }}</td>
                        <td><strong>{{ $days }}</strong></td>
                        <td>{{ $lr->handoverUser?->name ?? '—' }}</td>
                        <td>
                            @if($lr->handover_status === 'accepted')
                                <span class="badge b-handoverok">Accepted</span>
                            @elseif($lr->handover_status === 'rejected')
                                <span class="badge b-rej">Rejected</span>
                            @else
                                <span class="badge b-pend">Pending</span>
                            @endif
                        </td>
                        <td>
                            @if($lr->status === 'admin_approved')
                                <span class="badge b-ok">Approved</span>
                            @elseif($lr->status === 'rejected')
                                <span class="badge b-rej">Rejected</span>
                            @elseif($lr->status === 'handover_accepted')
                                <span class="badge b-handoverok">Waiting Admin</span>
                            @else
                                <span class="badge b-pend">Pending</span>
                            @endif
                        </td>
                        <td>{{ $lr->adminActor?->name ?? '—' }}</td>
                        <td style="text-align:right; max-width: 160px;">
                            {{ $lr->reason ?? '—' }}
                            @if($lr->rejection_reason)
                                <span class="label-small" style="color:#b91c1c"><strong>Rejection:</strong> {{ $lr->rejection_reason }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="11">No vacation requests in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- Permissions Section --}}
    @if($type !== 'vacation')
        <div class="section-title">
            ⏱️ Permissions &mdash; الاستئذان
            <span class="count">{{ $permissions->count() }} record(s)</span>
        </div>

        <table class="main">
            <thead>
                <tr>
                    <th style="width: 3%;">#</th>
                    <th style="width: 16%;">Requester</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 8%;">From</th>
                    <th style="width: 8%;">To</th>
                    <th style="width: 8%;">Duration</th>
                    <th style="width: 12%;">Status</th>
                    <th style="width: 11%;">Admin Action By</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse($permissions as $lr)
                    @php
                        $duration = '-';
                        if ($lr->time_from && $lr->time_to) {
                            try {
                                $tf = \Carbon\Carbon::parse($lr->time_from);
                                $tt = \Carbon\Carbon::parse($lr->time_to);
                                $mins = $tf->diffInMinutes($tt);
                                $duration = sprintf('%d:%02d', intdiv($mins, 60), $mins % 60);
                            } catch (\Throwable $e) {}
                        }
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td style="text-align:right"><strong>{{ $lr->user?->name ?? '-' }}</strong></td>
                        <td>{{ $lr->permission_date?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ $lr->time_from ? \Carbon\Carbon::parse($lr->time_from)->format('H:i') : '—' }}</td>
                        <td>{{ $lr->time_to ? \Carbon\Carbon::parse($lr->time_to)->format('H:i') : '—' }}</td>
                        <td><strong>{{ $duration }}</strong></td>
                        <td>
                            @if($lr->status === 'admin_approved')
                                <span class="badge b-ok">Approved</span>
                            @elseif($lr->status === 'rejected')
                                <span class="badge b-rej">Rejected</span>
                            @else
                                <span class="badge b-pend">Pending</span>
                            @endif
                        </td>
                        <td>{{ $lr->adminActor?->name ?? '—' }}</td>
                        <td style="text-align:right; max-width: 200px;">
                            {{ $lr->reason ?? '—' }}
                            @if($lr->rejection_reason)
                                <span class="label-small" style="color:#b91c1c"><strong>Rejection:</strong> {{ $lr->rejection_reason }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row"><td colspan="9">No permission requests in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- Footer --}}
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
