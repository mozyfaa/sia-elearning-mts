<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppTariff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SppTariffController extends Controller
{
    public function index(Request $request): View
    {
        $academicYearId = $request->get('academic_year_id');

        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $selectedYearId = $academicYearId ?: ($activeYear ? $activeYear->id : optional($academicYears->first())->id);

        $tariffs = SppTariff::with(['academicYear', 'wave', 'track'])
            ->when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
            ->get();

        $waves = PpdbWave::when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))->get();
        $tracks = PpdbTrack::all();

        return view('admin.spp.tariffs.index', compact('tariffs', 'academicYears', 'selectedYearId', 'waves', 'tracks'));
    }

    public function create(Request $request): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $activeYear = AcademicYear::where('is_active', true)->first();
        $selectedYearId = $request->get('academic_year_id', $activeYear ? $activeYear->id : null);

        $waves = PpdbWave::when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))->get();
        $tracks = PpdbTrack::all();

        return view('admin.spp.tariffs.create', compact('academicYears', 'selectedYearId', 'waves', 'tracks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'ppdb_wave_id' => 'required|exists:ppdb_waves,id',
            'ppdb_track_id' => [
                'required',
                'exists:ppdb_tracks,id',
                Rule::unique('spp_tariffs')->where(function ($query) use ($request) {
                    return $query->where('academic_year_id', $request->academic_year_id)
                        ->where('ppdb_wave_id', $request->ppdb_wave_id);
                }),
            ],
            'amount_per_month' => 'required|integer|min:0',
        ], [
            'ppdb_track_id.unique' => 'Tarif SPP untuk kombinasi Tahun Ajaran, Gelombang, dan Jalur ini sudah ada.',
            'amount_per_month.required' => 'Nominal SPP per bulan wajib diisi.',
            'amount_per_month.min' => 'Nominal SPP tidak boleh bernilai negatif.',
        ]);

        SppTariff::create($validated);

        return redirect()->route('admin.spp-tariffs.index', ['academic_year_id' => $validated['academic_year_id']])
            ->with('success', 'Tarif SPP baru berhasil disimpan.');
    }

    public function edit(SppTariff $sppTariff): View
    {
        $sppTariff->load(['academicYear', 'wave', 'track']);

        return view('admin.spp.tariffs.edit', compact('sppTariff'));
    }

    public function update(Request $request, SppTariff $sppTariff): RedirectResponse
    {
        $validated = $request->validate([
            'amount_per_month' => 'required|integer|min:0',
        ], [
            'amount_per_month.required' => 'Nominal SPP per bulan wajib diisi.',
            'amount_per_month.min' => 'Nominal SPP tidak boleh bernilai negatif.',
        ]);

        $sppTariff->update($validated);

        return redirect()->route('admin.spp-tariffs.index', ['academic_year_id' => $sppTariff->academic_year_id])
            ->with('success', 'Besaran tarif SPP bulanan berhasil diperbarui.');
    }

    public function destroy(SppTariff $sppTariff): RedirectResponse
    {
        $academicYearId = $sppTariff->academic_year_id;
        $sppTariff->delete();

        return redirect()->route('admin.spp-tariffs.index', ['academic_year_id' => $academicYearId])
            ->with('success', 'Tarif SPP berhasil dihapus.');
    }
}
