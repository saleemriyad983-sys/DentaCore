<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خطأ في الاتصال بقاعدة البيانات - DENTAL PRO</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #0f172a;
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .error-card {
            background-color: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 35px;
            max-width: 550px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
        }
        .icon {
            font-size: 55px;
            color: #ef4444;
            margin-bottom: 15px;
        }
        h2 { margin-top: 0; color: #38bdf8; }
        p { color: #94a3b8; line-height: 1.6; }
        .steps {
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 15px;
            text-align: right;
            margin: 20px 0;
            font-size: 0.9em;
        }
        .steps li { margin-bottom: 8px; }
        .btn {
            background: #0284c7;
            color: white;
            border: none;
            padding: 10px 22px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover { background: #0369a1; }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="icon">⚠️</div>
        <h2>تعذر الاتصال بقاعدة البيانات</h2>
        <p>لم يتمكن نظام <strong>DENTAL PRO</strong> من الاتصال بقاعدة بيانات MySQL.</p>
        
        <div class="steps">
            <strong>خطوات الحل السريع:</strong>
            <ol>
                <li>تأكد من تشغيل خادم <strong>MySQL</strong> من لوحة تحكم <strong>XAMPP</strong>.</li>
                <li>تأكد من استيراد ملف <code>dental_pro/database/dental_pro.sql</code> في phpMyAdmin.</li>
                <li>تحقق من سجل الأخطاء في المسار: <code>storage/logs/db_errors.log</code>.</li>
            </ol>
        </div>

        <button class="btn" onclick="location.reload()">إعادة المحاولة الآن</button>
    </div>
</body>
</html>
