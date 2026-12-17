<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\SppBillStatus;
use App\Enums\SppPaymentMethod;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\User;
use App\Services\NisGenerator;
use App\Services\ReceiptNumberGenerator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ExampleStudentSeeder extends Seeder
{
    public function run(NisGenerator $nisGenerator, ReceiptNumberGenerator $receiptGenerator): void
    {
        $password = DemoSeederGuard::password();

        $year = AcademicYear::where('name', '2026/2027')->firstOrFail();
        $admin = User::where('email', 'admin@mts.com')->firstOrFail();
        $wave = PpdbWave::where('academic_year_id', $year->id)->where('name', 'Gelombang 2')->firstOrFail();
        $track = PpdbTrack::where('code', 'REG')->firstOrFail();
        $tariff = SppTariff::where('academic_year_id', $year->id)->where('ppdb_wave_id', $wave->id)->where('ppdb_track_id', $track->id)->firstOrFail();

        foreach ([
            ['siswa@mts.com', 'Muhammad Rizky Pratama', '0000000001', 'VII A', Gender::MALE],
            ['siswa2@mts.com', 'Aisyah Putri', '0000000002', 'VIII A', Gender::FEMALE],
            ['siswa3@mts.com', 'Ahmad Farhan', '0000000003', 'IX A', Gender::MALE],
        ] as [$email, $name, $nisn, $className, $gender]) {
            DB::transaction(function () use ($email, $name, $nisn, $className, $gender, $year, $admin, $wave, $track, $tariff, $nisGenerator, $receiptGenerator, $password) {
                $user = User::firstOrCreate(['email' => $email], [
                    'name' => $name, 'password' => Hash::make($password), 'role' => UserRole::SISWA, 'is_active' => true,
                ]);
                $class = Classroom::where('academic_year_id', $year->id)->where('name', $className)->firstOrFail();
                $student = Student::where('user_id', $user->id)->first();
                if (! $student) {
                    $student = Student::firstOrCreate(['user_id' => $user->id], [
                        'nis' => $nisGenerator->generate($year), 'nisn' => $nisn,
                        'full_name' => $name, 'gender' => $gender, 'birth_place' => 'Banyumas',
                        'birth_date' => '2013-01-01', 'address' => 'Kembaran, Banyumas',
                        'phone' => '080000000001', 'father_name' => 'Ayah Siswa', 'mother_name' => 'Ibu Siswa',
                        'guardian_phone' => '080000000001', 'classroom_id' => $class->id,
                        'entry_academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id,
                        'ppdb_track_id' => $track->id, 'status' => StudentStatus::ACTIVE,
                    ]);
                }

                $bills = [];
                $month = $year->start_date->copy()->startOfMonth();
                for ($i = 0; $i < 12; $i++, $month->addMonth()) {
                    $bills[] = SppBill::firstOrCreate([
                        'student_id' => $student->id, 'month' => $month->month, 'year' => $month->year,
                    ], [
                        'academic_year_id' => $year->id, 'amount' => $tariff->amount_per_month,
                        'due_date' => $month->toDateString(), 'status' => SppBillStatus::UNPAID,
                    ]);
                }

                // Only create a sample payment when both sample bills remain unpaid.
                if ($bills[0]->status === SppBillStatus::UNPAID && $bills[0]->spp_payment_id === null
                    && $bills[1]->status === SppBillStatus::UNPAID && $bills[1]->spp_payment_id === null) {
                    $paidAt = Carbon::parse('2026-07-10');
                    $payment = SppPayment::firstOrCreate(['receipt_number' => $receiptGenerator->generate($paidAt)], [
                        'student_id' => $student->id, 'total_amount' => $bills[0]->amount + $bills[1]->amount,
                        'method' => SppPaymentMethod::TRANSFER, 'paid_at' => $paidAt,
                        'note' => 'Contoh pembayaran dua bulan SPP', 'received_by' => $admin->id,
                    ]);
                    foreach (array_slice($bills, 0, 2) as $bill) {
                        $bill->update(['status' => SppBillStatus::PAID, 'paid_at' => $paidAt, 'spp_payment_id' => $payment->id]);
                    }
                }
            });
        }
    }
}
