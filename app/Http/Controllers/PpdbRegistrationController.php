<?php

namespace App\Http\Controllers;

use App\Enums\PpdbRegistrationStatus;
use App\Enums\UserRole;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Services\RegistrationNumberGenerator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PpdbRegistrationController extends Controller
{
    public function showRegistrationForm(): View|RedirectResponse
    {
        return $this->create();
    }

    public function register(Request $request, RegistrationNumberGenerator $numberGenerator): RedirectResponse
    {
        return $this->store($request, $numberGenerator);
    }

    public function create(): View|RedirectResponse
    {
        $today = Carbon::today();
        $activeWave = PpdbWave::with('academicYear')
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        if (!$activeWave) {
            return redirect()->route('ppdb.info')
                ->with('warning', 'Pendaftaran PPDB saat ini belum dibuka atau telah berakhir. Silakan pantau informasi jadwal gelombang.');
        }

        $tracks = PpdbTrack::all();
        $school = SchoolProfile::first();

        return view('public.ppdb.register', compact('activeWave', 'tracks', 'school'));
    }

    public function store(Request $request, RegistrationNumberGenerator $numberGenerator): RedirectResponse
    {
        $today = Carbon::today();
        $activeWave = PpdbWave::where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->first();

        if (!$activeWave) {
            return redirect()->route('ppdb.info')
                ->with('error', 'Pendaftaran gagal: Gelombang pendaftaran telah ditutup.');
        }

        $validated = $request->validate([
            // Pilihan Jalur
            'ppdb_track_id' => 'required|exists:ppdb_tracks,id',

            // Biodata Calon Siswa
            'full_name' => 'required|string|max:255',
            'nisn' => 'required|digits:10|unique:ppdb_registrations,nisn',
            'nik' => 'required|digits:16',
            'family_card_number' => 'required|digits:16',
            'gender' => 'required|in:L,P',
            'birth_place' => 'required|string|max:100',
            'birth_date' => 'required|date|before:today',
            'address' => 'required|string',
            'phone' => 'required|string|regex:/^(\+62|62|08)[0-9]{8,13}$/',

            // Asal Sekolah
            'previous_school' => 'required|string|max:255',
            'graduation_year' => 'required|digits:4',
            'report_average' => 'nullable|numeric|between:0,100',

            // Orang Tua / Wali
            'father_name' => 'required|string|max:255',
            'father_job' => 'required|string|max:100',
            'mother_name' => 'required|string|max:255',
            'mother_job' => 'required|string|max:100',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'required|string|regex:/^(\+62|62|08)[0-9]{8,13}$/',

            // Akun Login
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'full_name.required' => 'Nama lengkap calon siswa wajib diisi.',
            'nisn.required' => 'NISN wajib diisi 10 digit.',
            'nisn.digits' => 'NISN harus tepat 10 digit angka.',
            'nisn.unique' => 'NISN ini sudah terdaftar dalam sistem PPDB.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'family_card_number.digits' => 'Nomor Kartu Keluarga (KK) harus tepat 16 digit angka.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'phone.regex' => 'Format nomor telepon/HP tidak valid (contoh: 08123456789).',
            'guardian_phone.regex' => 'Format nomor telepon wali tidak valid.',
            'email.unique' => 'Alamat email ini sudah terdaftar. Silakan gunakan email lain atau masuk jika sudah punya akun.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = DB::transaction(function () use ($validated, $activeWave, $numberGenerator) {
            // 1. Buat User role siswa
            $newUser = User::create([
                'name' => $validated['full_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::SISWA,
                'is_active' => true,
            ]);

            // 2. Generate nomor registrasi unik
            $regNumber = $numberGenerator->generate();

            // 3. Buat PpdbRegistration
            PpdbRegistration::create([
                'user_id' => $newUser->id,
                'registration_number' => $regNumber,
                'academic_year_id' => $activeWave->academic_year_id,
                'ppdb_wave_id' => $activeWave->id,
                'ppdb_track_id' => $validated['ppdb_track_id'],

                // Biodata
                'full_name' => $validated['full_name'],
                'nisn' => $validated['nisn'],
                'nik' => $validated['nik'],
                'family_card_number' => $validated['family_card_number'],
                'gender' => $validated['gender'],
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'address' => $validated['address'],
                'phone' => $validated['phone'],

                // Asal Sekolah
                'previous_school' => $validated['previous_school'],
                'graduation_year' => $validated['graduation_year'],
                'report_average' => $validated['report_average'] ?? null,

                // Orang Tua / Wali
                'father_name' => $validated['father_name'],
                'father_job' => $validated['father_job'],
                'mother_name' => $validated['mother_name'],
                'mother_job' => $validated['mother_job'],
                'guardian_name' => $validated['guardian_name'] ?? null,
                'guardian_phone' => $validated['guardian_phone'],

                'status' => PpdbRegistrationStatus::PENDING_DOCUMENTS,
            ]);

            return $newUser;
        });

        // 4. Otomatis login pengguna
        Auth::login($user);

        return redirect()->route('siswa.ppdb.index')
            ->with('success', 'Pendaftaran awal berhasil! Silakan unggah dokumen persyaratan wajib untuk diverifikasi.');
    }
}
