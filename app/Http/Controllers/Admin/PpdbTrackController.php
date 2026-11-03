<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PpdbTrack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PpdbTrackController extends Controller
{
    public function index(): View
    {
        $tracks = PpdbTrack::withCount(['registrations', 'quotas'])->get();
        return view('admin.ppdb-tracks.index', compact('tracks'));
    }

    public function create(): View
    {
        return view('admin.ppdb-tracks.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:10|unique:ppdb_tracks,code',
            'requires_kip' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama jalur wajib diisi.',
            'code.unique' => 'Kode jalur sudah digunakan.',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['requires_kip'] = $request->boolean('requires_kip');

        PpdbTrack::create($validated);

        return redirect()->route('admin.ppdb-tracks.index')
            ->with('success', 'Jalur pendaftaran berhasil ditambahkan.');
    }

    public function edit(PpdbTrack $ppdbTrack): View
    {
        return view('admin.ppdb-tracks.edit', compact('ppdbTrack'));
    }

    public function update(Request $request, PpdbTrack $ppdbTrack): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:10|unique:ppdb_tracks,code,' . $ppdbTrack->id,
            'requires_kip' => 'nullable|boolean',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['requires_kip'] = $request->boolean('requires_kip');

        $ppdbTrack->update($validated);

        return redirect()->route('admin.ppdb-tracks.index')
            ->with('success', 'Jalur pendaftaran berhasil diperbarui.');
    }

    public function destroy(PpdbTrack $ppdbTrack): RedirectResponse
    {
        if ($ppdbTrack->registrations()->exists()) {
            return back()->with('error', 'Jalur tidak dapat dihapus karena sudah memiliki data pendaftar.');
        }

        $ppdbTrack->quotas()->delete();
        $ppdbTrack->delete();

        return redirect()->route('admin.ppdb-tracks.index')
            ->with('success', 'Jalur pendaftaran berhasil dihapus.');
    }
}
