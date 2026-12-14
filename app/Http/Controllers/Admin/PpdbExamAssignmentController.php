<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exam\AssignmentRequest;
use App\Models\PpdbExamVersion;
use App\Models\PpdbRegistration;
use App\Services\PpdbExamAssignmentService;

class PpdbExamAssignmentController extends Controller
{
    public function store(AssignmentRequest $request, PpdbRegistration $registration, PpdbExamAssignmentService $service)
    {
        $version = PpdbExamVersion::with('package')->findOrFail($request->validated('exam_version_id'));
        $service->assign($request->user(), $registration, $version->package, $version);

        return back()->with('success', 'Tes seleksi berhasil ditugaskan.');
    }
}
