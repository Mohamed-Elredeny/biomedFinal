<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>تعديل سجل أداء مقدمي الخدمة (1027/3) — {{ $form->form_no }}</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-7xl mx-auto px-4 py-8">

    @php
        $approver = $d['approver'] ?? [];
        $blocks = collect($d['providers'] ?? []);
        if ($blocks->isEmpty()) {
            $blocks = collect([['name' => '', 'phone' => '', 'recommendation' => '', 'rows' => []]]);
        }
        $blockIndex = 0;
    @endphp

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2 py-1 rounded">1027/3</span>
                <h1 class="text-2xl font-extrabold text-slate-900">سجل متابعة أداء صيانة / معايرة</h1>
            </div>
            <p class="text-slate-500 text-sm">{{ $form->form_no }} · عبّي بيانات مقدمي الخدمة والتواريخ ودرجات التقييم ثم اطبع</p>
        </div>
        <a href="{{ route('quality-forms.show', $form) }}" class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold">&larr; رجوع</a>
    </div>

    @if (session('success'))
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">✓ {{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('quality-forms.collective-save', $form) }}">
        @csrf

        <!-- Approver block + document date -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-4">
            <div class="bg-gradient-to-l from-sky-50 to-white px-5 py-3 border-b border-slate-200">
                <h3 class="font-bold text-slate-800">خانة الاعتماد والتاريخ</h3>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">التاريخ (الوثيقة)</label>
                    <input type="text" name="doc_date" value="{{ $d['doc_date'] ?? '' }}" placeholder="1448/01/21هـ" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">مسمى المعتمِد</label>
                    <input type="text" name="approver[title]" value="{{ $approver['title'] ?? '' }}" placeholder="مدير إدارة المختبرات الجنائية" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">الرتبة</label>
                    <input type="text" name="approver[rank]" value="{{ $approver['rank'] ?? '' }}" placeholder="عميد /" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">اسم المعتمِد</label>
                    <input type="text" name="approver[name]" value="{{ $approver['name'] ?? '' }}" placeholder="عبيد بن غازي الأسعدي" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div id="providers-container" class="space-y-4 mb-4">
            @foreach ($blocks as $block)
                @php $blockIndex++; $rows = collect($block['rows'] ?? []); if ($rows->isEmpty()) { $rows = collect([null]); } $rowIndex = 0; @endphp
                <div class="provider-block bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="bg-gradient-to-l from-amber-50 to-white px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="font-bold text-slate-800">مقدم خدمة #{{ $blockIndex }}</h3>
                        <button type="button" onclick="this.closest('.provider-block').remove()" class="text-red-600 hover:bg-red-50 px-2 py-1 rounded text-sm font-semibold">حذف</button>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">اسم مقدم الخدمة <span class="text-red-500">*</span></label>
                                <input type="text" name="providers[{{ $blockIndex }}][name]" value="{{ $block['name'] ?? '' }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="مثال: التوريدات الحديثة">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">رقم الاتصال</label>
                                <input type="text" name="providers[{{ $blockIndex }}][phone]" value="{{ $block['phone'] ?? '' }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="013859288">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">يرفع بالتوصية له</label>
                                <input type="text" name="providers[{{ $blockIndex }}][recommendation]" value="{{ $block['recommendation'] ?? '' }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="اختياري">
                            </div>
                        </div>

                        <table class="w-full text-xs border border-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-2 py-2 text-right font-semibold text-slate-700">التاريخ</th>
                                    <th class="px-2 py-2 text-right font-semibold text-slate-700">نوع الخدمة</th>
                                    <th class="px-2 py-2 text-right font-semibold text-slate-700">تاريخ الأداء</th>
                                    <th class="px-2 py-2 text-center font-semibold text-slate-700">التعامل</th>
                                    <th class="px-2 py-2 text-center font-semibold text-slate-700">الجودة</th>
                                    <th class="px-2 py-2 text-center font-semibold text-slate-700">المتابعة</th>
                                    <th class="px-2 py-2 text-center font-semibold text-slate-700">الالتزام</th>
                                    <th class="px-2 py-2 text-right font-semibold text-slate-700">الاسم/التوقيع</th>
                                    <th class="px-2 py-2 w-12"></th>
                                </tr>
                            </thead>
                            <tbody class="service-rows divide-y divide-slate-100">
                                @foreach ($rows as $row)
                                    @php $rowIndex++; $r = is_array($row) ? $row : []; @endphp
                                    <tr>
                                        <td><input type="date" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][record_date]" value="{{ $r['record_date'] ?? '' }}" class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="text" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][service_type]" value="{{ $r['service_type'] ?? '' }}" placeholder="معايرة(HPLC)" class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="date" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][performance_date]" value="{{ $r['performance_date'] ?? '' }}" class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_dealing]" value="{{ $r['score_dealing'] ?? 25 }}" class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_quality]" value="{{ $r['score_quality'] ?? 25 }}" class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_followup]" value="{{ $r['score_followup'] ?? 25 }}" class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_commitment]" value="{{ $r['score_commitment'] ?? 25 }}" class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="text" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][signed_by]" value="{{ $r['signed_by'] ?? '' }}" class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td class="text-center"><button type="button" onclick="this.closest('tr').remove()" class="text-red-500 hover:text-red-700 text-xs">×</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <button type="button" onclick="addRow(this)" class="mt-3 text-amber-700 hover:bg-amber-50 border border-dashed border-amber-300 rounded-md px-3 py-1.5 text-xs font-semibold inline-flex items-center gap-1">+ إضافة صف</button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mb-5">
            <button type="button" onclick="addProvider()" class="bg-white hover:bg-slate-50 border-2 border-dashed border-slate-300 hover:border-amber-400 text-slate-600 hover:text-amber-700 rounded-lg px-5 py-3 text-sm font-semibold w-full inline-flex items-center justify-center gap-2">+ إضافة مقدم خدمة جديد</button>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <button type="submit" name="action" value="save" class="bg-slate-700 hover:bg-slate-800 text-white px-5 py-2.5 rounded-lg text-sm font-semibold shadow">حفظ التعديلات فقط</button>
            <button type="submit" name="action" value="save_print" formtarget="_blank" class="bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold shadow">حفظ وطباعة PDF</button>
        </div>
    </form>

</div>

<script>
let providerCounter = {{ $blockIndex ?? 0 }};

function addProvider() {
    providerCounter++;
    const html = `
    <div class="provider-block bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-l from-amber-50 to-white px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-slate-800">مقدم خدمة جديد</h3>
            <button type="button" onclick="this.closest('.provider-block').remove()" class="text-red-600 hover:bg-red-50 px-2 py-1 rounded text-sm font-semibold">حذف</button>
        </div>
        <div class="p-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">اسم مقدم الخدمة <span class="text-red-500">*</span></label>
                    <input type="text" name="providers[${providerCounter}][name]" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">رقم الاتصال</label>
                    <input type="text" name="providers[${providerCounter}][phone]" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">يرفع بالتوصية له</label>
                    <input type="text" name="providers[${providerCounter}][recommendation]" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>
            <table class="w-full text-xs border border-slate-200">
                <thead class="bg-slate-50"><tr>
                    <th class="px-2 py-2 text-right">التاريخ</th><th class="px-2 py-2 text-right">نوع الخدمة</th>
                    <th class="px-2 py-2 text-right">تاريخ الأداء</th><th class="px-2 py-2 text-center">التعامل</th>
                    <th class="px-2 py-2 text-center">الجودة</th><th class="px-2 py-2 text-center">المتابعة</th>
                    <th class="px-2 py-2 text-center">الالتزام</th><th class="px-2 py-2 text-right">الاسم/التوقيع</th>
                    <th class="w-12"></th>
                </tr></thead>
                <tbody class="service-rows divide-y divide-slate-100" data-provider="${providerCounter}">
                </tbody>
            </table>
            <button type="button" onclick="addRow(this)" class="mt-3 text-amber-700 hover:bg-amber-50 border border-dashed border-amber-300 rounded-md px-3 py-1.5 text-xs font-semibold">+ إضافة صف</button>
        </div>
    </div>`;
    document.getElementById('providers-container').insertAdjacentHTML('beforeend', html);
    const block = document.getElementById('providers-container').lastElementChild;
    addRow(block.querySelector('button[onclick="addRow(this)"]'));
}

function addRow(btn) {
    const tbody = btn.closest('.provider-block').querySelector('.service-rows');
    const providerIdx = btn.closest('.provider-block').querySelector('input[name^="providers["]').name.match(/\[(\d+)\]/)[1];
    const rowIdx = tbody.children.length + 1;
    const html = `
    <tr>
        <td><input type="date" name="providers[${providerIdx}][rows][${rowIdx}][record_date]" class="w-full border-0 px-2 py-1.5 text-xs"></td>
        <td><input type="text" name="providers[${providerIdx}][rows][${rowIdx}][service_type]" placeholder="معايرة(HPLC)" class="w-full border-0 px-2 py-1.5 text-xs"></td>
        <td><input type="date" name="providers[${providerIdx}][rows][${rowIdx}][performance_date]" class="w-full border-0 px-2 py-1.5 text-xs"></td>
        <td><input type="number" min="0" max="25" name="providers[${providerIdx}][rows][${rowIdx}][score_dealing]" value="25" class="w-full border-0 px-2 py-1.5 text-xs text-center"></td>
        <td><input type="number" min="0" max="25" name="providers[${providerIdx}][rows][${rowIdx}][score_quality]" value="25" class="w-full border-0 px-2 py-1.5 text-xs text-center"></td>
        <td><input type="number" min="0" max="25" name="providers[${providerIdx}][rows][${rowIdx}][score_followup]" value="25" class="w-full border-0 px-2 py-1.5 text-xs text-center"></td>
        <td><input type="number" min="0" max="25" name="providers[${providerIdx}][rows][${rowIdx}][score_commitment]" value="25" class="w-full border-0 px-2 py-1.5 text-xs text-center"></td>
        <td><input type="text" name="providers[${providerIdx}][rows][${rowIdx}][signed_by]" class="w-full border-0 px-2 py-1.5 text-xs"></td>
        <td class="text-center"><button type="button" onclick="this.closest('tr').remove()" class="text-red-500 text-xs">×</button></td>
    </tr>`;
    tbody.insertAdjacentHTML('beforeend', html);
}
</script>

</body>
</html>
