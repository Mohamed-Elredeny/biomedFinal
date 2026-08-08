<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>نموذج معايرة 2 — {{ $specialtyLabel }}</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-6xl mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2 py-1 rounded">1027/2</span>
                <h1 class="text-2xl font-extrabold text-slate-900">سجل ضباط الاتصال للأجهزة</h1>
            </div>
            <p class="text-slate-500 text-sm">شعبة: <span class="font-semibold text-slate-700">{{ $specialtyLabel }}</span> — عدّل البيانات ثم اطبع</p>
        </div>
        <a href="{{ route('calibration-forms.index') }}" class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            رجوع
        </a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">
            ✓ {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('calibration-forms.form2-save', $specialty) }}">
        @csrf

        <div class="bg-white rounded-xl border border-slate-200 p-5 mb-4 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">تاريخ الرصد (يظهر أعلى النموذج)</label>
                    <input type="text" name="monitoring_date" value="{{ old('monitoring_date', $monitoringDate) }}"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-emerald-500"
                           placeholder="21/7/1447هـ">
                    <p class="text-xs text-slate-500 mt-1">يمكن إدخال تاريخ هجري أو ميلادي كنص حر</p>
                </div>
                <div class="flex items-end">
                    <div class="text-sm text-slate-600">
                        <span class="font-semibold">عدد الأجهزة:</span> {{ $entries->count() }}
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm mb-4">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-3 py-3 text-right font-semibold text-slate-700 w-12">م</th>
                        <th class="px-3 py-3 text-right font-semibold text-slate-700">اسم الجهاز</th>
                        <th class="px-3 py-3 text-right font-semibold text-slate-700 w-32">الكود</th>
                        <th class="px-3 py-3 text-right font-semibold text-slate-700">ضابط الاتصال (قابل للتعديل)</th>
                        <th class="px-3 py-3 text-right font-semibold text-slate-700 w-44">رقم الاتصال (قابل للتعديل)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($entries as $i => $entry)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2 text-slate-600">{{ $i + 1 }}</td>
                            <td class="px-3 py-2 text-slate-900 font-medium">{{ $entry->equipment_name }}</td>
                            <td class="px-3 py-2 font-mono text-slate-700">{{ $entry->equipment_code }}</td>
                            <td class="px-3 py-2">
                                <input type="text" name="contact_officer[{{ $entry->id }}]"
                                       value="{{ old('contact_officer.' . $entry->id, $entry->contact_officer) }}"
                                       class="w-full border border-slate-200 rounded-md px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-300 focus:border-emerald-500 bg-white">
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="contact_number[{{ $entry->id }}]"
                                       value="{{ old('contact_number.' . $entry->id, $entry->contact_number) }}"
                                       class="w-full border border-slate-200 rounded-md px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-300 focus:border-emerald-500 bg-white">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <button type="submit" name="action" value="save"
                    class="bg-slate-700 hover:bg-slate-800 text-white px-5 py-2.5 rounded-lg text-sm font-semibold inline-flex items-center gap-2 shadow">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                حفظ التعديلات
            </button>
            <button type="submit" name="action" value="save_print" formtarget="_blank"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold inline-flex items-center gap-2 shadow">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                حفظ وطباعة PDF
            </button>
        </div>
    </form>

</div>

</body>
</html>
