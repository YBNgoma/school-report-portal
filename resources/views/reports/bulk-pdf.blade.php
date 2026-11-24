<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Class reports bundle</title>
    <style>
        @page { margin: 0; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #16213a; }
        table { width: 100%; border-collapse: collapse; }
        .report-page { page-break-after: always; }
        @page { margin: 28px 36px; }
    </style>
</head>
<body>
    @foreach ($cards as $card)
        <div class="report-page">
            @include('reports.card', $card)
        </div>
    @endforeach
</body>
</html>
