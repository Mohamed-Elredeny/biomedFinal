<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>تعديل نموذج حصر الأجهزة (1027/1) — {{ $form->form_no }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-7xl mx-auto px-4 py-8">

    @php
        // Pre-fill from the global Project settings (support / division / approver)
        // so the edit screen stays consistent with what the prints read.
        $defaultSigs = [
            ['title' => trim((string) optional($project)->cal_support_title)  ?: 'مدير شعبة الإسناد الفني',      'rank' => trim((string) optional($project)->cal_support_rank),  'name' => trim((string) optional($project)->cal_support_name)],
            ['title' => trim((string) optional($project)->cal_division_title) ?: 'مدير الشعبة',                   'rank' => trim((string) optional($project)->cal_division_rank), 'name' => trim((string) optional($project)->cal_division_name)],
            ['title' => trim((string) optional($project)->director_title)     ?: 'مدير إدارة المختبرات الجنائية', 'rank' => trim((string) optional($project)->director_rank),     'name' => trim((string) optional($project)->director_name)],
        ];
        $sigs = $d['signatures'] ?? [];
        $condCols = [
            'temp' => 'الحرارة/الرطوبة', 'dust' => 'الغبار', 'emag' => 'الكهرومغناطيسي',
            'radiation' => 'إشعاع', 'power' => 'كهرباء', 'sound' => 'صوت', 'vibration' => 'الاهتزاز',
        ];
    @endphp

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-blue-100 text-blue-800 text-xs font-bold px-2 py-1 rounded">1027/1</span>
                <h1 class="text-2xl font-extrabold text-slate-900">حصر أجهزة القياس والاختبار</h1>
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

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-4">
            <label class="block text-sm font-semibold text-slate-700 mb-1">تاريخ الوثيقة (الترويسة)</label>
            <input type="text" name="doc_date" value="{{ $d['doc_date'] ?? '' }}" placeholder="1448/01/21هـ"
                   class="w-full md:w-1/3 border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>

        @if ($form->devices->isEmpty())
            <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg mb-4 text-sm">
                لا توجد أجهزة مختارة في هذا النموذج — اختر الأجهزة من شاشة تعديل النموذج أولاً.
            </div>
        @else
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto mb-4">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-2 py-2 text-right">الجهاز</th>
                        <th class="px-2 py-2">الكود</th>
                        <th class="px-2 py-2">الوكيل/رقم الاتصال</th>
                        <th class="px-2 py-2">داخلية</th>
                        <th class="px-2 py-2">خارجية</th>
                        <th class="px-2 py-2">تاريخ المعايرة</th>
                        @foreach ($condCols as $label)
                            <th class="px-1 py-2">{{ $label }}</th>
                        @endforeach
                        <th class="px-2 py-2">مسئول الجهاز</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($form->devices as $device)
                        @php
                            $eq = $device->equipment;
                            $devName = optional(optional($eq)->equipname)->name_en ?? optional($eq)->model ?? ('#' . $device->equipment_id);
                        @endphp
                        <tr>
                            <td class="px-2 py-1.5 text-right text-slate-800 font-medium whitespace-nowrap">{{ $devName }}</td>
                            <td class="px-2 py-1.5 text-center font-mono text-slate-600">{{ $device->displayCode() ?: '—' }}</td>
                            <td class="px-1 py-1.5"><input type="text" name="dev[{{ $device->id }}][agent]" value="{{ $device->d('inv_agent') }}" class="w-28 border border-slate-200 rounded px-2 py-1 text-xs"></td>
                            <td class="px-1 py-1.5 text-center"><input type="checkbox" name="dev[{{ $device->id }}][cal_internal]" value="1" {{ $device->d('inv_cal_internal') ? 'checked' : '' }}></td>
                            <td class="px-1 py-1.5 text-center"><input type="checkbox" name="dev[{{ $device->id }}][cal_external]" value="1" {{ $device->d('inv_cal_external') ? 'checked' : '' }}></td>
                            <td class="px-1 py-1.5"><input type="text" name="dev[{{ $device->id }}][cal_date]" value="{{ $device->d('inv_cal_date') }}" placeholder="—" class="w-24 border border-slate-200 rounded px-2 py-1 text-xs"></td>
                            @foreach ($condCols as $key => $label)
                                <td class="px-1 py-1.5 text-center">
                                    <select name="dev[{{ $device->id }}][cond][{{ $key }}]" class="border border-slate-200 rounded px-1 py-1 text-xs">
                                        @foreach (['' => '—', '✓' => '✓', '✗' => '✗'] as $ov => $ol)
                                            <option value="{{ $ov }}" {{ (string) $device->d('inv_cond_' . $key) === $ov ? 'selected' : '' }}>{{ $ol }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            @endforeach
                            <td class="px-1 py-1.5"><input type="text" name="dev[{{ $device->id }}][responsible]" value="{{ $device->d('inv_responsible') }}" class="w-28 border border-slate-200 rounded px-2 py-1 text-xs"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- Signatures -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 mb-4">
            <h3 class="font-bold text-slate-800 mb-3">خانات التوقيع (المسمى / الرتبة / الاسم)</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @for ($i = 0; $i < 3; $i++)
                    @php $s = $sigs[$i] ?? []; @endphp
                    <div class="border border-slate-200 rounded-lg p-3 space-y-2">
                        <input type="text" name="signatures[{{ $i }}][title]" value="{{ $s['title'] ?? '' }}" placeholder="{{ $defaultSigs[$i]['title'] }}" class="w-full border border-slate-300 rounded px-2 py-1.5 text-sm">
                        <input type="text" name="signatures[{{ $i }}][rank]"  value="{{ $s['rank']  ?? '' }}" placeholder="{{ $defaultSigs[$i]['rank'] }}"  class="w-full border border-slate-300 rounded px-2 py-1.5 text-sm">
                        <input type="text" name="signatures[{{ $i }}][name]"  value="{{ $s['name']  ?? '' }}" placeholder="{{ $defaultSigs[$i]['name'] }}"  class="w-full border border-slate-300 rounded px-2 py-1.5 text-sm font-semibold">
                    </div>
                @endfor
            </div>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <button type="submit" name="action" value="save" class="bg-slate-700 hover:bg-slate-800 text-white px-5 py-2.5 rounded-lg text-sm font-semibold shadow">حفظ التعديلات فقط</button>
            <button type="submit" name="action" value="save_print" formtarget="_blank" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold shadow">حفظ وطباعة PDF</button>
        </div>
    </form>

</div>

</body>
</html>
