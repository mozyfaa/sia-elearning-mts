<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PpdbQuota;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PpdbQuotaController extends Controller
{
    public function index(Request $request): View
    {
        $waveId = $request->get('wave_id');
        $waves = PpdbWave::with('academicYear')->orderByDesc('start_date')->get();

        $selectedWave = $waveId ? PpdbWave::find($waveId) : $waves->first();

        $tracks = PpdbTrack::all();

        // Get quotas for selected wave
        $quotas = [];
        if ($selectedWave) {
            $existing = PpdbQuota::where('ppdb_wave_id', $selectedWave->id)->get()->keyBy('ppdb_track_id');
            foreach ($tracks as $track) {
                $quotas[$track->id] = $existing[$track->id]->quota ?? 0;
            }
        }

        return view('admin.ppdb-quotas.index', compact('waves', 'selectedWave', 'tracks', 'quotas'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ppdb_wave_id' => 'required|exists:ppdb_waves,id',
            'quotas' => 'required|array',
            'quotas.*' => 'required|integer|min:0|max:1000',
        ]);

        $waveId = $validated['ppdb_wave_id'];

        foreach ($validated['quotas'] as $trackId => $quota) {
            PpdbQuota::updateOrCreate(
                ['ppdb_wave_id' => $waveId, 'ppdb_track_id' => $trackId],
                ['quota' => $quota]
            );
        }

        return redirect()->route('admin.ppdb-quotas.index', ['wave_id' => $waveId])
            ->with('success', 'Kuota PPDB per jalur berhasil diperbarui.');
    }
}
