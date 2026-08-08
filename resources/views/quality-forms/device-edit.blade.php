<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Evaluate {{ $device->instrument_code }} — 1011/7</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

@php
    use App\Models\QualityFormDevice;
    $quarters  = QualityFormDevice::QUARTERS;          // q1..q4 => Q1..Q4
    $groups    = QualityFormDevice::TASK_GROUPS;
    $equipName = optional(optional($device->equipment)->equipname)->name_en;
@endphp

<div class="max-w-6xl mx-auto px-4 py-8">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">1011/7</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Equipment Work Follow-up Log') }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                {{ __('Instrument Code') }}: <span class="font-semibold text-slate-700">{{ $device->displayCode() ?: '—' }}</span>
                @if ($equipName) · {{ $equipName }} @endif
                · {{ __('Date') }}: {{ optional($device->displayDate())->format('Y-m-d') }}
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

    <div class="bg-white border border-slate-200 rounded-lg px-4 py-3 mb-4 text-xs text-slate-600 inline-flex gap-6">
        <span><b>√</b> = {{ __('Yes') }}</span>
        <span><b>X</b> = {{ __('No') }}</span>
        <span><b>NA</b> = {{ __('Not Applicable') }}</span>
    </div>

    <form method="POST" action="{{ route('quality-forms.device-save', $device) }}">
        @csrf

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                        <th class="px-3 py-3 text-left border border-slate-200 min-w-[220px]">{{ __('Task') }}</th>
                        <th class="px-3 py-3 text-left border border-slate-200">{{ __('Frequency') }}</th>
                        @foreach ($quarters as $qKey => $qLabel)
                            <th class="px-3 py-3 text-center border border-slate-200 w-28">{{ $qLabel }}</th>
                        @endforeach
                    </tr>
                    <!-- Per-quarter meta rows -->
                    @foreach (['date' => __('Date'), 'initials' => __('Initials'), 'comments' => __('Comments')] as $field => $label)
                        <tr class="bg-slate-50/60">
                            <td class="px-3 py-2 border border-slate-200 font-semibold text-slate-700" colspan="2">{{ $label }}</td>
                            @foreach ($quarters as $qKey => $qLabel)
                                <td class="px-2 py-1 border border-slate-200">
                                    <input type="text" name="eval[{{ $qKey }}][meta][{{ $field }}]"
                                           value="{{ $device->meta($qKey, $field) }}"
                                           @if ($field === 'date') placeholder="{{ __('auto: fill date') }}" @endif
                                           class="w-full text-xs border border-slate-200 rounded px-1.5 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($groups as $group)
                        @php $count = count($group['tasks']); @endphp
                        @foreach ($group['tasks'] as $i => $task)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2 border border-slate-200 text-slate-800">{{ $task['label'] }}</td>
                                @if ($i === 0)
                                    <td class="px-3 py-2 border border-slate-200 text-slate-500 text-xs font-semibold align-middle text-center"
                                        rowspan="{{ $count }}">{{ $group['frequency'] }}</td>
                                @endif
                                @foreach ($quarters as $qKey => $qLabel)
                                    @php $val = $device->value($qKey, $task['key']); @endphp
                                    <td class="px-2 py-1 border border-slate-200 text-center">
                                        <select name="eval[{{ $qKey }}][tasks][{{ $task['key'] }}]"
                                                class="w-full text-xs border border-slate-200 rounded px-1 py-1 focus:outline-none focus:ring-1 focus:ring-sky-400">
                                            <option value=""   @selected($val === '')>—</option>
                                            <option value="yes" @selected($val === 'yes')>{{ __('Yes') }} (√)</option>
                                            <option value="no"  @selected($val === 'no')>{{ __('No') }} (X)</option>
                                            <option value="na"  @selected($val === 'na')>{{ __('Not Applicable') }} (NA)</option>
                                        </select>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex items-center gap-3 mt-5">
            <button type="submit" name="action" value="save"
                    class="bg-sky-600 hover:bg-sky-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold">
                {{ __('Save Evaluation') }}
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
