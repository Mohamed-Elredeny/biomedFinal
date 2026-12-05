@php
    $siteName = fn($s) => $s->name_ar ?: $s->name_en ?: ('Site #' . $s->id);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>مركز التقارير</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --brand: #1e40af; --ink: #1f2937; --muted: #64748b; --line: #e5e7eb; --soft: #f8fafc; }
        html, body { background: transparent; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color: var(--ink); padding: 22px; }
        .wrap { max-width: 1040px; margin: 0 auto; }

        .page-head { margin-bottom: 18px; }
        .page-head h1 { font-size: 20px; font-weight: 800; color: var(--ink); display: flex; align-items: center; gap: 8px; }
        .page-head p { font-size: 13px; color: var(--muted); margin-top: 3px; }

        .tabs { display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px; margin-bottom: 20px; }
        .tab { border: 2px solid var(--line); background: #fff; border-radius: 12px; padding: 15px 12px; text-align: center; cursor: pointer; transition: all .18s; user-select: none; }
        .tab:hover { border-color: #93c5fd; }
        .tab.active { border-color: var(--brand); background: #eff6ff; box-shadow: 0 6px 18px rgba(30,64,175,.16); }
        .tab .ico { font-size: 24px; display: block; margin-bottom: 7px; }
        .tab .lbl { font-weight: 700; font-size: 14px; color: var(--ink); }
        .tab .sub { font-size: 11px; color: var(--muted); margin-top: 2px; }

        .panel { border: 1px solid var(--line); border-radius: 14px; padding: 22px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
        .panel-title { font-size: 15px; font-weight: 700; color: var(--brand); margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }

        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .field { display: flex; flex-direction: column; }
        .field.full { grid-column: 1 / -1; }
        label { font-weight: 700; font-size: 13px; margin-bottom: 7px; color: #334155; }
        select, input[type="date"] { width: 100%; padding: 11px 12px; border: 2px solid var(--line); border-radius: 9px; font-size: 14px; font-family: inherit; background: #fff; transition: border-color .2s; }
        select:focus, input:focus { border-color: var(--brand); outline: none; }

        .quick-dates { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 6px; }
        .chip { padding: 7px 14px; border: 1px solid var(--brand); background: #fff; color: var(--brand); border-radius: 20px; cursor: pointer; font-size: 12px; font-weight: 600; transition: all .2s; }
        .chip:hover, .chip.active { background: var(--brand); color: #fff; }

        .hidden { display: none !important; }

        .quick-reports { margin-top: 20px; }
        .quick-reports .panel-title { color: #b45309; }
        .qr-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .qr { border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; cursor: pointer; display: flex; align-items: center; gap: 12px; transition: all .18s; background: var(--soft); }
        .qr:hover { border-color: #f59e0b; background: #fffbeb; transform: translateY(-2px); }
        .qr .qr-ico { font-size: 22px; }
        .qr .qr-txt b { display: block; font-size: 13px; color: var(--ink); }
        .qr .qr-txt span { font-size: 11px; color: var(--muted); }

        .actions { display: flex; gap: 12px; margin-top: 22px; }
        .btn { flex: 1; padding: 15px; border: none; border-radius: 11px; font-size: 16px; font-weight: 700; cursor: pointer; transition: all .2s; font-family: inherit; }
        .btn-primary { background: var(--brand); color: #fff; }
        .btn-primary:hover { background: #1733a0; box-shadow: 0 8px 20px rgba(30,64,175,.3); }

        .note { font-size: 12px; color: var(--muted); margin-top: 13px; text-align: center; }

        @media (max-width: 760px) {
            .tabs { grid-template-columns: repeat(2, 1fr); }
            .grid { grid-template-columns: 1fr; }
            .qr-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>
    <div class="wrap">
        <div class="page-head">
            <h1>📊 مركز التقارير <span style="font-weight:500;color:var(--muted);font-size:14px;">Reports Center</span></h1>
            <p>اختر نوع التقرير والفلاتر المطلوبة ثم اعرض التقرير بصيغة PDF</p>
        </div>

        {{-- Report type selector --}}
        <div class="tabs">
            <div class="tab active" data-report="workorders" onclick="selectReport(this)">
                <span class="ico">🧾</span><span class="lbl">أوامر العمل</span><div class="sub">Work Orders</div>
            </div>
            <div class="tab" data-report="ppm" onclick="selectReport(this)">
                <span class="ico">🛠️</span><span class="lbl">الصيانة الوقائية</span><div class="sub">PPM</div>
            </div>
            <div class="tab" data-report="equipment" onclick="selectReport(this)">
                <span class="ico">🩺</span><span class="lbl">الأجهزة</span><div class="sub">Equipment</div>
            </div>
            <div class="tab" data-report="consumables" onclick="selectReport(this)">
                <span class="ico">🧪</span><span class="lbl">المستهلكات</span><div class="sub">Consumables</div>
            </div>
            <div class="tab" data-report="consumption" onclick="selectReport(this)">
                <span class="ico">⛽</span><span class="lbl">الاستهلاك</span><div class="sub">Consumption</div>
            </div>
            <div class="tab" data-report="inventory" onclick="selectReport(this)">
                <span class="ico">📦</span><span class="lbl">المخزون</span><div class="sub">Inventory</div>
            </div>
            <div class="tab" data-report="engineers" onclick="selectReport(this)">
                <span class="ico">👷</span><span class="lbl">أداء المهندسين</span><div class="sub">Engineers</div>
            </div>
        </div>

        {{-- Filter panel --}}
        <div class="panel">
            <div class="panel-title">⚙️ خيارات الفلترة <span style="font-weight:400;color:var(--muted);font-size:12px;">/ Filters</span></div>

            <div class="grid">
                <div class="field full" data-filter="date">
                    <label>الفترة الزمنية / Period</label>
                    <div class="quick-dates">
                        <span class="chip" onclick="setQuick('today', this)">اليوم</span>
                        <span class="chip" onclick="setQuick('week', this)">هذا الأسبوع</span>
                        <span class="chip active" onclick="setQuick('month', this)">هذا الشهر</span>
                        <span class="chip" onclick="setQuick('year', this)">هذه السنة</span>
                    </div>
                </div>
                <div class="field" data-filter="date">
                    <label for="from">من تاريخ / From</label>
                    <input type="date" id="from" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                </div>
                <div class="field" data-filter="date">
                    <label for="to">إلى تاريخ / To</label>
                    <input type="date" id="to" value="{{ now()->endOfMonth()->format('Y-m-d') }}">
                </div>

                <div class="field" data-filter="zone">
                    <label for="site_id">المنطقة / Zone</label>
                    <select id="site_id">
                        <option value="">كل المناطق / All zones</option>
                        @foreach($sites as $s)
                            <option value="{{ $s->id }}">{{ $siteName($s) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field" data-filter="wo_type">
                    <label for="wo_type">نوع أمر العمل / Type</label>
                    <select id="wo_type">
                        <option value="all">الكل / All types</option>
                        <option value="Corrective">إصلاح / Corrective</option>
                        <option value="Supply">مستهلكات / Supply</option>
                        <option value="Services">خدمات / Services</option>
                        <option value="PPM">صيانة وقائية / PPM</option>
                    </select>
                </div>

                <div class="field hidden" data-filter="cat">
                    <label for="cat">الفئة / Category</label>
                    <select id="cat">
                        <option value="all">الكل / All categories</option>
                        <option value="gas">الغازات / Gas</option>
                        <option value="ink">الأحبار / Ink</option>
                        <option value="consumable">المستهلكات / Consumables</option>
                        <option value="other">أخرى / Other</option>
                    </select>
                </div>

                <div class="field hidden" data-filter="inv_view">
                    <label for="inv_view">عرض / Show</label>
                    <select id="inv_view">
                        <option value="all">كل الأصناف / All items</option>
                        <option value="low">المنخفضة فقط / Low stock</option>
                        <option value="out">غير المتوفرة فقط / Out of stock</option>
                        <option value="stagnant">الراكدة فقط / No movement</option>
                    </select>
                </div>

                <div class="field hidden" data-filter="ppm_status">
                    <label for="ppm_status">حالة الصيانة / PPM status</label>
                    <select id="ppm_status">
                        <option value="all">الكل / All</option>
                        <option value="pending">قيد الانتظار / Pending</option>
                        <option value="confirmed">مؤكدة / Confirmed</option>
                        <option value="issue">بها ملاحظة / Issue</option>
                    </select>
                </div>

                <div class="field" data-filter="status">
                    <label for="status">الحالة / Status</label>
                    <select id="status">
                        <option value="all">الكل / All</option>
                        <option value="open">مفتوحة / Open</option>
                        <option value="closed">مغلقة / Closed</option>
                        <option value="delayed">متأخرة / Delayed</option>
                        <option value="urgent">عاجلة / Urgent</option>
                    </select>
                </div>

                <div class="field" data-filter="priority">
                    <label for="priority">الأولوية / Priority</label>
                    <select id="priority">
                        <option value="all">الكل / All</option>
                        <option value="Urgent">عاجل / Urgent</option>
                        <option value="Normal">عادي / Normal</option>
                    </select>
                </div>

                <div class="field hidden" data-filter="eq_status">
                    <label for="eq_status">حالة الجهاز / Equipment status</label>
                    <select id="eq_status">
                        <option value="">الكل / All</option>
                        <option value="working">يعمل / Working</option>
                    </select>
                </div>

                <div class="field hidden" data-filter="warranty">
                    <label for="warranty">الضمان / Warranty</label>
                    <select id="warranty">
                        <option value="">الكل / All</option>
                        <option value="1">تحت الضمان فقط / Under warranty only</option>
                    </select>
                </div>
            </div>

            <div class="actions">
                <button type="button" class="btn btn-primary" onclick="generate()">📄 عرض التقرير / Generate PDF</button>
                <button type="button" class="btn btn-primary hidden" id="xlsxBtn" style="background:#15803d" onclick="openReport(buildUrl(currentReport, { format: 'xlsx' }))">📊 تصدير Excel</button>
            </div>
            <div class="note">سيُفتح التقرير في تبويب جديد بصيغة PDF · The report opens in a new tab as PDF.</div>
        </div>

        {{-- Quick one-click reports --}}
        <div class="quick-reports">
            <div class="panel">
                <div class="panel-title">⚡ تقارير سريعة <span style="font-weight:400;color:var(--muted);font-size:12px;">/ Quick reports</span></div>
                <div class="qr-grid">
                    <div class="qr" onclick="quick('urgent')">
                        <span class="qr-ico">🚨</span>
                        <span class="qr-txt"><b>أوامر العمل العاجلة</b><span>Urgent work orders (open)</span></span>
                    </div>
                    <div class="qr" onclick="quick('delayed')">
                        <span class="qr-ico">⏰</span>
                        <span class="qr-txt"><b>أوامر العمل المتأخرة</b><span>Delayed work orders (open)</span></span>
                    </div>
                    <div class="qr" onclick="quick('warranty')">
                        <span class="qr-ico">🛡️</span>
                        <span class="qr-txt"><b>أجهزة في الضمان</b><span>Equipment under warranty</span></span>
                    </div>
                    <div class="qr" onclick="openReport('{{ route('reports.completion-summary') }}')">
                        <span class="qr-ico">📈</span>
                        <span class="qr-txt"><b>ملخص إنجاز العمل</b><span>Work completion summary (claim)</span></span>
                    </div>
                </div>
                <div class="note" style="margin-top:14px;">التقارير السريعة تطبّق فلتر المنطقة المحدد أعلاه · Quick reports honor the selected zone above.</div>
            </div>
        </div>
    </div>

    <script>
        const FILTERS = {
            workorders:  ['date', 'zone', 'wo_type', 'status', 'priority'],
            ppm:         ['date', 'zone', 'ppm_status'],
            equipment:   ['zone', 'eq_status', 'warranty'],
            consumables: ['date'],
            consumption: ['date', 'zone', 'cat'],
            inventory:   ['date', 'cat', 'inv_view'],
            engineers:   ['date', 'zone'],
        };
        let currentReport = 'workorders';

        function selectReport(el) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            el.classList.add('active');
            currentReport = el.dataset.report;
            applyVisibility();
        }
        function applyVisibility() {
            const shown = FILTERS[currentReport] || [];
            document.querySelectorAll('[data-filter]').forEach(f => f.classList.toggle('hidden', !shown.includes(f.dataset.filter)));
            // Every report has an Excel twin.
            const xlsx = document.getElementById('xlsxBtn');
            if (xlsx) xlsx.classList.remove('hidden');
        }
        function setQuick(type, el) {
            document.querySelectorAll('.quick-dates .chip').forEach(c => c.classList.remove('active'));
            if (el) el.classList.add('active');
            const from = document.getElementById('from'), to = document.getElementById('to'), today = new Date();
            const iso = d => d.toISOString().split('T')[0];
            switch (type) {
                case 'today': from.value = iso(today); to.value = iso(today); break;
                case 'week': { const w = new Date(today); w.setDate(today.getDate() - 6); from.value = iso(w); to.value = iso(today); break; }
                case 'month': from.value = '{{ now()->startOfMonth()->format("Y-m-d") }}'; to.value = '{{ now()->endOfMonth()->format("Y-m-d") }}'; break;
                case 'year': from.value = '{{ now()->startOfYear()->format("Y-m-d") }}'; to.value = '{{ now()->endOfYear()->format("Y-m-d") }}'; break;
            }
        }
        function val(id) { const e = document.getElementById(id); return e ? e.value : ''; }

        function buildUrl(report, overrides = {}) {
            const site = overrides.site_id ?? val('site_id');
            const from = overrides.from ?? val('from');
            const to   = overrides.to   ?? val('to');
            const p = new URLSearchParams();
            if (report === 'workorders') {
                p.set('from', from); p.set('to', to);
                p.set('wo_type', overrides.wo_type ?? val('wo_type'));
                p.set('status',  overrides.status  ?? val('status'));
                p.set('priority', overrides.priority ?? val('priority'));
                if (site) p.set('site_id', site);
                if (overrides.format) p.set('format', overrides.format);
                return '/reports/workorders-print?' + p.toString();
            }
            if (report === 'equipment') {
                if (site) p.set('site_id', site);
                const eq = overrides.eq_status ?? val('eq_status');
                const wr = overrides.warranty ?? val('warranty');
                if (eq) p.set('status', eq);
                if (wr) p.set('warranty', wr);
                if (overrides.format) p.set('format', overrides.format);
                return '/reports/equipment?' + p.toString();
            }
            if (report === 'consumables') {
                p.set('start_date', from); p.set('end_date', to);
                if (overrides.format) p.set('format', overrides.format);
                return '/reports/consumables?' + p.toString();
            }
            if (report === 'consumption') {
                p.set('from', from); p.set('to', to);
                p.set('cat', overrides.cat ?? val('cat'));
                if (site) p.set('site_id', site);
                if (overrides.format) p.set('format', overrides.format);
                return '/reports/consumption-print?' + p.toString();
            }
            if (report === 'inventory') {
                p.set('from', from); p.set('to', to);
                p.set('cat', overrides.cat ?? val('cat'));
                p.set('view', overrides.view ?? val('inv_view'));
                if (overrides.format) p.set('format', overrides.format);
                return '/reports/inventory-print?' + p.toString();
            }
            if (report === 'ppm') {
                p.set('from', from); p.set('to', to);
                p.set('ppm_status', overrides.ppm_status ?? val('ppm_status'));
                if (site) p.set('site_id', site);
                if (overrides.format) p.set('format', overrides.format);
                return '/reports/ppm-print?' + p.toString();
            }
            if (report === 'engineers') {
                p.set('start_date', from); p.set('end_date', to);
                if (site) p.set('site_id', site);
                if (overrides.format) p.set('format', overrides.format);
                return '/reports/engineers?' + p.toString();
            }
        }
        // Open in the TOP window's new tab (escape the iframe).
        function openReport(url) { (window.top || window).open(url, '_blank'); }
        function generate() { openReport(buildUrl(currentReport)); }
        function quick(kind) {
            if (kind === 'urgent') {
                openReport(buildUrl('workorders', { status: 'urgent', wo_type: 'all', priority: 'all',
                    from: '{{ now()->startOfYear()->format("Y-m-d") }}', to: '{{ now()->endOfYear()->format("Y-m-d") }}' }));
            } else if (kind === 'delayed') {
                openReport(buildUrl('workorders', { status: 'delayed', wo_type: 'all', priority: 'all',
                    from: '{{ now()->startOfYear()->format("Y-m-d") }}', to: '{{ now()->endOfYear()->format("Y-m-d") }}' }));
            } else if (kind === 'warranty') {
                openReport(buildUrl('equipment', { warranty: '1', eq_status: '' }));
            }
        }
        applyVisibility();
    </script>
</body>

</html>
