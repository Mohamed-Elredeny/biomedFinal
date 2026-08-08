<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>نموذج معايرة 3 — متابعة أداء صيانة/معايرة</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-7xl mx-auto px-4 py-8">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2 py-1 rounded">1027/3</span>
                <h1 class="text-2xl font-extrabold text-slate-900">سجل متابعة أداء صيانة / معايرة</h1>
            </div>
            <p class="text-slate-500 text-sm">عبّي بيانات مقدمي الخدمة والتواريخ المتغيرة ثم اطبع</p>
        </div>
        <a href="{{ route('calibration-forms.index') }}" class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            رجوع
        </a>
    </div>

    @if (session('success'))
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">
            ✓ {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm">
            @foreach ($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('calibration-forms.form3-save') }}" target="_blank">
        @csrf

        <!-- Approver block + document date (shared across all calibration forms) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-4">
            <div class="bg-gradient-to-l from-sky-50 to-white px-5 py-3 border-b border-slate-200">
                <h3 class="font-bold text-slate-800">خانة الاعتماد والتاريخ <span class="text-slate-400 font-normal text-xs">(تظهر في كل نماذج المعايرة)</span></h3>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">التاريخ (الوثيقة)</label>
                    <input type="text" name="doc[calibration_doc_date]" value="{{ optional($project)->calibration_doc_date }}"
                           placeholder="1448/01/21هـ"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">مسمى المعتمِد</label>
                    <input type="text" name="doc[director_title]" value="{{ optional($project)->director_title }}"
                           placeholder="مدير إدارة المختبرات الجنائية"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">الرتبة</label>
                    <input type="text" name="doc[director_rank]" value="{{ optional($project)->director_rank }}"
                           placeholder="عميد /"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">اسم المعتمِد</label>
                    <input type="text" name="doc[director_name]" value="{{ optional($project)->director_name }}"
                           placeholder="عبيد بن غازي الأسعدي"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
                </div>
            </div>
        </div>

        <div id="providers-container" class="space-y-4 mb-4">
            @php
                // Pre-load existing groups so the admin can edit or delete; if no data,
                // start with one empty block so they can fill it from scratch.
                $blocks = $groups->count() > 0
                    ? $groups->map(fn($rows, $name) => ['name' => $name, 'phone' => $rows->pluck('provider_phone')->filter()->first(), 'rows' => $rows])
                    : collect([['name' => '', 'phone' => '', 'rows' => collect()]]);
                $blockIndex = 0;
            @endphp

            @foreach ($blocks as $block)
                @php $blockIndex++; @endphp
                <div class="provider-block bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="bg-gradient-to-l from-amber-50 to-white px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="font-bold text-slate-800">مقدم خدمة #{{ $blockIndex }}</h3>
                        <button type="button" onclick="this.closest('.provider-block').remove()"
                                class="text-red-600 hover:bg-red-50 px-2 py-1 rounded text-sm font-semibold">حذف</button>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">اسم مقدم الخدمة <span class="text-red-500">*</span></label>
                                <input type="text" name="providers[{{ $blockIndex }}][name]" value="{{ $block['name'] }}"
                                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-amber-500"
                                       placeholder="مثال: التوريدات الحديثة">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">رقم الاتصال</label>
                                <input type="text" name="providers[{{ $blockIndex }}][phone]" value="{{ $block['phone'] }}"
                                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-amber-500"
                                       placeholder="013859288">
                            </div>
                        </div>

                        <!-- Service rows -->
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
                                @php
                                    $rowsToShow = $block['rows']->count() > 0
                                        ? $block['rows']
                                        : collect([null]); // one empty row to fill
                                    $rowIndex = 0;
                                @endphp
                                @foreach ($rowsToShow as $row)
                                    @php $rowIndex++; @endphp
                                    <tr>
                                        <td><input type="date" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][record_date]"
                                                   value="{{ $row?->record_date?->format('Y-m-d') }}"
                                                   class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="text" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][service_type]"
                                                   value="{{ $row?->service_type }}" placeholder="معايرة(HPLC)"
                                                   class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="date" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][performance_date]"
                                                   value="{{ $row?->performance_date?->format('Y-m-d') }}"
                                                   class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_dealing]"
                                                   value="{{ $row?->score_dealing ?? 25 }}"
                                                   class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_quality]"
                                                   value="{{ $row?->score_quality ?? 25 }}"
                                                   class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_followup]"
                                                   value="{{ $row?->score_followup ?? 25 }}"
                                                   class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="number" min="0" max="25" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][score_commitment]"
                                                   value="{{ $row?->score_commitment ?? 25 }}"
                                                   class="w-full border-0 px-2 py-1.5 text-xs text-center focus:outline-none focus:bg-amber-50"></td>
                                        <td><input type="text" name="providers[{{ $blockIndex }}][rows][{{ $rowIndex }}][signed_by]"
                                                   value="{{ $row?->signed_by }}"
                                                   class="w-full border-0 px-2 py-1.5 text-xs focus:outline-none focus:bg-amber-50"></td>
                                        <td class="text-center"><button type="button" onclick="this.closest('tr').remove()" class="text-red-500 hover:text-red-700 text-xs">×</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <button type="button" onclick="addRow(this)"
                                class="mt-3 text-amber-700 hover:bg-amber-50 border border-dashed border-amber-300 rounded-md px-3 py-1.5 text-xs font-semibold inline-flex items-center gap-1">
                            + إضافة صف
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Add provider button -->
        <div class="mb-5">
            <button type="button" onclick="addProvider()"
                    class="bg-white hover:bg-slate-50 border-2 border-dashed border-slate-300 hover:border-amber-400 text-slate-600 hover:text-amber-700 rounded-lg px-5 py-3 text-sm font-semibold w-full inline-flex items-center justify-center gap-2">
                + إضافة مقدم خدمة جديد
            </button>
        </div>

        <!-- Actions -->
        <div class="flex items-center gap-3 flex-wrap">
            <button type="submit" name="action" value="save"
                    class="bg-slate-700 hover:bg-slate-800 text-white px-5 py-2.5 rounded-lg text-sm font-semibold inline-flex items-center gap-2 shadow">
                حفظ التعديلات فقط
            </button>
            <button type="submit" name="action" value="save_print" formtarget="_blank"
                    class="bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold inline-flex items-center gap-2 shadow">
                حفظ وطباعة PDF
            </button>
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
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">اسم مقدم الخدمة <span class="text-red-500">*</span></label>
                    <input type="text" name="providers[${providerCounter}][name]" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">رقم الاتصال</label>
                    <input type="text" name="providers[${providerCounter}][phone]" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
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
    addRow(document.querySelector(`[data-provider="${providerCounter}"]`).parentElement.parentElement.parentElement.querySelector('button[onclick="addRow(this)"]'));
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
