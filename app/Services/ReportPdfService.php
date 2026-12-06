<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class ReportPdfService
{
    public const VIEW = 'reports.pdf';

    /**
     * @param  array<string, mixed>  $data
     */
    public function response(array $data, string $filename, bool $attachment): Response
    {
        $document = $this->document($data);
        $response = $attachment
            ? $document->download($filename)
            : $document->stream($filename, ['Attachment' => false]);

        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Mon, 01 Jan 1990 00:00:00 GMT');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function document(array $data): PdfDocument
    {
        $fontDir = storage_path('fonts');
        $tempDir = storage_path('app/dompdf-temp');
        File::ensureDirectoryExists($fontDir);
        File::ensureDirectoryExists($tempDir);

        return Pdf::setOptions([
            'defaultFont' => 'DejaVu Sans',
            'fontDir' => $fontDir,
            'fontCache' => $fontDir,
            'tempDir' => $tempDir,
            'isRemoteEnabled' => false,
            'isFontSubsettingEnabled' => false,
        ])
            ->loadView(self::VIEW, $data)
            ->setPaper('a4', 'portrait');
    }
}
