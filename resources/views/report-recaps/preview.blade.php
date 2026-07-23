<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview Rapor - {{ $placement->student->user->name }}</title>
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
            background: #e5e7eb;
            color: #111;
            font-family: Arial, Tahoma, sans-serif;
        }

        .preview-toolbar {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            width: min(210mm, calc(100% - 24px));
            margin: 18px auto 0;
        }

        .preview-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .preview-button {
            display: inline-flex;
            align-items: center;
            min-height: 40px;
            padding: 9px 16px;
            border: 1px solid #111;
            border-radius: 6px;
            background: #fff;
            color: #111;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .preview-button-primary {
            background: #111;
            color: #fff;
        }

        .preview-paper-shell {
            overflow-x: auto;
            padding: 18px 12px 40px;
        }

        .preview-paper {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 12mm 11mm 13mm;
            background: #fff;
        }

        @media print {
            body {
                background: #fff;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .no-print {
                display: none !important;
            }

            .preview-paper-shell {
                overflow: visible;
                padding: 0;
            }

            .preview-paper {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
            }
        }
    </style>
    @include('reports.partials.document-styles')
</head>
<body>
    <nav class="preview-toolbar no-print" aria-label="Aksi preview rapor" data-print-controls>
        <a href="{{ $backUrl }}" class="preview-button">Kembali</a>
        <div class="preview-actions">
            <button type="button" class="preview-button preview-button-primary" onclick="window.print()">Print Preview</button>
        </div>
    </nav>

    <div class="preview-paper-shell">
        <div class="preview-paper" aria-label="Preview rapor siswa">
            @include('reports.partials.document')
        </div>
    </div>
</body>
</html>
