<?php

namespace App\Services;

use App\Enums\PpdbRegistrationStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbQuota;
use App\Models\PpdbRegistration;
use App\Models\SppBill;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class ConvertRegistrationToStudent
{
    public function __construct(
        protected NisGenerator $nisGenerator
    ) {}

    /**
     * Convert an approved PPDB Registration into an active Student
     *
     * @throws Exception
     */
    public function convert(PpdbRegistration $registration, int $classroomId, User $decidedBy): Student
    {
        return DB::transaction(function () use ($registration, $classroomId, $decidedBy) {
            // Lock registration row
            $reg = PpdbRegistration::where('id', $registration->id)->lockForUpdate()->firstOrFail();

            if ($reg->status === PpdbRegistrationStatus::ACCEPTED && $reg->student()->exists()) {
                throw new Exception('Calon santri ini sudah berstatus diterima dan terdaftar sebagai siswa.');
            }

            // 1. Periksa Kuota Penerimaan
            $quota = PpdbQuota::where('ppdb_wave_id', $reg->ppdb_wave_id)
                ->where('ppdb_track_id', $reg->ppdb_track_id)
                ->lockForUpdate()
                ->first();

            $currentAccepted = PpdbRegistration::where('ppdb_wave_id', $reg->ppdb_wave_id)
                ->where('ppdb_track_id', $reg->ppdb_track_id)
                ->where('status', PpdbRegistrationStatus::ACCEPTED)
                ->count();

            if ($quota && $currentAccepted >= $quota->quota) {
                throw new Exception("Kuota penerimaan untuk {$reg->wave->name} - {$reg->track->name} telah penuh ({$quota->quota} kursi). Superadmin dapat menambah kuota terlebih dahulu di menu Master Kuota.");
            }

            // 2. Periksa Ketersediaan Tarif SPP
            $tariff = SppTariff::where('academic_year_id', $reg->academic_year_id)
                ->where('ppdb_wave_id', $reg->ppdb_wave_id)
                ->where('ppdb_track_id', $reg->ppdb_track_id)
                ->first();

            if (!$tariff) {
                throw new Exception("Tarif SPP belum diatur untuk {$reg->academicYear->name}, {$reg->wave->name}, {$reg->track->name}. Silakan atur tarif SPP terlebih dahulu di menu Master Tarif SPP.");
            }

            // 3. Periksa Kapasitas Kelas
            $classroom = Classroom::withCount('students')->findOrFail($classroomId);
            if ($classroom->students_count >= $classroom->capacity) {
                throw new Exception("Kapasitas kelas {$classroom->name} telah penuh ({$classroom->capacity} santri). Silakan pilih kelas lain.");
            }

            // 4. Generate NIS Baru
            $nis = $this->nisGenerator->generate($reg->academicYear);

            // 5. Update Status Registrasi
            $reg->update([
                'status' => PpdbRegistrationStatus::ACCEPTED,
                'classroom_id' => $classroomId,
                'decided_by' => $decidedBy->id,
                'decided_at' => now(),
            ]);

            // 6. Buat Record Student Baru (Salin Biodata)
            $student = Student::create([
                'user_id' => $reg->user_id,
                'ppdb_registration_id' => $reg->id,
                'nis' => $nis,
                'nisn' => $reg->nisn,
                'nik' => $reg->nik,
                'full_name' => $reg->full_name,
                'gender' => $reg->gender,
                'birth_place' => $reg->birth_place,
                'birth_date' => $reg->birth_date,
                'address' => $reg->address,
                'phone' => $reg->phone,
                'father_name' => $reg->father_name,
                'mother_name' => $reg->mother_name,
                'guardian_name' => $reg->guardian_name,
                'guardian_phone' => $reg->guardian_phone,
                'classroom_id' => $classroomId,
                'entry_academic_year_id' => $reg->academic_year_id,
                'ppdb_wave_id' => $reg->ppdb_wave_id,
                'ppdb_track_id' => $reg->ppdb_track_id,
                'status' => 'active',
            ]);

            // 7. Generate Tagihan SPP 12 Bulan (Juli s/d Juni)
            $startDate = Carbon::parse($reg->academicYear->start_date);
            $endDate = Carbon::parse($reg->academicYear->end_date);

            $currentDate = $startDate->copy()->startOfMonth();
            while ($currentDate->lte($endDate)) {
                $month = $currentDate->month;
                $year = $currentDate->year;
                $dueDate = $currentDate->copy()->day(1)->format('Y-m-d');

                SppBill::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'month' => $month,
                        'year' => $year,
                    ],
                    [
                        'academic_year_id' => $reg->academic_year_id,
                        'amount' => $tariff->amount_per_month,
                        'due_date' => $dueDate,
                        'status' => 'unpaid',
                        'paid_at' => null,
                        'spp_payment_id' => null,
                    ]
                );

                $currentDate->addMonth();
            }

            return $student;
        });
    }
}
