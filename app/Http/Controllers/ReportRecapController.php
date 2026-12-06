<?php

namespace App\Http\Controllers;

use App\Models\StudentPlacement;
use App\Services\ReportDataService;
use App\Services\ReportPdfService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportRecapController extends Controller
{
    public function show(
        Request $request,
        ReportDataService $reportData,
        int $studentPlacement,
    ): View {
        $placement = $reportData->placement($studentPlacement);
        $this->authorizeAccess($request, $placement);
        $data = $reportData->data($placement);
        $signatories = $data['signatories'];
        $tahfidzGroups = $data['tahfidzGroups'];
        $tilawahGroups = $data['tilawahGroups'];
        $hadistGroups = $data['hadistGroups'];

        $isAdmin = $request->user()->role === 'admin';
        $layout = $isAdmin ? 'layouts.app' : 'layouts.guru';
        $backUrl = $isAdmin
            ? route('admin.student-placements.index')
            : route('guru.assessments.students.show', [
                'material' => 'tahfidz',
                'studentPlacement' => $placement->id,
            ]);
        $previewUrl = route(
            $isAdmin ? 'admin.report-recaps.preview' : 'guru.report-recaps.preview',
            ['studentPlacement' => $placement->id],
        );

        return view('report-recaps.show', compact(
            'backUrl',
            'layout',
            'placement',
            'previewUrl',
            'signatories',
            'tahfidzGroups',
            'tilawahGroups',
            'hadistGroups',
        ));
    }

    public function preview(
        Request $request,
        ReportDataService $reportData,
        ReportPdfService $reportPdf,
        int $studentPlacement,
    ): Response {
        $placement = $reportData->placement($studentPlacement);
        $this->authorizeAccess($request, $placement);

        $data = $reportData->data($placement);

        return $reportPdf->response($data, $reportData->filename($placement), false);
    }

    private function authorizeAccess(Request $request, StudentPlacement $placement): void
    {
        if ($request->user()->role === 'admin') {
            return;
        }

        abort_unless(
            $request->user()->role === 'guru'
                && $request->user()->teacher !== null
                && $placement->teachers->contains('id', $request->user()->teacher->id),
            403,
        );
    }
}
