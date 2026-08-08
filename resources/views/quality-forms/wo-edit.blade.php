<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $template === '1011-1' ? 'طلب إصلاح' : 'تقرير فني' }} — WO #{{ $workorder->id }}</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>body { font-family: 'Cairo', 'Segoe UI', sans-serif; }</style>
</head>

<body class="bg-slate-100 min-h-screen">

@php
    $equip     = $workorder->equipment;
    $equipName = optional(optional($equip)->equipname)->name_en ?? optional($equip)->model;
    $badge     = $template === '1011-1' ? '1011/1' : '1011/2';
    $heading   = $template === '1011-1' ? 'نموذج طلب إصلاح' : 'نموذج تقرير فني';
    $inputCls  = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400';
@endphp

<div class="max-w-3xl mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-sky-100 text-sky-800 text-xs font-bold px-2 py-1 rounded">{{ $badge }}</span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ $heading }}</h1>
            </div>
            <p class="text-slate-500 text-sm">
                WO <span class="font-semibold text-slate-700">#{{ $workorder->id }}</span>
                · {{ optional($equip)->code }} {{ $equipName ? '— ' . $equipName : '' }}
                · {{ $section }}
            </p>
        </div>
        <a href="{{ route('quality-forms.show', $form) }}"
           class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
            {{ __('Back') }} &rarr;
        </a>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg mb-4 text-sm font-medium">
            ✓ {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('quality-forms.wo-save', [$form, $workorder]) }}">
        @csrf

        @if ($template === '1011-1')
            {{-- ───────────── 1011-1 — Equipment Maintenance Request ───────────── --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">نوع العطل</label>
                    <textarea name="fault" rows="2" class="{{ $inputCls }}">{{ $data['fault'] }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="in_lab" value="1" @checked($data['in_lab']) class="w-4 h-4"> الصيانة داخل المختبر
                    </label>
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="out_lab" value="1" @checked($data['out_lab']) class="w-4 h-4"> الصيانة خارج المختبر
                    </label>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">تشخيص شركة الصيانة</label>
                    <textarea name="company_diagnosis" rows="3" class="{{ $inputCls }}">{{ $data['company_diagnosis'] }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">هل يحتاج قطع منفصلة لتشخيص شركة الصيانة</label>
                        <select name="needs_parts" class="{{ $inputCls }}">
                            <option value="no"         @selected($data['needs_parts'] === 'no')>لا</option>
                            <option value="yes"        @selected($data['needs_parts'] === 'yes')>نعم</option>
                            <option value="consumable" @selected($data['needs_parts'] === 'consumable')>استهلاك</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">اسم مهندس الصيانة</label>
                        <input type="text" name="engineer_name" value="{{ $data['engineer_name'] }}" class="{{ $inputCls }}">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">طالب الإصلاح</label>
                        <input type="text" name="requester_name" value="{{ $data['requester_name'] }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">تاريخ طالب الإصلاح</label>
                        <input type="text" name="requester_date" value="{{ $data['requester_date'] }}" placeholder="YYYY-MM-DD" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">مدير الشعبة</label>
                        <input type="text" name="manager_name" value="{{ $data['manager_name'] }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">تاريخ مدير الشعبة</label>
                        <input type="text" name="manager_date" value="{{ $data['manager_date'] }}" placeholder="YYYY-MM-DD" class="{{ $inputCls }}">
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100 space-y-4">
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="repaired" value="1" @checked($data['repaired']) class="w-4 h-4"> تم الإصلاح والاستلام
                    </label>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">لم يتم الإصلاح للأسباب التالية</label>
                        <input type="text" name="not_repaired" value="{{ $data['not_repaired'] }}" class="{{ $inputCls }}">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">اسم طالب الإصلاح (الاستلام)</label>
                            <input type="text" name="closure_name" value="{{ $data['closure_name'] }}" class="{{ $inputCls }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">تاريخ الاستلام</label>
                            <input type="text" name="closure_date" value="{{ $data['closure_date'] }}" placeholder="YYYY-MM-DD" class="{{ $inputCls }}">
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- ───────────── 1011-2 — Report Maintenance Request (تقرير فني) ───────────── --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
                <div class="grid grid-cols-2 gap-4">
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="in_lab" value="1" @checked($data['in_lab']) class="w-4 h-4"> الصيانة داخل المختبر
                    </label>
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="out_lab" value="1" @checked($data['out_lab']) class="w-4 h-4"> الصيانة خارج المختبر
                    </label>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">تشخيص العطل</label>
                    <textarea name="fault_diagnosis" rows="3" class="{{ $inputCls }}">{{ $data['fault_diagnosis'] }}</textarea>
                </div>

                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">هل يتطلب توفير قطع غيار</label>
                        <select name="needs_parts" class="{{ $inputCls }}">
                            <option value="no"  @selected($data['needs_parts'] === 'no')>لا</option>
                            <option value="yes" @selected($data['needs_parts'] === 'yes')>نعم</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">نوع القطعة المطلوبة</label>
                        <select name="part_type" class="{{ $inputCls }}">
                            <option value="spare"      @selected($data['part_type'] === 'spare')>قطعة غيار</option>
                            <option value="consumable" @selected($data['part_type'] === 'consumable')>قطعة استهلاكية</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">اسم مهندس الصيانة</label>
                        <input type="text" name="engineer_name" value="{{ $data['engineer_name'] }}" class="{{ $inputCls }}">
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">يتطلب تأمين قطع الغيار التالية (إذا تطلب الأمر)</label>
                    <table class="w-full text-sm border border-slate-200">
                        <thead class="bg-slate-50 text-slate-600 text-xs">
                            <tr>
                                <th class="px-2 py-2 w-8">#</th>
                                <th class="px-2 py-2 text-right">اسم القطعة المطلوبة</th>
                                <th class="px-2 py-2 w-20">الكمية</th>
                                <th class="px-2 py-2 w-28">رقم القطعة</th>
                                <th class="px-2 py-2 text-right">سبب الاستبدال</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['parts'] as $i => $row)
                                <tr class="border-t border-slate-100">
                                    <td class="px-2 py-1 text-center text-slate-400">{{ $i + 1 }}</td>
                                    <td class="px-1 py-1"><input type="text" name="parts[{{ $i }}][name]" value="{{ $row['name'] }}" class="w-full border border-slate-200 rounded px-2 py-1.5 text-sm"></td>
                                    <td class="px-1 py-1"><input type="text" name="parts[{{ $i }}][qty]" value="{{ $row['qty'] }}" class="w-full border border-slate-200 rounded px-2 py-1.5 text-sm text-center"></td>
                                    <td class="px-1 py-1"><input type="text" name="parts[{{ $i }}][part_no]" value="{{ $row['part_no'] }}" class="w-full border border-slate-200 rounded px-2 py-1.5 text-sm"></td>
                                    <td class="px-1 py-1"><input type="text" name="parts[{{ $i }}][reason]" value="{{ $row['reason'] }}" class="w-full border border-slate-200 rounded px-2 py-1.5 text-sm"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">حالة الجهاز بعد تغيير قطعة الغيار</label>
                        <select name="device_status" class="{{ $inputCls }}">
                            <option value="works"       @selected($data['device_status'] === 'works')>يعمل وفق المواصفات التشغيلية</option>
                            <option value="not_working" @selected($data['device_status'] === 'not_working')>لا يعمل</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">تم إجراء اختبار التحقق من الأداء</label>
                        <select name="verification_done" class="{{ $inputCls }}">
                            <option value="yes" @selected($data['verification_done'] === 'yes')>نعم</option>
                            <option value="no"  @selected($data['verification_done'] === 'no')>لا</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">نوع اختبار التحقق (Verification Test)</label>
                        <input type="text" name="verification_type" value="{{ $data['verification_type'] }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">يعتمد مدير قسم الصيانة</label>
                        <input type="text" name="approver_name" value="{{ $data['approver_name'] }}" placeholder="ملازم زياد بن يحيى البيزيدي" class="{{ $inputCls }}">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">ملاحظات فنية وتوصيات (إن وجدت)</label>
                    <textarea name="notes" rows="3" class="{{ $inputCls }}">{{ $data['notes'] }}</textarea>
                </div>
            </div>
        @endif

        <div class="flex items-center gap-3 mt-5">
            <button type="submit" name="action" value="save"
                    class="bg-sky-600 hover:bg-sky-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold">
                {{ __('Save') }}
            </button>
            <button type="submit" name="action" value="save_print" formtarget="_blank"
                    class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-5 py-2.5 rounded-lg text-sm font-semibold">
                {{ __('Save & Print') }}
            </button>
        </div>
    </form>

</div>

</body>
</html>
