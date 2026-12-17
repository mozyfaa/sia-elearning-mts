<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\SppPayment;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportData;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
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
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-05 12:00:00'));
    }

    public function test_profile_cannot_bypass_superadmin_self_deletion_guard(): void
    {
        $user = User::where('role', UserRole::SUPERADMIN)->firstOrFail();
        $this->actingAs($user)->from('/profile')->delete('/profile', ['password' => config('demo.seeder_password')])
            ->assertRedirect('/profile')->assertSessionHasErrorsIn('userDeletion', 'account');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'superadmin']);
    }

    public function test_profile_deletion_referenced_by_student_fails_cleanly_and_keeps_session(): void
    {
        $user = Student::firstOrFail()->user;
        $this->actingAs($user)->from('/profile')->delete('/profile', ['password' => config('demo.seeder_password')])
            ->assertRedirect('/profile')->assertSessionHasErrorsIn('userDeletion', 'account');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_student_financial_summary_and_receipt_link_match_stored_enum_values(): void
    {
        $s = Student::firstOrFail();
        $payment = $s->payments()->firstOrFail();
        $total = (int) $s->sppBills()->sum('amount');
        $paid = (int) $s->sppBills()->where('status', 'paid')->sum('amount');
        $overdue = app(ReportData::class)->summary('arrears', ['student_id' => $s->id])['Total Tunggakan (Rp)'];
        $this->assertGreaterThan(0, $paid);
        $this->assertGreaterThan(0, $overdue);
        $r = $this->actingAs($s->user)->get('/siswa/spp')->assertOk()
            ->assertViewHas('totalPaid', $paid)->assertViewHas('totalRemaining', $total - $paid)
            ->assertViewHas('totalOverdue', $overdue);
        $r->assertSee(route('siswa.spp.receipt', $payment), false);
        $this->assertSame($payment->bills()->count() + 1, substr_count($r->getContent(), route('siswa.spp.receipt', $payment)));
        $payment->update(['voided_at' => now()]);
        $this->get('/siswa/spp')->assertDontSee(route('siswa.spp.receipt', $payment), false);
    }

    public function test_profile_update_cannot_change_role_active_state_or_other_user(): void
    {
        $user = Student::firstOrFail()->user;
        $other = User::where('role', UserRole::SUPERADMIN)->firstOrFail();
        $this->actingAs($user)->patch('/profile', ['name' => 'Nama Aman', 'email' => $user->email,
            'role' => 'superadmin', 'is_active' => false, 'user_id' => $other->id])->assertRedirect('/profile');
        $this->assertSame(UserRole::SISWA, $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);
        $this->assertNotSame('Nama Aman', $other->fresh()->name);
    }

    public function test_error_pages_are_indonesian_and_do_not_disclose_internal_exceptions(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/__audit/forbidden', fn () => abort(403, 'PRIVATE_INTERNAL_ROLE'));
        Route::middleware('web')->get('/__audit/failed', fn () => throw new \RuntimeException('SQL_SECRET_INTERNAL_PATH'));
        foreach (['/__audit/forbidden' => 403, '/__audit/missing' => 404, '/__audit/failed' => 500] as $url => $status) {
            $r = $this->get($url)->assertStatus($status)->assertSee('lang="id"', false);
            foreach (['PRIVATE_INTERNAL_ROLE', 'SQL_SECRET_INTERNAL_PATH', 'Stack trace', base_path()] as $secret) {
                $r->assertDontSee($secret);
            }
            $this->capture((string) $status, $r);
        }
    }

    public function test_real_csrf_middleware_rejects_missing_token_and_accepts_valid_token(): void
    {
        config(['app.debug' => false]);
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        Route::middleware('web')->post('/__audit/csrf', fn () => response('Permintaan sah'));
        $r = $this->post('/__audit/csrf')->assertStatus(419)->assertSee('Kedaluwarsa');
        $this->capture('419', $r);
        $this->withCookie(config('session.cookie'), session()->getId());
        $token = session()->token();
        $this->post('/__audit/csrf', ['_token' => $token])->assertOk()->assertSee('Permintaan sah');
    }

    public function test_larger_fixture_keeps_dashboard_queries_bounded_and_exports_multiple_chunks(): void
    {
        $admin = User::where('role', UserRole::ADMIN)->firstOrFail();
        $this->actingAs($admin);
        $countQueries = function () {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get('/admin')->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };
        $before = $countQueries();
        $source = Student::firstOrFail();
        for ($i = 0; $i < 120; $i++) {
            if ($i % 30 === 0) {
                $room = Classroom::create(['name' => 'Beban '.($i / 30), 'academic_year_id' => $source->entry_academic_year_id, 'grade_level' => 7, 'capacity' => 32]);
            }
            $user = User::factory()->create();
            $student = $source->replicate();
            $student->fill(['user_id' => $user->id, 'classroom_id' => $room->id, 'nis' => '2026'.sprintf('%04d', $i + 100), 'nisn' => sprintf('%010d', $i + 100), 'full_name' => 'Siswa Beban '.$i, 'ppdb_registration_id' => null])->save();
            $payment = SppPayment::create(['student_id' => $student->id, 'receipt_number' => 'KW/AUDIT/'.$i, 'total_amount' => 1000, 'method' => 'cash', 'paid_at' => today(), 'received_by' => $admin->id]);
            $student->sppBills()->create(['academic_year_id' => $source->entry_academic_year_id, 'month' => 11, 'year' => 2026, 'amount' => 1000, 'due_date' => '2026-11-01', 'status' => 'paid', 'paid_at' => now(), 'spp_payment_id' => $payment->id]);
        }
        $after = $countQueries();
        $this->assertLessThanOrEqual($before + 3, $after);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $start = microtime(true);
        $r = $this->get('/admin/reports/payments/export')->assertOk();
        $elapsed = round((microtime(true) - $start) * 1000);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThan(30, $queryCount);
        $file = $r->baseResponse->getFile()->getPathname();
        try {
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame(127, $sheet->getHighestDataRow());
            $sum = 0;
            for ($row = 5; $row <= 127; $row++) {
                $sum += $sheet->getCell('H'.$row)->getValue();
            }
            $this->assertSame(app(ReportData::class)->summary('payments', [])['Pemasukan Sah (Rp)'], $sum);
        } finally {
            unlink($file);
        }
        if ($dir = getenv('AUDIT_PREVIEW_DIR')) {
            file_put_contents($dir.'/performance.json', json_encode(['students' => Student::count(), 'payments' => SppPayment::count(), 'dashboard_before' => $before, 'dashboard_after' => $after, 'export_queries' => $queryCount, 'export_ms' => $elapsed, 'php_peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1)]));
        }
    }

    public function test_representative_pages_for_visual_audit(): void
    {
        $pages = ['/', '/profil', '/berita', '/ppdb', '/ppdb/daftar', '/login'];
        foreach ($pages as $i => $url) {
            $this->capture('public-'.$i, $this->get($url)->assertOk());
        }
        $this->actingAs(User::where('role', UserRole::SUPERADMIN)->firstOrFail());
        foreach (['/admin', '/admin/ppdb/registrations', '/admin/students', '/admin/spp/bills', '/admin/spp/payments',
            '/admin/spp/payments/create?student_id=1', '/admin/spp/payments/1', '/admin/reports/payments', '/admin/reports/arrears', '/admin/reports/ppdb'] as $i => $url) {
            $this->capture('admin-'.$i, $this->get($url)->assertOk());
        }
        $guru = User::where('role', UserRole::GURU)->firstOrFail();
        $room = $guru->homeroomClassrooms()->firstOrFail();
        $s = $room->students()->firstOrFail();
        $this->actingAs($guru);
        foreach (['/guru', '/guru/classes', '/guru/classes/'.$room->id, '/guru/classes/'.$room->id.'/students/'.$s->id] as $i => $url) {
            $this->capture('guru-'.$i, $this->get($url)->assertOk());
        }
        $this->actingAs($s->user);
        foreach (['/siswa', '/siswa/spp', '/siswa/spp/riwayat', '/siswa/profil', '/profile'] as $i => $url) {
            $this->capture('siswa-'.$i, $this->get($url)->assertOk());
        }
    }

    private function capture(string $name, $response): void
    {
        if (! $dir = getenv('AUDIT_PREVIEW_DIR')) {
            return;
        }
        $m = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $html = str_replace('</head>', '<style>'.file_get_contents(public_path('build/'.$m['resources/css/app.css']['file'])).'</style></head>', $response->getContent());
        $html = str_replace('</body>', '<script type="module">'.file_get_contents(public_path('build/'.$m['resources/js/app.js']['file'])).'</script></body>', $html);
        file_put_contents($dir.'/'.$name.'.html', $html);
    }
}
