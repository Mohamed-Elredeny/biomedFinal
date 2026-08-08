<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Check In / Out') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, sans-serif;
            margin: 0;
            padding: 40px 20px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            min-height: 100vh;
        }
        .container {
            max-width: 520px;
            margin: 0 auto;
            background: white;
            padding: 40px 32px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        h1 {
            margin: 0 0 8px 0;
            color: #111827;
            font-size: 28px;
            text-align: center;
        }
        .subtitle {
            text-align: center;
            color: #6b7280;
            margin-bottom: 28px;
            font-size: 15px;
        }
        .status-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .status-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .status-row:last-child { border: none; }
        .status-label { color: #6b7280; font-weight: 500; }
        .status-value { color: #111827; font-weight: 600; }
        .status-value.empty { color: #9ca3af; font-weight: 400; }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-present { background: #d1fae5; color: #065f46; }
        .badge-late    { background: #fef3c7; color: #92400e; }
        .badge-absent  { background: #fee2e2; color: #991b1b; }
        .buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .btn {
            width: 100%;
            padding: 22px 16px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            color: white;
            transition: transform 0.1s, box-shadow 0.2s;
            font-family: inherit;
        }
        .btn:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15); }
        .btn:active:not(:disabled) { transform: translateY(0); }
        .btn:disabled { opacity: 0.45; cursor: not-allowed; }
        .btn-checkin { background: linear-gradient(135deg, #10b981, #059669); }
        .btn-checkout { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .btn-icon { font-size: 24px; display: block; margin-bottom: 4px; }
        .back-link {
            display: block;
            margin-top: 24px;
            text-align: center;
            color: #6b7280;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover { color: #111827; }
        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    </style>
</head>
<body>
    <div class="container">
        <h1>{{ __('Check In / Out') }}</h1>
        <div class="subtitle">{{ $user->name ?? '' }} — {{ now()->format('Y-m-d') }}</div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <div class="status-card">
            <div class="status-row">
                <span class="status-label">{{ __('Check In') }}</span>
                <span class="status-value {{ $attendance?->check_in ? '' : 'empty' }}">
                    @if($attendance?->check_in)
                        {{ \Carbon\Carbon::parse($attendance->check_in)->format('H:i') }}
                    @else
                        —
                    @endif
                </span>
            </div>
            <div class="status-row">
                <span class="status-label">{{ __('Check Out') }}</span>
                <span class="status-value {{ $attendance?->check_out ? '' : 'empty' }}">
                    @if($attendance?->check_out)
                        {{ \Carbon\Carbon::parse($attendance->check_out)->format('H:i') }}
                    @else
                        —
                    @endif
                </span>
            </div>
            <div class="status-row">
                <span class="status-label">{{ __('Attendance Status') }}</span>
                <span class="status-value">
                    @if($attendance?->status === 'Present')
                        <span class="badge badge-present">{{ $attendance->status }}</span>
                    @elseif($attendance?->status === 'Late')
                        <span class="badge badge-late">{{ $attendance->status }}</span>
                    @elseif($attendance?->status === 'Absent')
                        <span class="badge badge-absent">{{ $attendance->status }}</span>
                    @else
                        <span class="empty">—</span>
                    @endif
                </span>
            </div>
        </div>

        <div class="buttons">
            <form method="POST" action="{{ route('my-attendance.check-in') }}">
                @csrf
                <button type="submit" class="btn btn-checkin" {{ $attendance && $attendance->check_in ? 'disabled' : '' }}>
                    <span class="btn-icon">✓</span>
                    {{ __('Check In') }}
                </button>
            </form>

            <form method="POST" action="{{ route('my-attendance.check-out') }}">
                @csrf
                <button type="submit" class="btn btn-checkout" {{ $attendance && $attendance->check_out ? 'disabled' : '' }}>
                    <span class="btn-icon">✗</span>
                    {{ __('Check Out') }}
                </button>
            </form>
        </div>

        <a href="/resources/attendances" class="back-link">← {{ __('Back to Attendances') }}</a>
    </div>
</body>
</html>
