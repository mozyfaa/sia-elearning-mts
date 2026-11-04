<?php

namespace App\Services;

use App\Enums\SppBillStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\SppBill;
use App\Models\SppTariff;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateSppBills
{
    public function period(AcademicYear $year): array
    {
        $start = $year->start_date->copy()->startOfMonth();
        if ($start->month !== 7 || ! $start->copy()->addMonths(11)->isSameMonth($year->end_date)) {
            throw ValidationException::withMessages(['academic_year_id' => 'Tahun ajaran harus Juli–Juni selama 12 bulan.']);
        }

        return array_map(fn ($i) => $start->copy()->addMonths($i), range(0, 11));
    }

    public function generate(int $studentId, int $yearId, ?int $month = null, ?int $calendarYear = null, ?int $amount = null): array
    {
        try {
            return DB::transaction(function () use ($studentId, $yearId, $month, $calendarYear, $amount) {
                abort_unless(DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->first(), 500);
                $student = Student::whereKey($studentId)->lockForUpdate()->firstOrFail();
                if ($month === null && $student->status !== StudentStatus::ACTIVE) {
                    throw ValidationException::withMessages(['student_id' => 'Siswa tidak lagi aktif.']);
                }
                $year = AcademicYear::whereKey($yearId)->lockForUpdate()->firstOrFail();
                $period = $this->period($year);
                if ($month !== null) {
                    $period = array_values(array_filter($period, fn ($d) => $d->month === $month && $d->year === $calendarYear));
                    if (! $period) {
                        throw ValidationException::withMessages(['month' => 'Periode berada di luar tahun ajaran.']);
                    }
                }
                $tariff = SppTariff::where('academic_year_id', $yearId)->where('ppdb_wave_id', $student->ppdb_wave_id)->where('ppdb_track_id', $student->ppdb_track_id)->lockForUpdate()->first();
                $new = 0;
                $skipped = 0;
                foreach ($period as $date) {
                    if (SppBill::where('student_id', $studentId)->where('month', $date->month)->where('year', $date->year)->exists()) {
                        $skipped++;

                        continue;
                    }
                    if (! $tariff) {
                        throw ValidationException::withMessages(['academic_year_id' => 'Tarif SPP untuk kombinasi tahun, gelombang dan jalur siswa belum diatur.']);
                    }
                    $bill = SppBill::create(['student_id' => $studentId, 'academic_year_id' => $yearId, 'month' => $date->month, 'year' => $date->year, 'amount' => $amount ?? $tariff->amount_per_month, 'due_date' => $date->toDateString(), 'status' => SppBillStatus::UNPAID]);
                    if (! $bill->exists) {
                        throw ValidationException::withMessages(['generation' => 'Tagihan gagal disimpan.']);
                    }
                    $new++;
                }

                return compact('new', 'skipped');
            }, 3);
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['generation' => 'Tagihan gagal disimpan karena konflik data. Silakan coba lagi.']);
        }
    }
}
