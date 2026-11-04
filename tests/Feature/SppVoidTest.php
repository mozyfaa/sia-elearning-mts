<?php

namespace Tests\Feature;

use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\Student;
use App\Models\User;
use App\Services\RecordSppPayment;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SppVoidTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true]);
        $this->seed([UserSeeder::class, AcademicDataSeeder::class, ExampleStudentSeeder::class]);
        Storage::fake('local');
        $this->withoutVite();
        $this->actingAs(User::where('role', 'superadmin')->firstOrFail());
    }

    private function payment(): SppPayment
    {
        return SppPayment::firstOrFail();
    }

    private function url($payment): string
    {
        return '/admin/spp/payments/'.$payment->id;
    }

    private function cancel($payment, array $input = [])
    {
        return $this->patch($this->url($payment).'/void', array_merge(['void_reason' => 'Salah pencatatan.'], $input));
    }

    public function test_authorization_and_reason_validation(): void
    {
        $p = $this->payment();
        auth()->logout();
        $this->cancel($p)->assertRedirect('/login');
        foreach (['admin', 'guru', 'siswa'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            $this->cancel($p)->assertForbidden();
        }
        $super = User::where('role', 'superadmin')->firstOrFail();
        $this->actingAs($super);
        foreach ([null, '', " \t\n", "\u{00A0}", [], str_repeat('x', 501)] as $bad) {
            $this->cancel($p, ['void_reason' => $bad])->assertSessionHasErrors('void_reason');
            $this->assertFalse($p->fresh()->isVoided());
        }
        $this->post($this->url($p).'/void')->assertMethodNotAllowed();
        $super->update(['is_active' => false]);
        $this->cancel($p)->assertRedirect('/login');
    }

    public function test_void_restores_all_bills_preserves_history_and_blocks_stale_requests(): void
    {
        $p = $this->payment();
        $data = $p->only(['id', 'receipt_number', 'student_id', 'total_amount', 'method', 'paid_at', 'proof_path', 'note', 'received_by', 'created_at']);
        $bills = $p->bills()->orderBy('id')->get();
        $this->cancel($p, ['voided_by' => 9999, 'total_amount' => 1, 'voided_at' => '2000-01-01'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertEquals($data, $p->only(array_keys($data)));
        $this->assertSame(auth()->id(), $p->voided_by);
        $this->assertNotNull($p->voided_at);
        $this->assertFalse($p->canBePrinted());
        $this->assertCount(0, $p->bills);
        foreach ($bills as $bill) {
            $old = $bill->only(['student_id', 'month', 'year', 'academic_year_id', 'amount', 'due_date']);
            $bill->refresh();
            $this->assertEquals($old, $bill->only(array_keys($old)));
            $this->assertSame('unpaid', $bill->status->value);
            $this->assertNull($bill->paid_at);
            $this->assertNull($bill->spp_payment_id);
        }
        $metadata = $p->only(['voided_by', 'voided_at', 'void_reason']);
        $this->cancel($p, ['void_reason' => 'Ubah alasan'])->assertSessionHasErrors('void');
        $this->assertEquals($metadata, $p->fresh()->only(array_keys($metadata)));
        $this->get($this->url($p))->assertOk()->assertSee('Rincian bulan pembayaran lama tidak tersedia')->assertDontSee('void-payment-form');
        $this->get('/admin/spp/payments?status=void')->assertOk()->assertSee($p->receipt_number)->assertSee('Dibatalkan');
    }

    public function test_inconsistent_financial_records_fail_without_changes(): void
    {
        $p = $this->payment();
        $bill = $p->bills()->firstOrFail();
        $other = $p->student->replicate();
        $other->user_id = User::factory()->create(['role' => 'siswa', 'is_active' => true])->id;
        $other->nis = '20990001';
        $other->nisn = '9999999999';
        $other->save();
        foreach (['status' => 'unpaid', 'student_id' => $other->id, 'amount' => 1, 'spp_payment_id' => null] as $field => $value) {
            $old = $bill->$field;
            $bill->update([$field => $value]);
            $this->cancel($p)->assertSessionHasErrors('void');
            $this->assertFalse($p->fresh()->isVoided());
            $bill->update([$field => $old]);
        }
        $p->bills()->update(['spp_payment_id' => null]);
        $this->cancel($p)->assertSessionHasErrors('void');
        $this->assertFalse($p->fresh()->isVoided());
    }

    public function test_partial_save_failure_rolls_back_payment_and_all_bills(): void
    {
        $p = $this->payment();
        $before = $p->bills()->orderBy('id')->get()->toArray();
        $counter = 0;
        SppBill::updating(function () use (&$counter) {
            if (++$counter === 2) {
                throw new \RuntimeException('SQL secret failure');
            }
        });
        try {
            $this->cancel($p)->assertSessionHasErrors('void');
            $this->assertFalse($p->fresh()->isVoided());
            $this->assertNull($p->fresh()->void_reason);
            $this->assertSame($before, $p->bills()->orderBy('id')->get()->toArray());
            $this->assertStringNotContainsString('SQL', session('errors')->first('void'));
        } finally {
            SppBill::flushEventListeners();
        }
    }

    public function test_private_proof_is_preserved_and_repayment_allocates_new_receipt(): void
    {
        $p = $this->payment();
        $path = UploadedFile::fake()->image('proof.png')->store('spp_proofs/'.$p->student_id, 'local');
        $p->update(['proof_path' => $path]);
        $ids = $p->bills()->pluck('id')->all();
        $this->cancel($p)->assertSessionHasNoErrors();
        $this->assertSame($path, $p->fresh()->proof_path);
        Storage::disk('local')->assertExists($path);
        $this->get($this->url($p).'/proof')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($this->url($p).'/proof?path=../x')->assertNotFound();
        $metadata = $p->fresh()->getAttributes();
        $new = app(RecordSppPayment::class)->record(['student_id' => $p->student_id, 'bill_ids' => $ids, 'method' => 'cash', 'paid_at' => $p->paid_at->toDateString()], auth()->id());
        $this->assertNotSame($p->receipt_number, $new->receipt_number);
        $this->assertCount(count($ids), $new->bills);
        $this->assertSame($metadata, $p->fresh()->getAttributes());
        foreach (['admin', 'guru', 'siswa'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            $response = $this->get($this->url($p).'/proof');
            $role === 'admin' ? $response->assertOk() : $response->assertForbidden();
        }
        auth()->logout();
        $this->get($this->url($p).'/proof')->assertRedirect('/login');
    }

    public function test_status_boundaries_and_portals_reflect_void(): void
    {
        $this->travelTo(Carbon::parse('2026-07-10 12:00:00'));
        $p = $this->payment();
        $bills = $p->bills()->get();
        $bills[0]->update(['due_date' => today()->subDay()]);
        $bills[1]->update(['due_date' => today()]);
        $this->cancel($p)->assertSessionHasNoErrors();
        $this->assertSame('Menunggak', $bills[0]->fresh()->status_label);
        $this->assertSame('Belum Lunas', $bills[1]->fresh()->status_label);
        $bills[1]->update(['due_date' => today()->addDay()]);
        $this->assertSame('Belum Lunas', $bills[1]->fresh()->status_label);
        $this->actingAs($p->student->user)->get('/siswa/spp')->assertOk()->assertSee('Menunggak');
        $this->actingAs(User::where('role', 'guru')->firstOrFail())->get('/guru/classes/'.$p->student->classroom_id.'/students/'.$p->student_id)->assertOk()->assertSee('Menunggak')->assertDontSee($p->receipt_number);
    }

    public function test_views_for_visual_review(): void
    {
        $p = $this->payment();
        $this->capture('before', $this->get($this->url($p))->assertOk()->assertSee('Batalkan Pembayaran'));
        $this->from($this->url($p))->cancel($p, ['void_reason' => ''])->assertSessionHasErrors('void_reason');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->capture('validation', $this->get($this->url($p))->assertSee('Alasan pembatalan wajib diisi.'));
        $this->cancel($p, ['void_reason' => '<script>Kesalahan</script>'])->assertSessionHasNoErrors();
        $this->capture('after', $this->get($this->url($p))->assertOk()->assertDontSee('<script>Kesalahan</script>', false));
        $this->capture('list', $this->get('/admin/spp/payments?status=void')->assertOk());
        $this->capture('empty', $this->get('/admin/spp/payments?search=TidakAdaTransaksi')->assertOk());
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->get($this->url(SppPayment::whereNull('voided_at')->firstOrFail()))->assertDontSee('void-payment-form');
    }

    private function capture($name, $response): void
    {
        if ($dir = getenv('VOID_PREVIEW_DIR')) {
            $m = json_decode(file_get_contents(public_path('build/manifest.json')), true);
            $html = str_replace('</head>', '<style>'.file_get_contents(public_path('build/'.$m['resources/css/app.css']['file'])).'</style></head>', $response->getContent());
            $html = str_replace('</body>', '<script type="module">'.file_get_contents(public_path('build/'.$m['resources/js/app.js']['file'])).'</script></body>', $html);
            file_put_contents($dir.'/'.$name.'.html', $html);
        }
    }

    public function test_single_month_void_and_missing_paid_timestamp(): void
    {
        $student = Student::firstOrFail();
        $id = $student->sppBills()->where('status', 'unpaid')->value('id');
        $payment = app(RecordSppPayment::class)->record(['student_id' => $student->id, 'bill_ids' => [$id], 'method' => 'cash', 'paid_at' => '2026-11-04'], auth()->id());
        $bill = $payment->bills()->firstOrFail();
        $bill->update(['paid_at' => null]);
        $this->cancel($payment)->assertSessionHasErrors('void');
        $bill->update(['paid_at' => now()]);
        $this->cancel($payment)->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $bill->fresh()->status->value);
        $this->assertNull($bill->fresh()->spp_payment_id);
        $this->assertSame(4, SppPayment::count());
    }
}
