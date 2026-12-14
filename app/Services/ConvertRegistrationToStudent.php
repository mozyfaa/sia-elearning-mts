<?php

namespace App\Services;

use App\Enums\PpdbDocumentStatus;
use App\Enums\PpdbRegistrationStatus;
use App\Enums\SppBillStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbQuota;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppBill;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ConvertRegistrationToStudent
{
    public function __construct(private NisGenerator $nisGenerator, private PpdbDocumentReview $documents) {}

    public static function version(PpdbRegistration $registration): string
    {
        return hash('sha256', json_encode([
            $registration->getRawOriginal(), $registration->track->requires_kip,
            $registration->documents->sortBy('id')->map(fn ($doc) => PpdbDocumentReview::version($doc))->values()->all(),
        ]));
    }

    public function convert(PpdbRegistration $registration, int $classroomId, User $decidedBy, string $version): Student
    {
        return $this->transaction(function () use ($registration, $classroomId, $decidedBy, $version) {
            $reg = $this->eligible($registration, $decidedBy, $version);
            $year = AcademicYear::whereKey($reg->academic_year_id)->lockForUpdate()->firstOrFail();
            app(PpdbExamRequirementService::class)->assertSatisfied($reg);
            $wave = PpdbWave::whereKey($reg->ppdb_wave_id)->lockForUpdate()->firstOrFail();
            if ($wave->academic_year_id !== $year->id) {
                $this->fail('Tahun ajaran gelombang tidak sesuai dengan pendaftaran.');
            }
            $start = $year->start_date->copy()->startOfMonth();
            if ($start->month !== 7 || $year->end_date->month !== 6 || ! $start->copy()->addMonths(11)->isSameMonth($year->end_date)) {
                $this->fail('Periode tahun ajaran harus Juli–Juni selama 12 bulan. Periksa konfigurasi tahun ajaran.');
            }

            $quota = PpdbQuota::where('ppdb_wave_id', $reg->ppdb_wave_id)->where('ppdb_track_id', $reg->ppdb_track_id)->lockForUpdate()->first();
            if (! $quota) {
                $this->fail('Kuota jalur pada gelombang ini belum diatur.');
            }
            // Locking reads see committed decisions even under MySQL REPEATABLE READ.
            $accepted = PpdbRegistration::where('ppdb_wave_id', $reg->ppdb_wave_id)->where('ppdb_track_id', $reg->ppdb_track_id)->where('status', PpdbRegistrationStatus::ACCEPTED)->lockForUpdate()->get(['id'])->count();
            if ($accepted >= $quota->quota) {
                $this->fail('Kuota jalur pada gelombang ini sudah penuh.');
            }
            $classroom = Classroom::whereKey($classroomId)->lockForUpdate()->first();
            if (! $classroom || $classroom->academic_year_id !== $year->id || ! in_array($classroom->grade_level, [7, 8, 9], true)) {
                $this->fail('Kelas tujuan tidak valid atau tidak sesuai tahun ajaran pendaftaran.');
            }
            // Match the existing classroom occupancy rule: every assigned student occupies a seat.
            if ($classroom->students()->lockForUpdate()->get(['id'])->count() >= $classroom->capacity) {
                $this->fail('Kapasitas kelas sudah penuh.');
            }
            $tariff = SppTariff::where('academic_year_id', $year->id)->where('ppdb_wave_id', $reg->ppdb_wave_id)->where('ppdb_track_id', $reg->ppdb_track_id)->lockForUpdate()->first();
            if (! $tariff) {
                $this->fail('Tarif SPP belum diatur.');
            }
            if ($tariff->amount_per_month < 0 || $tariff->amount_per_month > 4294967295) {
                $this->fail('Nominal tarif SPP tidak valid.');
            }

            $nis = $this->nisGenerator->generate($year);
            if (! preg_match('/^'.$year->start_date->format('Y').'[0-9]{4}$/D', $nis) || Student::where('nis', $nis)->exists()) {
                $this->fail('NIS tidak valid atau sudah digunakan. Penerimaan dibatalkan; silakan coba lagi.');
            }
            $student = Student::create(array_merge($reg->only([
                'user_id', 'nisn', 'nik', 'full_name', 'gender', 'birth_place', 'birth_date', 'address', 'phone',
                'father_name', 'mother_name', 'guardian_name', 'guardian_phone', 'ppdb_wave_id', 'ppdb_track_id',
            ]), [
                'ppdb_registration_id' => $reg->id, 'nis' => $nis, 'classroom_id' => $classroom->id,
                'entry_academic_year_id' => $year->id, 'status' => StudentStatus::ACTIVE,
            ]));
            for ($i = 0; $i < 12; $i++) {
                $date = $start->copy()->addMonths($i);
                $bill = SppBill::create([
                    'student_id' => $student->id, 'academic_year_id' => $year->id,
                    'month' => $date->month, 'year' => $date->year, 'due_date' => $date->toDateString(),
                    'amount' => $tariff->amount_per_month, 'status' => SppBillStatus::UNPAID,
                    'paid_at' => null, 'spp_payment_id' => null,
                ]);
                if (! $bill->exists) {
                    $this->fail('Tagihan SPP gagal dibuat. Seluruh penerimaan dibatalkan.');
                }
            }
            $reg->update([
                'status' => PpdbRegistrationStatus::ACCEPTED, 'classroom_id' => $classroom->id,
                'decided_by' => $decidedBy->id, 'decided_at' => now(), 'admin_note' => null,
            ]);

            return $student;
        });
    }

    public function reject(PpdbRegistration $registration, User $decidedBy, string $version, ?string $note): void
    {
        $this->transaction(function () use ($registration, $decidedBy, $version, $note) {
            $reg = $this->eligible($registration, $decidedBy, $version);
            $reg->update([
                'status' => PpdbRegistrationStatus::REJECTED, 'classroom_id' => null,
                'decided_by' => $decidedBy->id, 'decided_at' => now(), 'admin_note' => $note,
            ]);
        });
    }

    private function eligible(PpdbRegistration $registration, User $actor, string $version): PpdbRegistration
    {
        // Same persistent anchor and order as registration, MasterDataGuard and NumberSequence.
        // It serializes master edits with final decisions, including an empty NIS sequence.
        if (! DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->first()) {
            $this->fail('Pengunci transaksi tidak tersedia. Hubungi pengelola.');
        }
        $actor = User::findOrFail($actor->id);
        abort_unless($actor->isActive() && in_array($actor->role, [UserRole::ADMIN, UserRole::SUPERADMIN], true), 403);
        $reg = PpdbRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
        if ($reg->status !== PpdbRegistrationStatus::WAITING_VERIFICATION || $reg->decided_at || $reg->decided_by || $reg->classroom_id) {
            $this->fail('Pendaftaran sudah diputuskan atau tidak lagi menunggu verifikasi. Muat ulang halaman.');
        }
        $reg->setRelation('track', PpdbTrack::whereKey($reg->ppdb_track_id)->lockForUpdate()->firstOrFail());
        $reg->setRelation('documents', $reg->documents()->orderBy('id')->lockForUpdate()->get());
        if (! hash_equals(self::version($reg), $version)) {
            $this->fail('Data pendaftaran atau berkas telah berubah. Muat ulang halaman sebelum mengambil keputusan.');
        }
        foreach ($reg->getRequiredDocumentTypes() as $type) {
            $doc = $reg->documents->first(fn ($doc) => $doc->type === $type);
            if (! $doc || $doc->status !== PpdbDocumentStatus::APPROVED) {
                $this->fail('Seluruh berkas wajib harus disetujui, termasuk '.$type->label().'.');
            }
            try {
                $this->documents->fileInfo($reg, $doc);
            } catch (HttpExceptionInterface $e) {
                $this->fail('Berkas '.$type->label().' tidak tersedia atau formatnya tidak valid. Keputusan dibatalkan.');
            }
        }
        if (Student::where('user_id', $reg->user_id)->orWhere('ppdb_registration_id', $reg->id)->orWhere('nisn', $reg->nisn)->lockForUpdate()->first()) {
            $this->fail('Akun, NISN, atau pendaftaran sudah terhubung dengan siswa. Keputusan dibatalkan.');
        }
        if ($reg->user()->first()?->role !== UserRole::SISWA) {
            $this->fail('Akun pendaftar tidak sesuai. Hubungi pengelola.');
        }

        return $reg;
    }

    private function transaction(callable $operation): mixed
    {
        try {
            return DB::transaction($operation, 3);
        } catch (ValidationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (QueryException $e) {
            $this->fail('Penerimaan atau keputusan gagal disimpan karena data sudah digunakan atau sedang berubah. Muat ulang halaman dan coba lagi.');
        } catch (Throwable $e) {
            report($e);
            $this->fail('Keputusan gagal diproses. Seluruh perubahan dibatalkan. Silakan coba lagi atau hubungi pengelola.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['decision' => $message]);
    }
}
