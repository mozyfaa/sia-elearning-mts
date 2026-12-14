<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\PpdbExamRequirement;
use App\Models\PpdbExamVersion;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Services\PpdbExamRequirementService;
use Illuminate\Http\Request;

class PpdbExamRequirementController extends Controller
{
    public function index()
    {
        $requirements = PpdbExamRequirement::with(['academicYear', 'wave', 'track', 'version.package'])->orderByDesc('id')->paginate(15);
        $years = AcademicYear::orderByDesc('start_date')->get();
        $waves = PpdbWave::orderBy('name')->get();
        $tracks = PpdbTrack::orderBy('name')->get();
        $versions = PpdbExamVersion::where('status', 'published')->with('package')->get();

        return view('admin.exams.requirements', compact('requirements', 'years', 'waves', 'tracks', 'versions'));
    }

    public function store(Request $request, PpdbExamRequirementService $service)
    {
        $data = $request->validate(['academic_year_id' => ['required', 'integer', 'exists:academic_years,id'], 'exam_version_id' => ['required', 'integer', 'exists:ppdb_exam_versions,id'], 'ppdb_wave_id' => ['nullable', 'integer', 'exists:ppdb_waves,id'], 'ppdb_track_id' => ['nullable', 'integer', 'exists:ppdb_tracks,id'], 'effective_from' => ['required', 'date', 'after:today']], ['required' => 'Kolom ini wajib diisi.', 'integer' => 'Pilihan tidak valid.', 'exists' => 'Pilihan tidak ditemukan.', 'date' => 'Tanggal tidak valid.', 'after' => 'Tanggal efektif harus mulai esok hari.']);
        $service->create($request->user(), $data);

        return back()->with('success', 'Aturan disimpan dalam keadaan nonaktif.');
    }

    public function update(Request $request, PpdbExamRequirement $requirement, PpdbExamRequirementService $service)
    {
        $data = $request->validate(['is_enabled' => ['required', 'boolean']], ['is_enabled.*' => 'Status aturan tidak valid.']);
        $service->setEnabled($request->user(), $requirement, (bool) $data['is_enabled']);

        return back()->with('success', 'Status aturan diperbarui.');
    }
}
