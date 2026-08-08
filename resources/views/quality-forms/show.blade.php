<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quality Form {{ $form->form_no }} — Equipment Work Follow-up Log (1011/7)</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-6xl mx-auto px-4 py-8">

    @php
        $tpl = $form->form_template;
        $titles = [
            '1011-3' => __('Equipment Log Book'),
            '1011-5' => __('Preventive Maintenance Notices'),
            '1011-7' => __('Equipment Work Follow-up Log'),
        ];
        $isCal    = \Illuminate\Support\Str::startsWith((string) $tpl, 'CAL-');
        $heading  = $titles[$tpl] ?? ($isCal ? __('Calibration Record') : __('Quality Form'));
        $badge    = $tpl ? str_replace('1011-', '1011/', $tpl) : '';
        // Every device-based template now has an in-app editor + printable PDF.
        $editable = in_array($tpl, ['1011-3', '1011-5', '1011-7'], true) || $isCal;

        // Collective calibration forms (1027/1·2·3) — one editable+printable
        // document covering ALL of the request's devices, per CAL template.
        $calRef  = ['CAL-001' => '1027/1', 'CAL-002' => '1027/2', 'CAL-003' => '1027/3'][$tpl] ?? '';
        $calName = [
            'CAL-001' => 'حصر أجهزة القياس والاختبار',
            'CAL-002' => 'سجل ضباط الاتصال للأجهزة',
            'CAL-003' => 'سجل متابعة أداء صيانة / معايرة',
        ][$tpl] ?? '';
    @endphp

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">{{ $badge }}</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ $heading }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                {{ __('Request') }}: <span class="font-semibold">{{ $form->form_no }}</span>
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

    {{-- Editable header date — shown top-right on the maintenance form prints. --}}
    @if (! $isCal)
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
    @endif

    {{-- Collective calibration form (1027/x): one editable + printable document
         covering every device in this request. Per-device prints stay below. --}}
    @if ($isCal && $calRef)
        <div class="bg-white rounded-xl border border-sky-200 shadow-sm overflow-hidden mb-5">
            <div class="bg-gradient-to-l from-sky-50 to-white px-5 py-4 border-b border-sky-100 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">{{ $calRef }}</span>
                        <h2 class="text-lg font-bold text-slate-900">{{ __('النموذج المجمّع') }} — {{ $calName }}</h2>
                    </div>
                    <p class="text-slate-500 text-sm">{{ __('نموذج واحد يشمل جميع الأجهزة المختارة في هذا الطلب — قابل للتعديل قبل الطباعة.') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('quality-forms.collective-edit', $form) }}"
                       class="bg-sky-600 hover:bg-sky-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                        {{ __('تعديل وطباعة') }}
                    </a>
                    <a href="{{ route('quality-forms.collective-print', $form) }}" target="_blank"
                       class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold">
                        {{ __('طباعة مباشرة') }}
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if ($devices->isEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center text-slate-500">
            {{ __('No Central Lab devices are attached to this request.') }}
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left">{{ __('Instrument Code') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('Equipment') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('Date') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($devices as $i => $device)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-400">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $device->displayCode() ?: '—' }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ optional(optional($device->equipment)->equipname)->name_en ?? optional($device->equipment)->model ?? ('#' . $device->equipment_id) }}
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ optional($device->displayDate())->format('Y-m-d') }}</td>
                            <td class="px-4 py-3">
                                @if (! $editable)
                                    <span class="text-slate-300">—</span>
                                @elseif ($device->is_evaluated)
                                    <span class="bg-emerald-100 text-emerald-800 text-xs font-semibold px-2 py-1 rounded">{{ __('Filled') }}</span>
                                @else
                                    <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2 py-1 rounded">{{ __('Pending') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($editable)
                                    <a href="{{ route('quality-forms.device-edit', $device) }}"
                                       class="bg-sky-600 hover:bg-sky-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">
                                        {{ __('Edit') }}
                                    </a>
                                    <a href="{{ route('quality-forms.device-print', $device) }}" target="_blank"
                                       class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-3 py-1.5 rounded-lg text-xs font-semibold ml-1">
                                        {{ __('Print') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</div>

</body>
</html>
