<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\PpdbTrackRequest;
use App\Models\PpdbTrack;
use App\Services\MasterDataGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PpdbTrackController extends Controller
{
    public function index(): View
    {
        $tracks = PpdbTrack::withCount(['registrations', 'quotas'])->orderBy('name')->paginate(15);

        return view('admin.ppdb-tracks.index', compact('tracks'));
    }

    public function create(): View
    {
        return view('admin.ppdb-tracks.create');
    }

    public function store(PpdbTrackRequest $request): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request) {

            $validated = $request->validated();

            $validated['code'] = strtoupper($validated['code']);
            $validated['requires_kip'] = $request->boolean('requires_kip');

            PpdbTrack::create($validated);

            return redirect()->route('admin.ppdb-tracks.index')
                ->with('success', 'Jalur pendaftaran berhasil ditambahkan.');

        }, null, $request, 'store');
    }

    public function edit(PpdbTrack $ppdbTrack): View
    {
        return view('admin.ppdb-tracks.edit', compact('ppdbTrack'));
    }

    public function update(PpdbTrackRequest $request, PpdbTrack $ppdbTrack): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request, $ppdbTrack) {

            $validated = $request->validated();

            $validated['code'] = strtoupper($validated['code']);
            $validated['requires_kip'] = $request->boolean('requires_kip');

            $ppdbTrack->update($validated);

            return redirect()->route('admin.ppdb-tracks.index')
                ->with('success', 'Jalur pendaftaran berhasil diperbarui.');

        }, $ppdbTrack, $request, 'update');
    }

    public function destroy(PpdbTrack $ppdbTrack): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($ppdbTrack) {

            if ($ppdbTrack->registrations()->exists()) {
                return back()->with('error', 'Jalur tidak dapat dihapus karena sudah memiliki data pendaftar.');
            }

            $ppdbTrack->delete();

            return redirect()->route('admin.ppdb-tracks.index')
                ->with('success', 'Jalur pendaftaran berhasil dihapus.');

        }, $ppdbTrack, null, 'destroy');
    }
}
