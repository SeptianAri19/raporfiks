<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor {{ $placement->student->user->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 11mm 13mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #fff;
        }
    </style>
    @include('reports.partials.document-styles')
</head>
<body>
    @include('reports.partials.document', ['pdfMode' => true])
</body>
</html>
