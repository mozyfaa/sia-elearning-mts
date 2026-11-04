<?php

namespace App\Http\Controllers;

use App\Enums\PpdbRegistrationStatus;
use App\Enums\UserRole;
use App\Http\Requests\Ppdb\RegistrationRequest;
use App\Models\AcademicYear;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Services\RegistrationNumberGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PpdbRegistrationController extends Controller
{
    public function showRegistrationForm()
    {
        $activeWave = PpdbWave::with('academicYear')->open()->whereHas('academicYear', fn ($q) => $q->active())->orderBy('start_date')->first();
        if (! $activeWave) {
            return to_route('ppdb.info')->with('warning', 'Pendaftaran belum dibuka atau sudah ditutup.');
        }

        return view('public.ppdb.register', ['activeWave' => $activeWave, 'tracks' => PpdbTrack::orderBy('id')->get(), 'school' => SchoolProfile::first() ?? new SchoolProfile(['name' => 'Madrasah'])]);
    }

    public function register(RegistrationRequest $request, RegistrationNumberGenerator $numberGenerator)
    {
        try {
            $user = DB::transaction(function () use ($request, $numberGenerator) {
                DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->first();
                $year = AcademicYear::active()->lockForUpdate()->first();
                $wave = $year ? PpdbWave::open()->where('academic_year_id', $year->id)->orderBy('start_date')->lockForUpdate()->first() : null;
                if (! $wave) {
                    throw ValidationException::withMessages(['registration' => 'Pendaftaran belum dibuka atau sudah ditutup.']);
                }
                PpdbTrack::whereKey($request->validated('ppdb_track_id'))->lockForUpdate()->firstOrFail();
                $user = User::create(['name' => $request->validated('full_name'), 'email' => $request->validated('email'), 'password' => $request->validated('password'), 'role' => UserRole::SISWA, 'is_active' => true]);
                $data = $request->safe()->except(['email', 'password']);
                $data['user_id'] = $user->id;
                $data['academic_year_id'] = $year->id;
                $data['ppdb_wave_id'] = $wave->id;
                $data['status'] = PpdbRegistrationStatus::PENDING_DOCUMENTS;
                $data['registration_number'] = $numberGenerator->generate();
                PpdbRegistration::create($data);

                return $user;
            }, 3);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['registration' => 'Pendaftaran gagal disimpan. Email atau NISN mungkin sudah digunakan. Silakan periksa data atau coba lagi.']);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('siswa.ppdb.index')->with('success', 'Pendaftaran berhasil. Silakan lengkapi dokumen persyaratan.');
    }
}
