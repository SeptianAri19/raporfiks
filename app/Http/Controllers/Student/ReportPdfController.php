<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentPlacement;
use App\Services\ReportDataService;
use App\Services\ReportPdfService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportPdfController extends Controller
{
    public function preview(
        Request $request,
        ReportDataService $reportData,
        ReportPdfService $reportPdf,
        int $studentPlacement,
    ): Response {
        [$placement, $data] = $this->authorizedData($request, $reportData, $studentPlacement);

        return $reportPdf->response($data, $reportData->filename($placement), false);
    }

    public function download(
        Request $request,
        ReportDataService $reportData,
        ReportPdfService $reportPdf,
        int $studentPlacement,
    ): Response {
        [$placement, $data] = $this->authorizedData($request, $reportData, $studentPlacement);

        return $reportPdf->response($data, $reportData->filename($placement), true);
    }

    /**
     * @return array{StudentPlacement, array<string, mixed>}
     */
    private function authorizedData(
        Request $request,
        ReportDataService $reportData,
        int $studentPlacement,
    ): array {
        $placement = $reportData->placement($studentPlacement);
        $student = $request->user()->student()->firstOrFail();

        abort_unless($placement->student_id === $student->id, 404);

        return [$placement, $reportData->data($placement)];
    }
}
