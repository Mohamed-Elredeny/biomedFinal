<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $form->form_no }} — {{ $form->form_template === '1011-1' ? 'Repair Requests (1011/1)' : 'Technical Reports (1011/2)' }}</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

@php
    $tpl     = $form->form_template;
    $badge   = $tpl === '1011-1' ? '1011/1' : '1011/2';
    $heading = $tpl === '1011-1' ? __('نماذج طلب الإصلاح') : __('التقارير الفنية');
    $sub     = $tpl === '1011-1' ? 'Equipment Maintenance Request Form' : 'Report Maintenance Request Form';
    $savedWo = (array) data_get($form->form_data, 'wo', []);
@endphp

<div class="max-w-6xl mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">{{ $badge }}</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ $heading }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                {{ $sub }} · {{ __('Request') }}: <span class="font-semibold">{{ $form->form_no }}</span>
                · {{ $devices->count() }} {{ __('Central Lab Devices') }}
            </p>
        </div>
        <a href="{{ url('/resources/quality-form-resources/' . $form->id) }}"
           class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
            &larr; {{ __('Back') }}
        </a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">
            ✓ {{ session('success') }}
        </div>
    @endif

    {{-- Editable header date — shown top-right on the printed forms. --}}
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

    @if ($devices->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center text-slate-500">
            {{ __('No Central Lab devices are attached to this request.') }}
        </div>
    @else
        @foreach ($devices as $device)
            @php
                $equip = $device->equipment;
                $wos   = $workordersByEquip[$device->equipment_id] ?? collect();
                $name  = optional(optional($equip)->equipname)->name_en ?? optional($equip)->model ?? ('#' . $device->equipment_id);
            @endphp
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-5">
                <div class="bg-slate-50 px-5 py-3 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <span class="font-bold text-slate-900">{{ $device->displayCode() ?: '—' }}</span>
                        <span class="text-slate-500 text-sm">— {{ $name }}</span>
                    </div>
                    <span class="text-xs text-slate-500">{{ $wos->count() }} {{ __('Closed Corrective Workorders') }}</span>
                </div>

                @if ($wos->isEmpty())
                    <div class="px-5 py-5 text-sm text-slate-400">{{ __('No closed corrective workorders for this device.') }}</div>
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-white text-slate-500 text-xs uppercase tracking-wide border-b border-slate-100">
                            <tr>
                                <th class="px-4 py-2.5 text-left">{{ __('WO') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Date') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Fault') }}</th>
                                <th class="px-4 py-2.5 text-left">{{ __('Status') }}</th>
                                <th class="px-4 py-2.5 text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($wos as $wo)
                                @php $filled = isset($savedWo[$wo->id]); @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-semibold text-slate-900">#{{ $wo->id }}</td>
                                    <td class="px-4 py-3 text-slate-500">{{ optional($wo->wo_date)->format('Y-m-d') ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ optional($wo->failurecode)->name_ar ?: optional($wo->failurecode)->name_en ?: '—' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($filled)
                                            <span class="bg-emerald-100 text-emerald-800 text-xs font-semibold px-2 py-1 rounded">{{ __('Filled') }}</span>
                                        @else
                                            <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2 py-1 rounded">{{ __('Pending') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('quality-forms.wo-edit', [$form, $wo]) }}"
                                           class="bg-sky-600 hover:bg-sky-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">
                                            {{ __('Edit') }}
                                        </a>
                                        <a href="{{ route('quality-forms.wo-print', [$form, $wo]) }}" target="_blank"
                                           class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-3 py-1.5 rounded-lg text-xs font-semibold ml-1">
                                            {{ __('Print') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endforeach
    @endif

</div>

</body>
</html>
