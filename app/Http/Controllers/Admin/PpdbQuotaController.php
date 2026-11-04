<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PpdbRegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\ActivationRequest;
use App\Http\Requests\MasterData\PpdbQuotaRequest;
use App\Models\PpdbQuota;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Services\MasterDataGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
                $quotas[$track->id] = $existing[$track->id]->quota ?? null;
            }
        }

        $quotaRecords = $selectedWave ? PpdbQuota::where('ppdb_wave_id', $selectedWave->id)->get() : collect();
        $acceptedCounts = $selectedWave ? PpdbRegistration::where('ppdb_wave_id', $selectedWave->id)->where('status', PpdbRegistrationStatus::ACCEPTED)->selectRaw('ppdb_track_id, COUNT(*) as total')->groupBy('ppdb_track_id')->pluck('total', 'ppdb_track_id') : collect();

        return view('admin.ppdb-quotas.index', compact('waves', 'selectedWave', 'tracks', 'quotas', 'quotaRecords', 'acceptedCounts'));
    }

    public function update(PpdbQuotaRequest $request): RedirectResponse
    {
        return MasterDataGuard::run(function () use ($request) {

            $validated = $request->validated();

            $waveId = $validated['ppdb_wave_id'];

            foreach ($validated['quotas'] as $trackId => $quota) {
                PpdbQuota::updateOrCreate(
                    ['ppdb_wave_id' => $waveId, 'ppdb_track_id' => $trackId],
                    ['quota' => $quota]
                );
            }

            return redirect()->route('admin.ppdb-quotas.index', ['wave_id' => $waveId])
                ->with('success', 'Kuota PPDB per jalur berhasil diperbarui.');

        }, null, $request, 'update');
    }

    public function destroy(ActivationRequest $request, PpdbQuota $quota)
    {
        return MasterDataGuard::run(function () use ($quota) {
            if (PpdbRegistration::where('ppdb_wave_id', $quota->ppdb_wave_id)->where('ppdb_track_id', $quota->ppdb_track_id)->where('status', PpdbRegistrationStatus::ACCEPTED)->exists()) {
                throw ValidationException::withMessages(['data' => 'Kuota dengan pendaftar diterima tidak dapat dihapus.']);
            }
            $quota->delete();

            return back()->with('success', 'Kuota dihapus. Pasangan jalur dan gelombang kembali belum diatur.');
        }, $quota, $request, 'destroy');
    }
}
