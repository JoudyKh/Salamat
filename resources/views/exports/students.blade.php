<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <title>تقرير الطلاب</title>
    <style>
        /* خط عربي جميل */
        @import url('https://fonts.googleapis.com/css2?family=Cairo&display=swap');

        body {
            font-family: 'Cairo', sans-serif;
            direction: rtl;
            margin: 15px;
            font-size: 13px;
            color: #222;
        }

        h1 {
            text-align: center;
            margin-bottom: 25px;
            font-weight: 700;
            color: #0b3861;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #1c4587;
        }

        th, td {
            border: 1.5px solid #1c4587;
            padding: 8px 12px;
            text-align: center;
        }

        th {
            background-color: #1c4587;
            color: white;
            font-weight: 700;
        }

        tr:nth-child(even) {
            background-color: #e8f0fe;
        }

        tr:hover {
            background-color: #c7d7ff;
        }
    </style>
</head>
<body>

<h1>تقرير الطلاب</h1>

<table>
    <thead>
        <tr>
            <th>الاسم الكامل</th>
            <th>اسم المستخدم</th>
            <th>الصف</th>
            <th>الهاتف</th>
            <th>البريد الإلكتروني</th>
            <th>النقاط</th>
            <th>تاريخ التسجيل</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($students as $student)
            <tr>
                <td>{{ $student->full_name }}</td>
                <td>{{ $student->username }}</td>
                <td>{{ optional($student->grade)->name ?? '-' }}</td>
                <td>{{ $student->phone_number ?? '-' }}</td>
                <td>{{ $student->email ?? '-' }}</td>
                <td>{{ $student->points ?? 0 }}</td>
                <td>{{ $student->created_at?->format('Y-m-d') ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
