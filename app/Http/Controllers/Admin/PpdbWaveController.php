<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\PpdbWave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PpdbWaveController extends Controller
{
    public function index(): View
    {
        $waves = PpdbWave::with('academicYear')
            ->withCount(['registrations', 'quotas'])
            ->orderByDesc('start_date')
            ->paginate(10);

        return view('admin.ppdb-waves.index', compact('waves'));
    }

    public function create(): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        return view('admin.ppdb-waves.create', compact('academicYears'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama gelombang wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        PpdbWave::create($validated);

        return redirect()->route('admin.ppdb-waves.index')
            ->with('success', 'Gelombang PPDB berhasil ditambahkan.');
    }

    public function edit(PpdbWave $ppdbWave): View
    {
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        return view('admin.ppdb-waves.edit', compact('ppdbWave', 'academicYears'));
    }

    public function update(Request $request, PpdbWave $ppdbWave): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $ppdbWave->update($validated);

        return redirect()->route('admin.ppdb-waves.index')
            ->with('success', 'Gelombang PPDB berhasil diperbarui.');
    }

    public function destroy(PpdbWave $ppdbWave): RedirectResponse
    {
        if ($ppdbWave->registrations()->exists()) {
            return back()->with('error', 'Gelombang tidak dapat dihapus karena sudah memiliki pendaftar.');
        }

        $ppdbWave->quotas()->delete();
        $ppdbWave->delete();

        return redirect()->route('admin.ppdb-waves.index')
            ->with('success', 'Gelombang PPDB berhasil dihapus.');
    }
}
