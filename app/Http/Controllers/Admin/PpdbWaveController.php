<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\PpdbWaveRequest;
use App\Models\AcademicYear;
use App\Models\PpdbWave;
use App\Services\MasterDataGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PpdbWaveController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $waves = PpdbWave::with('academicYear')->when($request->integer('academic_year_id'), fn ($q, $id) => $q->where('academic_year_id', $id))
            ->withCount(['registrations', 'quotas'])
            ->orderByDesc('start_date')
            ->paginate(10);

        return view('admin.ppdb-waves.index', compact('waves', 'academicYears'));
    }

    public function create(): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();

        return view('admin.ppdb-waves.create', compact('academicYears'));
    }

    public function store(PpdbWaveRequest $request): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request) {

            $validated = $request->validated();

            $validated['is_active'] = $request->boolean('is_active');

            PpdbWave::create($validated);

            return redirect()->route('admin.ppdb-waves.index')
                ->with('success', 'Gelombang PPDB berhasil ditambahkan.');

        }, null, $request, 'store');
    }

    public function edit(PpdbWave $ppdbWave): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();

        return view('admin.ppdb-waves.edit', compact('ppdbWave', 'academicYears'));
    }

    public function update(PpdbWaveRequest $request, PpdbWave $ppdbWave): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request, $ppdbWave) {

            $validated = $request->validated();

            $validated['is_active'] = $request->boolean('is_active');

            $ppdbWave->update($validated);

            return redirect()->route('admin.ppdb-waves.index')
                ->with('success', 'Gelombang PPDB berhasil diperbarui.');

        }, $ppdbWave, $request, 'update');
    }

    public function destroy(PpdbWave $ppdbWave): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($ppdbWave) {

            if ($ppdbWave->registrations()->exists()) {
                return back()->with('error', 'Gelombang tidak dapat dihapus karena sudah memiliki pendaftar.');
            }

            $ppdbWave->delete();

            return redirect()->route('admin.ppdb-waves.index')
                ->with('success', 'Gelombang PPDB berhasil dihapus.');

        }, $ppdbWave, null, 'destroy');
    }
}
