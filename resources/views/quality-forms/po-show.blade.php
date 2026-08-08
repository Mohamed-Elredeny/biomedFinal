<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Open Purchase Order') }} {{ $form->form_no }} (1041/2)</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

@php
    $sigs = (array) ($form->form_data['po_signatures'] ?? []);
    $sigApprove = ($sigs['approve'] ?? '') !== '' ? $sigs['approve'] : 'مدير شعبة الإسناد الفني';
    $sigReview  = ($sigs['review']  ?? '') !== '' ? $sigs['review']  : 'رائد / ماجد بن مسلم البلوي';
    $sigPrepare = ($sigs['prepare'] ?? '') !== '' ? $sigs['prepare'] : 'ملازم / زياد بن يحيى اليزيدي';
@endphp

<div class="max-w-3xl mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">1041/2</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Open Purchase Order') }}</h1>
            </div>
            <p class="text-slate-500 text-sm">{{ __('Request') }}: <span class="font-semibold">{{ $form->form_no }}</span></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('quality-forms.report-print', $form) }}" target="_blank"
               class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold">
                {{ __('Print Purchase Order') }}
            </a>
            <a href="{{ url('/resources/quality-form-resources/' . $form->id) }}"
               class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold">
                &rarr; {{ __('Back') }}
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm font-semibold">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('quality-forms.po-save', $form) }}">
        @csrf

        {{-- Document fields --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-5">
            <h2 class="text-sm font-bold text-slate-700 mb-4">{{ __('Purchase Order Details') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <label class="block sm:col-span-2">
                    <span class="text-slate-500">{{ __('Supplier Name') }}</span>
                    <input type="text" name="po_supplier" value="{{ old('po_supplier', $form->po_supplier) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>

                <label class="block">
                    <span class="text-slate-500">{{ __('PO Date') }}</span>
                    <input type="date" name="po_date" value="{{ old('po_date', optional($form->po_date)->format('Y-m-d')) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>

                <label class="block">
                    <span class="text-slate-500">{{ __('Year') }}</span>
                    <input type="text" name="po_year" value="{{ old('po_year', $form->po_year) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>

                <label class="block">
                    <span class="text-slate-500">{{ __('Valid Until') }} <span class="text-slate-400">(المعايرة تكون لمدة 10 أشهر)</span></span>
                    <input type="date" name="po_validity" value="{{ old('po_validity', optional($form->po_validity)->format('Y-m-d')) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>

                <label class="block">
                    <span class="text-slate-500">{{ __('Service Type') }}</span>
                    <select name="po_service_type"
                            class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                        @php $svc = old('po_service_type', $form->po_service_type); @endphp
                        <option value="" {{ $svc ? '' : 'selected' }}>— {{ __('Select') }} —</option>
                        <option value="long_term_po" {{ $svc === 'long_term_po' ? 'selected' : '' }}>{{ __('Long-term Purchase Order') }}</option>
                        <option value="calibration_request" {{ $svc === 'calibration_request' ? 'selected' : '' }}>{{ __('Calibration Service Request') }}</option>
                    </select>
                </label>

                <label class="block sm:col-span-2">
                    <span class="text-slate-500">{{ __('PO / Reference Number') }}</span>
                    <input type="text" name="po_number" value="{{ old('po_number', $form->po_number) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>

                <label class="block sm:col-span-2">
                    <span class="text-slate-500">{{ __('Notes') }} <span class="text-slate-400">(بنود إضافية — كل سطر بند مستقل)</span></span>
                    <textarea name="po_notes" rows="3"
                              class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">{{ old('po_notes', $form->po_notes) }}</textarea>
                </label>
            </div>
        </div>

        {{-- Signatures --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-5">
            <h2 class="text-sm font-bold text-slate-700 mb-4">{{ __('Signatures') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <label class="block">
                    <span class="text-slate-500 font-semibold">اعتماد</span>
                    <input type="text" name="sig_approve" value="{{ old('sig_approve', $sigApprove) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>
                <label class="block">
                    <span class="text-slate-500 font-semibold">مراجعة وتدقيق</span>
                    <input type="text" name="sig_review" value="{{ old('sig_review', $sigReview) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>
                <label class="block">
                    <span class="text-slate-500 font-semibold">إعداد</span>
                    <input type="text" name="sig_prepare" value="{{ old('sig_prepare', $sigPrepare) }}"
                           class="mt-1 w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500">
                </label>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-2">
            <button type="submit" name="action" value="save"
                    class="bg-sky-600 hover:bg-sky-700 text-white px-5 py-2 rounded-lg text-sm font-semibold">
                {{ __('Save') }}
            </button>
            <button type="submit" name="action" value="save_print" formtarget="_blank"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-lg text-sm font-semibold">
                {{ __('Save & Print') }}
            </button>
        </div>
    </form>

</div>

</body>
</html>
