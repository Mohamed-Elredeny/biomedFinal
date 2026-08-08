<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>تعديل سجل ضباط الاتصال (1027/2) — {{ $form->form_no }}</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-5xl mx-auto px-4 py-8">

    @php $approver = $d['approver'] ?? []; @endphp

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2 py-1 rounded">1027/2</span>
                <h1 class="text-2xl font-extrabold text-slate-900">سجل ضباط الاتصال للأجهزة</h1>
            </div>
            <p class="text-slate-500 text-sm">{{ $form->form_no }} · شعبة: {{ $specialtyLabel }} · {{ $form->devices->count() }} جهاز</p>
        </div>
        <a href="{{ route('quality-forms.show', $form) }}" class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold">&larr; رجوع</a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">✓ {{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('quality-forms.collective-save', $form) }}">
        @csrf

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">تاريخ الرصد</label>
                <input type="text" name="monitoring_date" value="{{ $d['monitoring_date'] ?? '' }}" placeholder="1448/01/21هـ" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">تاريخ الوثيقة (الترويسة)</label>
                <input type="text" name="doc_date" value="{{ $d['doc_date'] ?? '' }}" placeholder="1448/01/21هـ" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        @if ($form->devices->isEmpty())
            <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg mb-4 text-sm">لا توجد أجهزة مختارة في هذا النموذج.</div>
        @else
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-4">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs">
                    <tr>
                        <th class="px-3 py-2 text-right">اسم الجهاز</th>
                        <th class="px-3 py-2">الكود</th>
                        <th class="px-3 py-2 text-right">ضابط الاتصال</th>
                        <th class="px-3 py-2 text-right">رقم الاتصال</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($form->devices as $device)
                        @php
                            $eq = $device->equipment;
                            $devName = optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? ('#' . $device->equipment_id);
                        @endphp
                        <tr>
                            <td class="px-3 py-2 text-right text-slate-800 font-medium">{{ $devName }}</td>
                            <td class="px-3 py-2 text-center font-mono text-slate-600">{{ $device->displayCode() ?: '—' }}</td>
                            <td class="px-2 py-2"><input type="text" name="dev[{{ $device->id }}][contact_officer]" value="{{ $device->d('contact_officer') }}" class="w-full border border-slate-200 rounded px-2 py-1.5 text-sm"></td>
                            <td class="px-2 py-2"><input type="text" name="dev[{{ $device->id }}][contact_number]" value="{{ $device->d('contact_number') }}" class="w-full border border-slate-200 rounded px-2 py-1.5 text-sm"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-4">
            <h3 class="font-bold text-slate-800 mb-3">خانة الاعتماد (المسمى / الرتبة / الاسم)</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <input type="text" name="approver[title]" value="{{ $approver['title'] ?? '' }}" placeholder="مدير إدارة المختبرات الجنائية" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                <input type="text" name="approver[rank]"  value="{{ $approver['rank']  ?? '' }}" placeholder="عميد /" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                <input type="text" name="approver[name]"  value="{{ $approver['name']  ?? '' }}" placeholder="عبيد بن غازي الأسعدي" class="w-full border border-slate-300 rounded px-3 py-2 text-sm font-semibold">
            </div>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <button type="submit" name="action" value="save" class="bg-slate-700 hover:bg-slate-800 text-white px-5 py-2.5 rounded-lg text-sm font-semibold shadow">حفظ التعديلات فقط</button>
            <button type="submit" name="action" value="save_print" formtarget="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold shadow">حفظ وطباعة PDF</button>
        </div>
    </form>

</div>

</body>
</html>
