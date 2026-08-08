<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Monthly Maintenance Report {{ $form->form_no }} (1011/6)</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-6xl mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">1011/6</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Monthly Maintenance Report') }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                {{ __('Request') }}: <span class="font-semibold">{{ $form->form_no }}</span>
                · {{ $workorders->count() }} {{ __('Corrective Workorders') }}
                @if ($form->report_month)
                    · {{ __('Month') }}: <span class="font-semibold">{{ $form->report_month }}/{{ $form->report_year ?: now()->year }}</span>
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('quality-forms.report-print', $form) }}" target="_blank"
               class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                {{ __('Print Monthly Report') }}
            </a>
            <a href="{{ url('/resources/quality-form-resources/' . $form->id) }}"
               class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold">
                &larr; {{ __('Back') }}
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">
            ✓ {{ session('success') }}
        </div>
    @endif

    {{-- Editable header date — shown top-right on the printed report. --}}
    <form method="POST" action="{{ route('quality-forms.header-date', $form) }}"
          class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-5 flex items-end gap-3 flex-wrap">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('تاريخ الترويسة (يظهر أعلى المطبوعة)') }}</label>
            <input type="text" name="header_date" value="{{ data_get($form->form_data, 'header_date') }}"
                   placeholder="1448/01/21هـ"
                   class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-400">
        </div>
        <button type="submit" class="bg-slate-700 hover:bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">{{ __('حفظ التاريخ') }}</button>
    </form>

    @if ($workorders->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center text-slate-500">
            {{ __('No corrective workorders are attached to this report.') }}
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left">{{ __('WO') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('Device') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('Date') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('Used Parts') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('Maintenance Lead') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($workorders as $i => $wo)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-400">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">#{{ $wo->id }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ optional(optional($wo->equipment)->equipname)->name_en ?? optional($wo->equipment)->model ?? '—' }}
                                <span class="text-slate-400">{{ optional($wo->equipment)->code }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ optional($wo->wo_date)->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $wo->usedparts->count() }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ optional($wo->engineerManager)->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</div>

</body>
</html>
