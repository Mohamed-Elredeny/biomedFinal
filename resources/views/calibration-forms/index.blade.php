<!doctype html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <title>نماذج المعايرة</title>
    <script src="/js/tailwind-play-3.4.17.js"></script>
    <link href="/fonts/cairo/cairo.css" rel="stylesheet">
    <style>
        body { font-family: 'Cairo', 'Segoe UI', sans-serif; }
        .form-card { transition: all .2s ease; }
        .form-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(30, 58, 95, .12); }
    </style>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="max-w-6xl mx-auto px-4 py-8">

    <!-- Header bar -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900">نماذج المعايرة</h1>
            <p class="text-slate-500 text-sm mt-1">طباعة وتعديل النماذج الرسمية (1027/1، 1027/2، 1027/3) — للأدمن فقط</p>
        </div>
        <a href="/nova/dashboards/main" class="bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            العودة للوحة التحكم
        </a>
    </div>

    <!-- Form 1 card -->
    <div class="form-card bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-5">
        <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-l from-blue-50 to-white">
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-blue-100 text-blue-800 text-xs font-bold px-2 py-1 rounded">1027/1</span>
                <h2 class="text-xl font-bold text-slate-900">نموذج 1 — حصر أجهزة القياس والاختبار</h2>
            </div>
            <p class="text-slate-500 text-sm">قالب للطباعة الورقية للتعبئة اليدوية، يحتوي على 5 شعب مختلفة</p>
        </div>
        <div class="px-6 py-4 flex items-center gap-2 flex-wrap">
            <a href="{{ route('calibration-forms.form1') }}" target="_blank"
               class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold inline-flex items-center gap-2 shadow">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                طباعة نموذج 1
            </a>
        </div>
    </div>

    <!-- Form 2 card -->
    <div class="form-card bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-5">
        <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-l from-emerald-50 to-white">
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2 py-1 rounded">1027/2</span>
                <h2 class="text-xl font-bold text-slate-900">نموذج 2 — سجل ضباط الاتصال للأجهزة</h2>
            </div>
            <p class="text-slate-500 text-sm">اختر الشعبة، عدّل بيانات ضابط الاتصال ورقمه + تاريخ الرصد، ثم اطبع — كل ذلك من نفس الشاشة</p>
        </div>
        <div class="px-6 py-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($specialties as $key => $label)
                    <a href="{{ route('calibration-forms.form2-edit', $key) }}"
                       class="block bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 hover:border-emerald-400 text-slate-800 rounded-lg px-4 py-3 transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $label }}</div>
                                <div class="text-xs text-slate-500 mt-1">شعبة {{ $label }}</div>
                            </div>
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5l-7 7 7 7M4 12h16"/></svg>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Form 3 card -->
    <div class="form-card bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-5">
        <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-l from-amber-50 to-white">
            <div class="flex items-center gap-3 mb-1">
                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2 py-1 rounded">1027/3</span>
                <h2 class="text-xl font-bold text-slate-900">نموذج 3 — سجل متابعة أداء صيانة/معايرة</h2>
            </div>
            <p class="text-slate-500 text-sm">يحتوي على بيانات قابلة للتعديل: اسم مقدم الخدمة، رقم الاتصال، التواريخ ودرجات التقييم</p>
        </div>
        <div class="px-6 py-4 flex items-center gap-2 flex-wrap">
            <a href="{{ route('calibration-forms.form3-edit') }}"
               class="bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold inline-flex items-center gap-2 shadow">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                تعديل وطباعة نموذج 3
            </a>
            <a href="/nova/resources/service-provider-evaluations"
               class="bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 px-5 py-2.5 rounded-lg text-sm font-semibold inline-flex items-center gap-2">
                إدارة جميع التقييمات (Nova)
            </a>
        </div>
    </div>

</div>

</body>
</html>
