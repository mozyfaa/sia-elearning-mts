<?php

namespace Tests\Feature;

use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SppOperationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true]);
        $this->seed([UserSeeder::class, AcademicDataSeeder::class, ExampleStudentSeeder::class]);
        Storage::fake('local');
        $this->withoutVite();
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
    }

    public function test_generation_is_idempotent_and_preserves_snapshots(): void
    {
        $student = Student::firstOrFail();
        $before = SppBill::get()->toArray();
        $data = ['academic_year_id' => $student->entry_academic_year_id];
        $this->post('/admin/spp/bills/generate-mass', $data)->assertSessionHasNoErrors();
        $this->assertSame($before, SppBill::get()->toArray());
        $student->sppBills()->where('month', 12)->delete();
        $this->post('/admin/spp/bills/generate-mass', $data)->assertSessionHasNoErrors();
        $this->assertSame('2026-12-01', $student->sppBills()->where('month', 12)->first()->due_date->toDateString());
        $this->assertDatabaseCount('spp_bills', 36);
        $manual = $data + ['student_id' => $student->id, 'month' => 12, 'year' => 2026, 'amount' => 2];
        $this->post('/admin/spp/bills/manual', $manual)->assertSessionHasNoErrors();
        $this->assertNotEquals(2, $student->sppBills()->where('month', 12)->first()->amount);
        $student->sppBills()->where('month', 12)->delete();
        $this->post('/admin/spp/bills/manual', $manual + ['status' => 'paid'])->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $student->sppBills()->where('month', 12)->first()->status->value);
        $this->post('/admin/spp/bills/manual', array_replace($manual, ['year' => 2020]))->assertSessionHasErrors('month');
    }

    public function test_missing_tariff_partial_mass_and_manual_validation(): void
    {
        $student = Student::firstOrFail();
        $student->sppBills()->where('month', 12)->delete();
        SppTariff::where('academic_year_id', $student->entry_academic_year_id)->where('ppdb_wave_id', $student->ppdb_wave_id)->where('ppdb_track_id', $student->ppdb_track_id)->delete();
        $data = ['academic_year_id' => $student->entry_academic_year_id];
        $this->post('/admin/spp/bills/generate-mass', $data)->assertSessionHas('warning');
        $this->assertFalse($student->sppBills()->where('month', 12)->exists());
        $this->post('/admin/spp/bills/manual', $data + ['student_id' => $student->id, 'month' => 12, 'year' => 2026])->assertSessionHasErrors('academic_year_id');
        $this->post('/admin/spp/bills/manual', $data + ['student_id' => $student->id, 'month' => 12, 'year' => 2026, 'amount' => -1])->assertSessionHasErrors('amount');
    }

    public function test_multi_month_payment_total_backdate_and_repeat_protection(): void
    {
        $student = Student::firstOrFail();
        $ids = $student->sppBills()->where('status', 'unpaid')->limit(3)->pluck('id')->all();
        $total = SppBill::whereIn('id', $ids)->sum('amount');
        $data = ['student_id' => $student->id, 'bill_ids' => $ids, 'method' => 'qris', 'paid_at' => '2024-05-20', 'total_amount' => 1, 'received_by' => 999999];
        $this->post('/admin/spp/payments', $data)->assertSessionHasNoErrors();
        $payment = SppPayment::where('receipt_number', 'like', 'KW/2024/05/%')->firstOrFail();
        $this->assertSame((int) $total, $payment->total_amount);
        $this->assertSame(auth()->id(), $payment->received_by);
        $this->assertSame(3, $payment->bills()->count());
        $this->post('/admin/spp/payments', $data)->assertSessionHasErrors('bill_ids');
        $this->assertSame(1, SppPayment::where('receipt_number', 'like', 'KW/2024/05/%')->count());
        $this->get('/admin/spp/payments/'.$payment->id)->assertOk()->assertDontSee('Cetak Kwitansi PDF');
        $this->get('/admin/spp/bills')->assertOk();
        $this->get('/admin/spp/payments')->assertOk();
        $this->get('/admin/spp/payments/create?student_id='.$student->id)->assertOk();
    }

    public function test_invalid_ids_and_proof_cleanup_on_failed_transaction(): void
    {
        $student = Student::firstOrFail();
        $id = $student->sppBills()->where('status', 'unpaid')->value('id');
        $other = Student::whereKeyNot($student->id)->firstOrFail();
        $data = ['student_id' => $student->id, 'bill_ids' => [$id], 'method' => 'cash', 'paid_at' => '2026-11-04'];
        $this->post('/admin/spp/payments', array_replace($data, ['bill_ids' => [$id, $id]]))->assertSessionHasErrors();
        $this->post('/admin/spp/payments', array_replace($data, ['bill_ids' => [$other->sppBills()->value('id')], 'proof_file' => UploadedFile::fake()->image('bukti.png')]))->assertSessionHasErrors('bill_ids');
        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->post('/admin/spp/payments', array_replace($data, ['proof_file' => UploadedFile::fake()->createWithContent('bad.png', '<html>bad</html>')]))->assertSessionHasErrors('proof_file');
        $this->post('/admin/spp/payments', $data + ['proof_file' => UploadedFile::fake()->image('bukti.png')])->assertSessionHasNoErrors();
        $payment = SppPayment::whereNotNull('proof_path')->firstOrFail();
        $this->get('/admin/spp/payments/'.$payment->id.'/proof')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/admin/spp/payments/'.$payment->id.'/proof?path=../secret')->assertNotFound();
        $this->actingAs($other->user)->get('/admin/spp/payments/'.$payment->id.'/proof')->assertForbidden();
    }

    public function test_database_failure_rolls_back_bills_and_removes_new_proof(): void
    {
        $student = Student::firstOrFail();
        $ids = $student->sppBills()->where('status', 'unpaid')->limit(2)->pluck('id')->all();
        $before = SppPayment::count();
        SppBill::updating(fn () => throw new \RuntimeException('failure'));
        try {
            $this->post('/admin/spp/payments', ['student_id' => $student->id, 'bill_ids' => $ids, 'method' => 'transfer', 'paid_at' => '2026-11-04', 'proof_file' => UploadedFile::fake()->image('proof.png')])->assertSessionHasErrors('payment');
            $this->assertSame($before, SppPayment::count());
            $this->assertSame(2, SppBill::whereIn('id', $ids)->where('status', 'unpaid')->count());
            $this->assertCount(0, Storage::disk('local')->allFiles());
        } finally {
            SppBill::flushEventListeners();
        }
    }

    public function test_mutations_deny_guests_guru_and_students(): void
    {
        auth()->logout();
        $this->post('/admin/spp/payments')->assertRedirect('/login');
        foreach (['guru', 'siswa'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            foreach (['/admin/spp/payments', '/admin/spp/bills/manual', '/admin/spp/bills/generate-mass'] as $url) {
                $this->post($url)->assertForbidden();
            }
        }
    }

    public function test_operational_views_and_visual_snapshots(): void
    {
        $student = Student::firstOrFail();
        $urls = ['bills' => '/admin/spp/bills', 'form' => '/admin/spp/payments/create?student_id='.$student->id, 'payments' => '/admin/spp/payments', 'detail' => '/admin/spp/payments/'.$student->payments()->value('id')];
        foreach ($urls as $name => $url) {
            $response = $this->get($url)->assertOk();
            if ($dir = getenv('SPP_PREVIEW_DIR')) {
                $m = json_decode(file_get_contents(public_path('build/manifest.json')), true);
                $html = str_replace('</head>', '<style>'.file_get_contents(public_path('build/'.$m['resources/css/app.css']['file'])).'</style></head>', $response->getContent());
                $html = str_replace('</body>', '<script type="module">'.file_get_contents(public_path('build/'.$m['resources/js/app.js']['file'])).'</script></body>', $html);
                file_put_contents($dir.'/'.$name.'.html', $html);
            }
        }
    }
}
