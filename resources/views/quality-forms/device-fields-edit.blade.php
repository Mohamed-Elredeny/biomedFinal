<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Edit') }} {{ $device->displayCode() }} — {{ $template }}</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

@php
    $titles = [
        '1011-5' => 'إخطار صيانة وقائية / معايرة (1011/5)',
    ];
    $heading  = $titles[$template] ?? (str_starts_with($template, 'CAL-') ? 'سجل المعايرة' : __('Quality Form'));
    $equipName = optional(optional($device->equipment)->equipname)->name_en;
@endphp

<div class="max-w-3xl mx-auto px-4 py-8" dir="rtl">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">{{ $template }}</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ $heading }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                {{ __('Instrument Code') }}: <span class="font-semibold text-slate-700">{{ $device->displayCode() ?: '—' }}</span>
                @if ($equipName) · {{ $equipName }} @endif
            </p>
        </div>
        <a href="{{ route('quality-forms.show', $device->quality_form_id) }}"
           class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
            {{ __('Back') }} &rarr;
        </a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">
            ✓ {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('quality-forms.device-save', $device) }}">
        @csrf

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
            @foreach ($schema as $key => $cfg)
                @php $val = (string) $device->d($key); @endphp
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">{{ $cfg['label'] }}</label>

                    @if ($cfg['type'] === 'select')
                        <select name="fields[{{ $key }}]"
                                class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
                            <option value="">—</option>
                            @foreach ($cfg['options'] as $ov => $ol)
                                <option value="{{ $ov }}" @selected($val === $ov)>{{ $ol }}</option>
                            @endforeach
                        </select>
                    @elseif ($cfg['type'] === 'textarea')
                        <textarea name="fields[{{ $key }}]" rows="3"
                                  class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">{{ $val }}</textarea>
                    @else
                        <input type="{{ $cfg['type'] === 'date' ? 'date' : 'text' }}" name="fields[{{ $key }}]"
                               value="{{ $val }}"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
                    @endif
                </div>
            @endforeach
        </div>

        <div class="flex items-center gap-3 mt-5">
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
