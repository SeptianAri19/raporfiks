<?php

namespace App\Http\Controllers;

use App\Models\ReportVerification;
use App\Services\ReportVerificationService;
use Illuminate\Contracts\View\View;

class ReportVerificationController extends Controller
{
    public function guru(ReportVerificationService $verifications, string $uuid): View
    {
        return $this->show($verifications, ReportVerification::ROLE_GURU, $uuid);
    }

    public function homeroom(ReportVerificationService $verifications, string $uuid): View
    {
        return $this->show($verifications, ReportVerification::ROLE_HOMEROOM, $uuid);
    }

    public function principal(ReportVerificationService $verifications, string $uuid): View
    {
        return $this->show($verifications, ReportVerification::ROLE_PRINCIPAL, $uuid);
    }

    private function show(ReportVerificationService $verifications, string $role, string $uuid): View
    {
        $verification = $verifications->findForRole($role, $uuid);

        return view('report-verifications.show', $verifications->pageData($verification));
    }
}
