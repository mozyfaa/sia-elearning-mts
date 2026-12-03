<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\SppTariffRequest;
use App\Models\AcademicYear;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppTariff;
use App\Services\MasterDataGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SppTariffController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'wave_id' => ['nullable', 'integer', 'exists:ppdb_waves,id'],
            'track_id' => ['nullable', 'integer', 'exists:ppdb_tracks,id'],
        ]);
        $academicYearId = $filters['academic_year_id'] ?? null;

        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $selectedYearId = $academicYearId ?: ($activeYear ? $activeYear->id : optional($academicYears->first())->id);

        $selectedWaveId = $filters['wave_id'] ?? null;
        $selectedTrackId = $filters['track_id'] ?? null;
        if ($selectedWaveId && ! PpdbWave::whereKey($selectedWaveId)->where('academic_year_id', $selectedYearId)->exists()) {
            $selectedWaveId = null;
        }
        $request->query->set('academic_year_id', $selectedYearId);
        $request->query->set('wave_id', $selectedWaveId);
        $request->query->set('track_id', $selectedTrackId);

        $tariffs = SppTariff::with(['academicYear', 'wave', 'track'])->when($selectedWaveId, fn ($q, $id) => $q->where('ppdb_wave_id', $id))->when($selectedTrackId, fn ($q, $id) => $q->where('ppdb_track_id', $id))
            ->when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))
            ->paginate(15)->withQueryString();

        $waves = PpdbWave::when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))->get();
        $tracks = PpdbTrack::all();

        return view('admin.spp.tariffs.index', compact('tariffs', 'academicYears', 'selectedYearId', 'selectedWaveId', 'selectedTrackId', 'waves', 'tracks'));
    }

    public function create(Request $request): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $activeYear = AcademicYear::where('is_active', true)->first();
        $selectedYearId = $request->get('academic_year_id', $activeYear ? $activeYear->id : null);

        $waves = PpdbWave::when($selectedYearId, fn ($q) => $q->where('academic_year_id', $selectedYearId))->get();
        $tracks = PpdbTrack::all();

        return view('admin.spp.tariffs.create', compact('academicYears', 'selectedYearId', 'waves', 'tracks'));
    }

    public function store(SppTariffRequest $request): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request) {

            $validated = $request->validated();

            SppTariff::create($validated);

            return redirect()->route('admin.spp-tariffs.index', ['academic_year_id' => $validated['academic_year_id']])
                ->with('success', 'Tarif SPP baru berhasil disimpan.');

        }, null, $request, 'store');
    }

    public function edit(SppTariff $sppTariff): View
    {
        $sppTariff->load(['academicYear', 'wave', 'track']);

        return view('admin.spp.tariffs.edit', compact('sppTariff'));
    }

    public function update(SppTariffRequest $request, SppTariff $sppTariff): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request, $sppTariff) {

            $validated = $request->validated();

            $sppTariff->update($validated);

            return redirect()->route('admin.spp-tariffs.index', ['academic_year_id' => $sppTariff->academic_year_id])
                ->with('success', 'Besaran tarif SPP bulanan berhasil diperbarui.');

        }, $sppTariff, $request, 'update');
    }

    public function destroy(SppTariff $sppTariff): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($sppTariff) {

            $academicYearId = $sppTariff->academic_year_id;
            $sppTariff->delete();

            return redirect()->route('admin.spp-tariffs.index', ['academic_year_id' => $academicYearId])
                ->with('success', 'Tarif SPP berhasil dihapus.');

        }, $sppTariff, null, 'destroy');
    }
}
