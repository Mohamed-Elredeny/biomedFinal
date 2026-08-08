<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Annual Maintenance Plan {{ $form->form_no }} (1011/4)</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

@php
    use App\Models\AuxiliaryInstrument;
    $months = ['محرم','صفر','ربيع أول','ربيع ثاني','جمادى أول','جمادى آخر','رجب','شعبان','رمضان','شوال','ذو القعدة','ذو الحجة'];
    $sectionLabels = AuxiliaryInstrument::SECTIONS;
    // Group devices by specialty like the printout.
    $groups = [];
    foreach ($devices as $d) {
        $key = optional($d->equipment)->lab_specialty ?: '_none';
        $groups[$key][] = $d;
    }
@endphp

<div class="max-w-full mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">1011/4</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Annual Maintenance Plan') }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                {{ __('Request') }}: <span class="font-semibold">{{ $form->form_no }}</span>
                · {{ $devices->count() }} {{ __('Devices') }}
                · <span class="text-slate-400">{{ __('Tick the calibration week for each device, then Save.') }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('quality-forms.report-print', $form) }}" target="_blank"
               class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold">
                {{ __('Print Annual Plan') }}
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

    {{-- Editable header date — shown top-right on the printed plan. --}}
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
            {{ __('No devices are attached to this plan.') }}
        </div>
    @else
        <form method="POST" action="{{ route('quality-forms.plan-save', $form) }}">
            @csrf
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto" dir="rtl">
                <table class="text-xs border-collapse" style="min-width:100%;">
                    <thead>
                        <tr class="bg-slate-100 text-slate-600">
                            <th rowspan="2" class="px-2 py-2 border border-slate-200 sticky right-0 bg-slate-100 text-right">{{ __('Device') }}</th>
                            @foreach ($months as $m)
                                <th colspan="4" class="px-1 py-1 border border-slate-200 text-center whitespace-nowrap">{{ $m }}</th>
                            @endforeach
                        </tr>
                        <tr class="bg-slate-50 text-slate-500">
                            @foreach ($months as $m)
                                @for ($w = 1; $w <= 4; $w++)
                                    <th class="px-0.5 py-1 border border-slate-200 text-center w-6">{{ $w }}</th>
                                @endfor
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $key => $rows)
                            <tr class="bg-sky-50">
                                <td colspan="{{ 1 + count($months) * 4 }}" class="px-2 py-1.5 border border-slate-200 font-bold text-sky-800 text-right">
                                    {{ $key === '_none' ? __('Unspecified') : ($sectionLabels[$key] ?? $key) }}
                                </td>
                            </tr>
                            @foreach ($rows as $d)
                                @php $weeks = array_flip(array_map('intval', (array) $d->d('weeks', []))); @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="px-2 py-1.5 border border-slate-200 sticky right-0 bg-white whitespace-nowrap text-right font-semibold text-slate-800">
                                        {{ $d->displayCode() ?: '—' }}
                                        <span class="text-slate-400 font-normal">{{ optional(optional($d->equipment)->equipname)->name_en }}</span>
                                    </td>
                                    @for ($mi = 0; $mi < count($months); $mi++)
                                        @for ($w = 0; $w < 4; $w++)
                                            @php $idx = $mi * 4 + $w; @endphp
                                            <td class="border border-slate-200 text-center p-0">
                                                <input type="checkbox" name="weeks[{{ $d->id }}][]" value="{{ $idx }}"
                                                       @checked(isset($weeks[$idx]))
                                                       class="align-middle accent-sky-600 cursor-pointer">
                                            </td>
                                        @endfor
                                    @endfor
                                </tr>
                            @endforeach
                            {{-- Per-specialty plan-approval date (prints in this section's footer). --}}
                            <tr class="bg-amber-50">
                                <td colspan="{{ 1 + count($months) * 4 }}" class="px-2 py-2 border border-slate-200 text-right">
                                    <span class="text-xs font-semibold text-slate-600">{{ __('تاريخ اعتماد الخطة') }}:</span>
                                    <input type="text" name="plan_approval[{{ $key }}]"
                                           value="{{ data_get($form->form_data, 'plan_approval.' . $key) }}"
                                           placeholder="1448/01/21هـ"
                                           class="border border-slate-300 rounded px-2 py-1 text-xs mx-2">
                                    <span class="text-xs text-slate-500">يعتمد،،، مدير إدارة المختبرات الجنائية</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                <button type="submit" class="bg-sky-600 hover:bg-sky-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold">
                    {{ __('Save Plan') }}
                </button>
            </div>
        </form>
    @endif

</div>

</body>
</html>
