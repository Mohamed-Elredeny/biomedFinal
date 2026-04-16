<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <title>تقرير أوامر العمل - اختيار الفترة</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #1a5a7a 0%, #2c3e50 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 600px;
            width: 100%;
        }
        h1 {
            color: #1a5a7a;
            text-align: center;
            margin-bottom: 10px;
            font-size: 24px;
        }
        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            color: #333;
            margin-bottom: 8px;
            font-weight: bold;
        }
        input[type="date"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input[type="date"]:focus {
            border-color: #1a5a7a;
            outline: none;
        }
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .btn {
            flex: 1;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #1a5a7a;
            color: white;
        }
        .btn-primary:hover {
            background: #134a63;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .quick-options {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .quick-btn {
            padding: 8px 15px;
            border: 1px solid #1a5a7a;
            background: white;
            color: #1a5a7a;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        .quick-btn:hover, .quick-btn.active {
            background: #1a5a7a;
            color: white;
        }
        .system-name {
            text-align: center;
            color: #1a5a7a;
            font-weight: bold;
            margin-bottom: 20px;
            font-size: 18px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="system-name">MOI - Forensic Laboratory Maintenance</div>
        <h1>تقرير أوامر العمل</h1>
        <p class="subtitle">اختر الفترة الزمنية المطلوبة للتقرير</p>

        <form action="/reports/workorders" method="GET" target="_blank">
            <div class="form-group">
                <label>خيارات سريعة:</label>
                <div class="quick-options">
                    <button type="button" class="quick-btn" onclick="setQuickRange('today')">اليوم</button>
                    <button type="button" class="quick-btn" onclick="setQuickRange('week')">هذا الأسبوع</button>
                    <button type="button" class="quick-btn" onclick="setQuickRange('month')">هذا الشهر</button>
                    <button type="button" class="quick-btn" onclick="setQuickRange('year')">هذه السنة</button>
                </div>
            </div>

            <div class="form-group">
                <label for="start_date">من تاريخ:</label>
                <input type="date" id="start_date" name="start_date" value="{{ now()->startOfMonth()->format('Y-m-d') }}" required>
            </div>

            <div class="form-group">
                <label for="end_date">إلى تاريخ:</label>
                <input type="date" id="end_date" name="end_date" value="{{ now()->format('Y-m-d') }}" required>
            </div>

            <div class="btn-group">
                <button type="button" class="btn btn-secondary" onclick="history.back()">رجوع</button>
                <button type="submit" class="btn btn-primary">عرض التقرير</button>
            </div>
        </form>
    </div>

    <script>
        function setQuickRange(type) {
            const startDate = document.getElementById('start_date');
            const endDate = document.getElementById('end_date');
            const today = new Date();

            switch(type) {
                case 'today':
                    startDate.value = today.toISOString().split('T')[0];
                    endDate.value = today.toISOString().split('T')[0];
                    break;
                case 'week':
                    const weekStart = new Date(today);
                    weekStart.setDate(today.getDate() - 7);
                    startDate.value = weekStart.toISOString().split('T')[0];
                    endDate.value = today.toISOString().split('T')[0];
                    break;
                case 'month':
                    startDate.value = '{{ now()->startOfMonth()->format("Y-m-d") }}';
                    endDate.value = '{{ now()->format("Y-m-d") }}';
                    break;
                case 'year':
                    startDate.value = '{{ now()->startOfYear()->format("Y-m-d") }}';
                    endDate.value = '{{ now()->format("Y-m-d") }}';
                    break;
            }
        }
    </script>
</body>

</html>
