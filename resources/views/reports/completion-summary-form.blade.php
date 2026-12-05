<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ملخص إنجاز العمل</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --brand: #1e40af; --ink: #1f2937; --muted: #64748b; --line: #e5e7eb; --soft: #f8fafc; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color: var(--ink); background: #f1f5f9; padding: 22px; }
        .wrap { max-width: 1000px; margin: 0 auto; }
        .page-head h1 { font-size: 20px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
        .page-head p { font-size: 13px; color: var(--muted); margin-top: 3px; }

        .panel { border: 1px solid var(--line); border-radius: 14px; padding: 20px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.04); margin-top: 18px; }
        .panel-title { font-size: 15px; font-weight: 700; color: var(--brand); margin-bottom: 16px; }

        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
        .field { display: flex; flex-direction: column; }
        .field.full { grid-column: 1 / -1; }
        label { font-weight: 700; font-size: 12px; margin-bottom: 6px; color: #334155; }
        input[type="text"], select { width: 100%; padding: 10px 11px; border: 2px solid var(--line); border-radius: 9px; font-size: 13px; font-family: inherit; background: #fff; }
        input:focus, select:focus { border-color: var(--brand); outline: none; }
        .auto-badge { display: inline-block; font-size: 10px; font-weight: 700; color: #15803d; background: #dcfce7; border-radius: 6px; padding: 1px 6px; margin-right: 6px; }
        .banner { border-radius: 10px; padding: 11px 14px; font-size: 13px; font-weight: 600; margin-top: 12px; }
        .banner.ok { background: #ecfdf5; color: #15803d; border: 1px solid #a7f3d0; }
        .banner.warn { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid var(--line); padding: 7px 8px; font-size: 13px; text-align: center; }
        th { background: #eef2ff; color: #334155; font-weight: 700; }
        td.region { text-align: right; font-weight: 600; }
        td input { width: 80px; padding: 6px 7px; border: 1px solid #cbd5e1; border-radius: 7px; text-align: center; font-size: 13px; font-family: inherit; }
        td .ach { font-weight: 700; color: var(--brand); }
        tfoot td { background: #f8fafc; font-weight: 800; }
        .sum-warn { color: #b91c1c; }

        .actions { display: flex; gap: 12px; margin-top: 20px; }
        .btn { padding: 14px 22px; border: none; border-radius: 11px; font-size: 15px; font-weight: 700; cursor: pointer; font-family: inherit; }
        .btn-primary { background: var(--brand); color: #fff; flex: 1; }
        .btn-primary:hover { background: #1733a0; }
        .btn-ghost { background: #fff; border: 1px solid var(--line); color: #334155; }
        .note { font-size: 12px; color: var(--muted); margin-top: 12px; text-align: center; }
    </style>
</head>

<body>
<div class="wrap">
    <div class="page-head">
        <h1>📈 ملخص إنجاز العمل <span style="font-weight:500;color:var(--muted);font-size:14px;">Work Completion Summary</span></h1>
        <p>عدّل النسب المقررة ومعدل الإنجاز لكل منطقة ثم اضغط «طباعة الكل» لإنشاء نموذج إنجاز العمل (مستخلص).</p>
    </div>

    {{-- Pull each region's completion rate from the Completion Rate Reports for a month --}}
    <div class="panel">
        <div class="panel-title">📅 تحميل معدلات الإنجاز من تقارير المهندسين</div>
        <form method="GET" action="{{ route('reports.completion-summary') }}" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <div class="field" style="min-width:170px;">
                <label>الشهر</label>
                <select name="month">
                    @foreach (range(1, 12) as $m)
                        <option value="{{ $m }}" @selected($selMonth === $m)>{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('F') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="min-width:120px;">
                <label>السنة</label>
                <select name="year">
                    @foreach (range((int) now()->year - 5, 2060) as $y)
                        <option value="{{ $y }}" @selected($selYear === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-ghost" style="height:44px;">⤓ تحميل من التقارير</button>
        </form>
        @if ($hasPeriod)
            @if ($autoCount)
                <div class="banner ok">✓ تم تحميل معدلات الإنجاز لـ {{ $autoCount }} منطقة من تقارير شهر {{ \Illuminate\Support\Carbon::create($selYear, $selMonth, 1)->format('F Y') }}. المناطق بدون تقارير بقيت 100% (قابلة للتعديل).</div>
            @else
                <div class="banner warn">لا توجد تقارير إنجاز مرتبطة بمناطق لشهر {{ \Illuminate\Support\Carbon::create($selYear, $selMonth, 1)->format('F Y') }} — كل المناطق على 100% افتراضياً. تأكد أن كل تقرير له «المنطقة» (أو المهندس له منطقة).</div>
            @endif
        @endif
    </div>

    <form method="POST" action="{{ route('reports.completion-summary-print') }}" target="_blank">
        @csrf

        {{-- Claim metadata --}}
        <div class="panel">
            <div class="panel-title">⚙️ بيانات المستخلص</div>
            <div class="grid">
                <div class="field">
                    <label>رقم المستخلص</label>
                    <input type="text" name="claim_no" placeholder="4">
                </div>
                <div class="field">
                    <label>رقم العقد</label>
                    <input type="text" name="contract_no" value="{{ $defaults['contract_no'] }}">
                </div>
                <div class="field">
                    <label>المشفوعات</label>
                    <input type="text" name="attachments" placeholder="">
                </div>

                <div class="field">
                    <label>الفترة من (ميلادي)</label>
                    <input type="text" name="from_g" value="{{ $defaults['from_g'] }}">
                </div>
                <div class="field">
                    <label>إلى (ميلادي)</label>
                    <input type="text" name="to_g" value="{{ $defaults['to_g'] }}">
                </div>
                <div class="field"></div>

                <div class="field">
                    <label>الموافق من (هجري)</label>
                    <input type="text" name="from_h" placeholder="12/9/1447هـ">
                </div>
                <div class="field">
                    <label>إلى (هجري)</label>
                    <input type="text" name="to_h" placeholder="12/10/1447هـ">
                </div>
                <div class="field"></div>

                <div class="field">
                    <label>الرقم</label>
                    <input type="text" name="doc_no" placeholder="">
                </div>
                <div class="field">
                    <label>التاريخ</label>
                    <input type="text" name="doc_date" placeholder="">
                </div>
                <div class="field"></div>

                <div class="field">
                    <label>مدير المشروع (الاسم)</label>
                    <input type="text" name="pm_name" value="{{ $defaults['pm_name'] }}">
                </div>
                <div class="field">
                    <label>مدير شعبة الإسناد الفني (الاسم)</label>
                    <input type="text" name="div_name" value="{{ $defaults['div_name'] }}">
                </div>
                <div class="field"></div>
            </div>
        </div>

        {{-- Per-region table --}}
        <div class="panel">
            <div class="panel-title">🗺️ المناطق والنسب</div>
            <table id="rtable">
                <thead>
                    <tr>
                        <th style="width:34px;">#</th>
                        <th>أسماء المناطق</th>
                        <th style="width:140px;">النسبة المئوية المقررة %</th>
                        <th style="width:130px;">معدل الإنجاز %</th>
                        <th style="width:130px;">نسبة الإنجاز %</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($regions as $i => $r)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="region">@if (! empty($r['auto']))<span class="auto-badge">تقرير</span>@endif{{ $r['label'] }}</td>
                            <td><input type="text" name="approved[{{ $i }}]" class="approved" value="{{ $r['approved'] }}" inputmode="decimal"></td>
                            <td><input type="text" name="rate[{{ $i }}]" class="rate" value="{{ $r['rate'] }}" inputmode="decimal"></td>
                            <td><span class="ach" data-ach>{{ $r['approved'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">المجموع</td>
                        <td><span id="sumApproved">100</span></td>
                        <td>—</td>
                        <td><span id="sumAchieved">100</span></td>
                    </tr>
                </tfoot>
            </table>
            <div class="note" id="sumNote"></div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">🖨️ طباعة الكل / Print All</button>
            <button type="submit" name="format" value="xlsx" class="btn btn-primary" style="background:#15803d;">📊 تصدير Excel</button>
        </div>
        <div class="note">يُفتح النموذج في تبويب جديد بصيغة PDF.</div>
    </form>
</div>

<script>
    const num = v => { const n = parseFloat(String(v).replace(/[^\d.\-]/g, '')); return isNaN(n) ? 0 : n; };
    const fmt = n => (Math.round(n * 100) / 100).toString();

    function recompute() {
        let sumA = 0, sumAch = 0;
        document.querySelectorAll('#rtable tbody tr').forEach(tr => {
            const ap = num(tr.querySelector('.approved').value);
            const rt = num(tr.querySelector('.rate').value);
            const ach = ap * rt / 100;
            tr.querySelector('[data-ach]').textContent = fmt(ach);
            sumA += ap; sumAch += ach;
        });
        document.getElementById('sumApproved').textContent = fmt(sumA);
        document.getElementById('sumAchieved').textContent = fmt(sumAch);
        const note = document.getElementById('sumNote');
        if (Math.abs(sumA - 100) > 0.001) {
            note.innerHTML = '<span class="sum-warn">تنبيه: مجموع النسبة المقررة = ' + fmt(sumA) + '% (يفترض أن يساوي 100%)</span>';
        } else {
            note.textContent = 'مجموع النسبة المقررة = 100% ✓';
        }
    }
    document.querySelectorAll('.approved, .rate').forEach(el => el.addEventListener('input', recompute));
    recompute();
</script>
</body>
</html>
