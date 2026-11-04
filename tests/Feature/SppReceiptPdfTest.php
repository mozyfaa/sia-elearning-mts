<?php

namespace Tests\Feature;

use App\Models\SchoolProfile;
use App\Models\SppPayment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class SppReceiptPdfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true]);
        $this->seed([UserSeeder::class, AcademicDataSeeder::class, ExampleStudentSeeder::class, SchoolProfileSeeder::class]);
        $this->withoutVite();
    }

    public function test_multi_month_actual_a5_private_pdf_and_read_only(): void
    {
        $p = SppPayment::firstOrFail();
        $snapshot = fn () => [$p->fresh()->getAttributes(), $p->bills()->orderBy('id')->get()->toArray(), $p->student->getAttributes()];
        $before = $snapshot();
        foreach (['admin', 'superadmin', 'siswa'] as $role) {
            $user = $role === 'siswa' ? $p->student->user : User::where('role', $role)->firstOrFail();
            $url = $role === 'siswa' ? '/siswa/spp/kwitansi/'.$p->id : '/admin/spp/payments/'.$p->id.'/receipt';
            $response = $this->actingAs($user)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            preg_match('~/MediaBox \\[0\\.000 0\\.000 ([0-9.]+) ([0-9.]+)\\]~', $response->getContent(), $box);
            $this->assertEqualsWithDelta(595.28, (float) ($box[1] ?? 0), 0.05);
            $this->assertEqualsWithDelta(419.53, (float) ($box[2] ?? 0), 0.05);
            $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
            $this->assertStringNotContainsString('KW/', $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertEquals($before, $snapshot());
            if ($dir = getenv('PDF_PREVIEW_DIR')) {
                file_put_contents($dir.'/receipt.pdf', $response->getContent());
            }
        }
        $this->captureUi('student-ui', $this->get('/siswa/spp/riwayat')->assertOk()->assertSee('Unduh PDF'));
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->captureUi('admin-ui', $this->get('/admin/spp/payments/'.$p->id)->assertOk()->assertSee('Unduh Kwitansi PDF'));
        $html = view('pdf.spp-receipt', ['sppPayment' => $p->load(['bills', 'student.classroom', 'receiver']), 'school' => SchoolProfile::first()])->render();
        foreach ([$p->receipt_number, $p->student->nis, $p->method->label(), $p->receiver->name, 'Stempel', 'Kelas Saat Dicetak'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_void_and_idor_fail_for_every_actor(): void
    {
        $p = SppPayment::firstOrFail();
        $adminUrl = '/admin/spp/payments/'.$p->id.'/receipt';
        $studentUrl = '/siswa/spp/kwitansi/'.$p->id;
        $this->get($adminUrl)->assertRedirect('/login');
        $this->get($studentUrl)->assertRedirect('/login');
        $other = Student::whereKeyNot($p->student_id)->firstOrFail();
        $this->actingAs($other->user)->get($studentUrl)->assertForbidden();
        $this->get($adminUrl)->assertForbidden();
        $this->actingAs(User::where('role', 'guru')->firstOrFail())->get($adminUrl)->assertForbidden();
        $this->get($studentUrl)->assertForbidden();
        $p->update(['voided_at' => now()]);
        foreach (['admin', 'superadmin'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail())->get($adminUrl)->assertForbidden();
        }
        $this->actingAs($p->student->user)->get($studentUrl)->assertForbidden();
        $this->actingAs(User::where('role', 'superadmin')->firstOrFail());
        $this->captureUi('void-ui', $this->get('/admin/spp/payments/'.$p->id)->assertDontSee('Unduh Kwitansi PDF'));
    }

    public function test_inconsistent_bills_rejected_and_single_bill_supported(): void
    {
        $p = SppPayment::firstOrFail();
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $url = '/admin/spp/payments/'.$p->id.'/receipt';
        $amount = $p->total_amount;
        $p->update(['total_amount' => 1]);
        $this->get($url)->assertStatus(409);
        $p->update(['total_amount' => $amount]);
        $bill = $p->bills()->first();
        $bill->update(['status' => 'unpaid']);
        $this->get($url)->assertStatus(409);
        $bill->update(['status' => 'paid']);
        $bill->update(['spp_payment_id' => null]);
        $this->get($url)->assertStatus(409);
        $p->update(['total_amount' => $p->bills()->sum('amount')]);
        $this->get($url)->assertOk();
        $p->bills()->update(['spp_payment_id' => null]);
        $this->get($url)->assertStatus(409);
    }

    public function test_inactive_student_access_and_long_multi_month_document(): void
    {
        $p = SppPayment::firstOrFail();
        $s = $p->student;
        $this->actingAs($s->user);
        $s->update(['status' => 'inactive']);
        $this->get('/siswa/spp/kwitansi/'.$p->id)->assertRedirect('/siswa/ppdb');
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $s->sppBills()->update(['spp_payment_id' => $p->id, 'status' => 'paid', 'paid_at' => now()]);
        $p->update(['total_amount' => $s->sppBills()->sum('amount')]);
        $response = $this->get('/admin/spp/payments/'.$p->id.'/receipt')->assertOk();
        if ($dir = getenv('PDF_PREVIEW_DIR')) {
            file_put_contents($dir.'/receipt-12.pdf', $response->getContent());
        }
    }

    public function test_void_committed_during_rendering_blocks_the_pdf_response(): void
    {
        $payment = SppPayment::firstOrFail();
        View::composer('pdf.spp-receipt', function () use ($payment) {
            $payment->update(['voided_at' => now()]);
        });
        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->get('/admin/spp/payments/'.$payment->id.'/receipt')->assertForbidden();
    }

    private function captureUi(string $name, $response): void
    {
        if ($dir = getenv('PDF_PREVIEW_DIR')) {
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
            $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
            $js = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));
            $html = str_replace('</head>', '<style>'.$css.'</style></head>', $response->getContent());
            file_put_contents($dir.'/'.$name.'.html', str_replace('</body>', '<script type="module">'.$js.'</script></body>', $html));
        }
    }
}
