<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Edit') }} {{ $device->displayCode() }} — 1011/3</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

@php
    use App\Models\QualityFormDevice;
    $equipName = optional(optional($device->equipment)->equipname)->name_en;
    $records   = (array) $device->d('cal_records', []);
    $rowsCount = max(QualityFormDevice::CAL_RECORD_ROWS, count($records));
@endphp

<div class="max-w-5xl mx-auto px-4 py-8">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">1011/3</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Equipment Log Book') }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                {{ __('Instrument Code') }}: <span class="font-semibold text-slate-700">{{ $device->displayCode() ?: '—' }}</span>
                @if ($equipName) · {{ $equipName }} @endif
            </p>
        </div>
        <a href="{{ route('quality-forms.show', $device->quality_form_id) }}"
           class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
            &larr; {{ __('Back') }}
        </a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">
            ✓ {{ session('success') }}
        </div>
    @endif

    <p class="text-slate-500 text-sm mb-4">
        {{ __('Equipment details and service history are filled automatically on the printout. Fill the Calibration Record below (it is blank by default).') }}
    </p>

    <form method="POST" action="{{ route('quality-forms.device-save', $device) }}">
        @csrf

        <!-- Calibration Record grid -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto mb-5">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 font-semibold text-slate-700 text-sm">
                {{ __('Equipment Calibration Record') }}
            </div>
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                        <th class="px-2 py-2 border border-slate-200 w-8">#</th>
                        <th class="px-2 py-2 border border-slate-200 text-left">{{ __('Parameters checked / calibrated') }}</th>
                        <th class="px-2 py-2 border border-slate-200 w-32">{{ __('Calibration Date') }}</th>
                        <th class="px-2 py-2 border border-slate-200 w-28">{{ __('Uncertainty') }}</th>
                        <th class="px-2 py-2 border border-slate-200 w-36">{{ __('Calibrated by') }}</th>
                        <th class="px-2 py-2 border border-slate-200 w-32">{{ __('Next Date') }}</th>
                        <th class="px-2 py-2 border border-slate-200 text-left">{{ __('Remarks') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @for ($r = 0; $r < $rowsCount; $r++)
                        @php $row = $records[$r] ?? []; @endphp
                        <tr>
                            <td class="px-2 py-1 border border-slate-200 text-center text-slate-400">{{ $r + 1 }}</td>
                            <td class="px-1 py-1 border border-slate-200"><input type="text" name="records[{{ $r }}][param]" value="{{ $row['param'] ?? '' }}" class="w-full text-xs border border-slate-200 rounded px-1.5 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400"></td>
                            <td class="px-1 py-1 border border-slate-200"><input type="date" name="records[{{ $r }}][cal_date]" value="{{ $row['cal_date'] ?? '' }}" class="w-full text-xs border border-slate-200 rounded px-1.5 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400"></td>
                            <td class="px-1 py-1 border border-slate-200"><input type="text" name="records[{{ $r }}][uncertainty]" value="{{ $row['uncertainty'] ?? '' }}" class="w-full text-xs border border-slate-200 rounded px-1.5 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400"></td>
                            <td class="px-1 py-1 border border-slate-200"><input type="text" name="records[{{ $r }}][calibrated_by]" value="{{ $row['calibrated_by'] ?? '' }}" class="w-full text-xs border border-slate-200 rounded px-1.5 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400"></td>
                            <td class="px-1 py-1 border border-slate-200"><input type="date" name="records[{{ $r }}][next_date]" value="{{ $row['next_date'] ?? '' }}" class="w-full text-xs border border-slate-200 rounded px-1.5 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400"></td>
                            <td class="px-1 py-1 border border-slate-200"><input type="text" name="records[{{ $r }}][remarks]" value="{{ $row['remarks'] ?? '' }}" class="w-full text-xs border border-slate-200 rounded px-1.5 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400"></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <!-- Manual detail fields -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5 mb-5">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('Specifications') }}</label>
                <textarea name="specifications" rows="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">{{ $device->d('specifications') }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ __('Manual(s) available') }}</label>
                <input type="text" name="manuals" value="{{ $device->d('manuals') }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" name="action" value="save"
                    class="bg-sky-600 hover:bg-sky-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold">
                {{ __('Save') }}
            </button>
            <button type="submit" name="action" value="save_print" formtarget="_blank"
                    class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-5 py-2.5 rounded-lg text-sm font-semibold">
                {{ __('Save & Print') }}
            </button>
        </div>
    </form>

</div>

</body>
</html>
