<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report — {{ $student->name }}</title>
    <style>
        @page { margin: 28px 36px; }
        @include("reports.card-styles")
    </style>
</head>
<body>
    @include("reports.cover")
    @include("reports.card")
</body>
</html>
