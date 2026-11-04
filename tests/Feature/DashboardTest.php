<?php

namespace Tests\Feature;

use App\Enums\PpdbRegistrationStatus;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\SppPayment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ReportData;
use App\Services\VoidSppPayment;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardTest extends TestCase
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
        $this->travelTo(Carbon::parse('2026-07-10 12:00:00'));
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        Storage::fake('local');
    }

    private function registration(array $overrides = []): PpdbRegistration
    {
        $source = Student::firstOrFail();
        $n = PpdbRegistration::count() + 1;
        $user = User::create(['name' => 'Pendaftar '.$n, 'email' => 'pendaftar'.$n.'@example.test', 'password' => 'isolated-fixture-pass-2026', 'role' => 'siswa', 'is_active' => true]);

        return PpdbRegistration::create(array_merge($source->only(['gender', 'birth_place', 'birth_date', 'address', 'phone', 'father_name', 'mother_name', 'guardian_phone', 'ppdb_wave_id', 'ppdb_track_id']), [
            'user_id' => $user->id, 'full_name' => $user->name, 'nisn' => sprintf('%010d', 9000 + $n),
            'registration_number' => 'REG/UJI/'.$n, 'academic_year_id' => $source->entry_academic_year_id,
            'nik' => '1234567890123456', 'family_card_number' => '9876543210987654',
            'previous_school' => 'MI Uji', 'graduation_year' => 2026, 'father_job' => 'Petani',
            'mother_job' => 'Petani', 'status' => 'waiting_verification', 'submitted_at' => now(),
        ], $overrides));
    }

    private function chart($response, string $name): array
    {
        preg_match('/data-dashboard-chart="'.$name.'" data-chart="([^"]*)"/', $response->getContent(), $match);
        $this->assertNotEmpty($match);

        return json_decode(html_entity_decode($match[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_admin_metrics_periods_and_limited_recent_activity(): void
    {
        Student::firstOrFail()->update(['status' => 'inactive']);
        Student::orderBy('id')->skip(1)->first()->user->update(['is_active' => false]);
        $old = AcademicYear::create(['name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        Classroom::create(['academic_year_id' => $old->id, 'name' => 'Kelas Historis', 'grade_level' => 7, 'capacity' => 30]);
        $waiting = $this->registration();
        $accepted = $this->registration(['status' => 'accepted']);
        $this->registration(['academic_year_id' => $old->id]);
        $sum = (int) SppPayment::sum('total_amount');
        $r = $this->get('/admin')->assertOk()
            ->assertViewHas('activeStudentsCount', 2)
            ->assertViewHas('teachersCount', Teacher::count())
            ->assertViewHas('classroomsCount', 3)
            ->assertViewHas('ppdbApplicantsCount', 2)
            ->assertViewHas('monthlyIncome', $sum)
            ->assertViewHas('pendingRegistrations', fn ($rows) => $rows->modelKeys() === [$waiting->id])
            ->assertSee($waiting->registration_number)->assertDontSee($accepted->registration_number);
        $this->assertSame($sum, array_sum($this->chart($r, 'revenue')['datasets'][0]['data']));
        $this->get('/admin?academic_year_id='.$old->id)->assertViewHas('classroomsCount', 1)->assertViewHas('ppdbApplicantsCount', 1)->assertViewHas('monthlyIncome', $sum);
        $this->registration();
        Student::firstOrFail()->update(['status' => 'active']);
        $this->get('/admin')->assertViewHas('ppdbApplicantsCount', 3)->assertViewHas('activeStudentsCount', 3);
    }

    public function test_ppdb_chart_dynamic_categories_zeroes_documents_and_safe_json(): void
    {
        $registration = $this->registration();
        $this->registration(['status' => 'rejected']);
        foreach (['photo', 'birth_certificate'] as $type) {
            $registration->documents()->create(['type' => $type, 'file_path' => 'private/'.$type, 'original_name' => $type, 'status' => 'pending']);
        }
        $label = '</script><script>alert("x")</script>';
        $registration->wave->update(['name' => $label]);
        $extra = PpdbTrack::create(['name' => 'Jalur Tambahan', 'code' => 'UJI', 'requires_kip' => false]);
        $r = $this->get('/admin')->assertOk()->assertDontSee($label, false);
        $chart = $this->chart($r, 'ppdb');
        $this->assertContains($label, $chart['labels']);
        $this->assertSame(2, array_sum(array_merge(...array_column($chart['datasets'], 'data'))));
        $this->assertSame([0, 0, 0], collect($chart['datasets'])->firstWhere('label', $extra->name)['data']);
        $this->assertStringNotContainsString($registration->nik, json_encode($chart));
        $this->assertStringNotContainsString($registration->family_card_number, json_encode($chart));
        $old = AcademicYear::create(['name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $r = $this->get('/admin?academic_year_id='.$old->id)->assertOk()->assertSee('Belum ada data pendaftar untuk periode ini');
        $this->assertSame([], $this->chart($r, 'ppdb')['labels']);
    }

    public function test_income_chart_matches_report_and_refreshes_after_payment_and_actual_void(): void
    {
        $report = app(ReportData::class);
        $payment = SppPayment::firstOrFail();
        $payment->update(['paid_at' => '2025-12-31']);
        $r = $this->get('/admin?calendar_year=2026')->assertOk();
        $values = $this->chart($r, 'revenue')['datasets'][0]['data'];
        $this->assertCount(12, $values);
        $this->assertSame(0, $values[0]);
        $this->assertSame($report->summary('payments', ['start_date' => '2026-01-01', 'end_date' => '2026-12-31'])['Pemasukan Sah (Rp)'], array_sum($values));
        $this->assertSame($payment->total_amount, $this->chart($this->get('/admin?calendar_year=2025'), 'revenue')['datasets'][0]['data'][11]);
        $new = $payment->replicate();
        $new->receipt_number = 'KW/UJI/REALTIME';
        $new->paid_at = '2026-07-10';
        $new->save();
        $this->get('/admin')->assertViewHas('monthlyIncome', array_sum($values) + $new->total_amount);
        $voidable = SppPayment::whereKeyNot($payment->id)->whereKeyNot($new->id)->firstOrFail();
        $restored = (int) $voidable->bills()->where('due_date', '<', today()->toDateString())->sum('amount');
        $beforeDebt = $report->summary('arrears', [])['Total Tunggakan (Rp)'];
        app(VoidSppPayment::class)->void($voidable, User::where('role', 'superadmin')->firstOrFail(), 'Uji dasbor');
        $r = $this->get('/admin')->assertOk()->assertViewHas('monthlyIncome', array_sum($values) + $new->total_amount - $voidable->total_amount)
            ->assertViewHas('totalArrears', $beforeDebt + $restored)
            ->assertViewHas('recentPayments', fn ($rows) => ! $rows->contains('id', $voidable->id));
        $this->assertSame($r->viewData('monthlyIncome'), array_sum($this->chart($r, 'revenue')['datasets'][0]['data']));
        $this->assertGreaterThanOrEqual(0, min($this->chart($r, 'revenue')['datasets'][0]['data']));
    }

    public function test_arrears_exclude_due_today_future_paid_and_include_inactive_snapshots(): void
    {
        $student = Student::firstOrFail();
        $student->update(['status' => 'inactive']);
        $student->sppBills()->where('status', 'unpaid')->update(['due_date' => '2027-01-01']);
        $bills = $student->sppBills()->where('status', 'unpaid')->limit(3)->get();
        foreach ([-1, 0, 1] as $i => $offset) {
            $bills[$i]->update(['due_date' => today()->addDays($offset), 'amount' => 123456]);
        }
        $this->get('/admin')->assertViewHas('totalArrears', 123456);
        $this->assertSame(123456, app(ReportData::class)->summary('arrears', [])['Total Tunggakan (Rp)']);
    }

    public function test_guru_ownership_distinct_arrears_capacity_history_and_transfer_refresh(): void
    {
        $this->travelTo(Carbon::parse('2027-07-01'));
        $guru = User::where('role', 'guru')->firstOrFail();
        $room = $guru->homeroomClassrooms()->firstOrFail();
        $student = $room->students()->firstOrFail();
        $student->update(['status' => 'inactive']);
        $other = Classroom::whereKeyNot($room->id)->firstOrFail();
        $this->actingAs($guru)->get('/guru?classroom_id='.$other->id)->assertOk()
            ->assertViewHas('totalStudents', 1)->assertViewHas('activeStudents', 0)
            ->assertViewHas('arrears', fn ($rows) => (int) $rows[$room->id]->student_count === 1 && (int) $rows[$room->id]->bill_count === 10)
            ->assertDontSee('href="'.route('guru.classes.show', $other).'"', false);
        $this->get('/guru/classes/'.$other->id)->assertForbidden();
        $other->update(['homeroom_teacher_id' => $guru->id]);
        $room->academicYear->update(['is_active' => false]);
        $this->get('/guru')->assertViewHas('classrooms', fn ($rows) => $rows->count() === 2)->assertViewHas('totalStudents', 2)->assertSee('Historis');
        $student->update(['classroom_id' => Classroom::whereKeyNot($room->id)->whereKeyNot($other->id)->firstOrFail()->id]);
        $this->get('/guru')->assertViewHas('totalStudents', 1);
        $guru->homeroomClassrooms()->update(['homeroom_teacher_id' => null]);
        $this->get('/guru')->assertSee('Belum ada kelas ampuan')->assertViewHas('totalArrears', 0);
    }

    public function test_active_student_owns_data_and_all_current_bill_states(): void
    {
        $s = Student::firstOrFail();
        $other = Student::whereKeyNot($s->id)->firstOrFail();
        $this->actingAs($s->user);
        $bill = $s->sppBills()->where('month', 7)->firstOrFail();
        $r = $this->get('/siswa?student_id='.$other->id)->assertOk()->assertViewHas('student', fn ($student) => $student->id === $s->id);
        $this->assertSame($s->payments()->first()->id, $r->viewData('lastPayment')->id);
        $this->assertSame('Lunas', $r->viewData('billThisMonth')->status_label);
        $r->assertSee('Lunas')->assertSee('SPP Juli 2026');
        foreach ([-1 => 'Menunggak', 0 => 'Belum Lunas', 1 => 'Belum Lunas'] as $offset => $label) {
            $bill->update(['status' => 'unpaid', 'due_date' => today()->addDays($offset)]);
            $response = $this->get('/siswa')->assertViewHas('billThisMonth', fn ($b) => $b->status_label === $label)->assertSee($label);
            $this->assertSame((int) app(ReportData::class)->overdueBills(['student_id' => $s->id])->sum('amount'), $response->viewData('totalArrears'));
        }
        $s->payments()->update(['voided_at' => now()]);
        $this->get('/siswa')->assertViewHas('lastPayment', null)->assertSee('Belum ada riwayat pembayaran.');
        $this->travelTo(Carbon::parse('2030-01-01'));
        $this->get('/siswa')->assertSee('Tagihan belum tersedia');
        $s->update(['status' => 'inactive']);
        $this->get('/siswa')->assertViewHas('isActiveStudent', false)->assertViewHas('billThisMonth', null)->assertViewHas('lastPayment', null);
        $this->get('/siswa/spp')->assertRedirect(route('siswa.ppdb.index'));
    }

    public function test_applicant_statuses_documents_revision_notes_and_owner_only(): void
    {
        $reg = $this->registration(['admin_note' => 'Catatan hasil untuk pemilik']);
        $other = $this->registration();
        $doc = $reg->documents()->create(['type' => 'photo', 'status' => 'approved', 'original_name' => 'private.png', 'file_path' => 'ppdb_documents/uji/private.png']);
        Storage::disk('local')->put($doc->file_path, 'synthetic');
        $this->actingAs($reg->user);
        foreach (PpdbRegistrationStatus::cases() as $status) {
            $reg->update(['status' => $status]);
            $r = $this->get('/siswa?registration_id='.$other->id)->assertOk()
                ->assertViewHas('registration', fn ($r) => $r->id === $reg->id)
                ->assertSee($status->label())->assertDontSee($other->registration_number)
                ->assertDontSee($reg->nik)->assertDontSee($reg->family_card_number)->assertDontSee($doc->file_path);
            $this->assertSame(1, $r->viewData('documentProgress')->where('approved', true)->count());
            if (! in_array($status, [PpdbRegistrationStatus::REVISION, PpdbRegistrationStatus::REJECTED], true)) {
                $r->assertDontSee($reg->admin_note);
            }
        }
        $reg->update(['status' => 'revision']);
        $doc->update(['status' => 'rejected', 'note' => 'Foto perlu diganti']);
        $this->capture('revision', $this->get('/siswa')->assertSee('Foto perlu diganti')->assertSee($reg->admin_note)->assertViewHas('documentProgress', fn ($p) => $p->where('ready', true)->count() === 0));
        $this->get('/ppdb/dokumen/'.$other->documents()->create(['type' => 'photo', 'status' => 'pending', 'file_path' => 'other/private.png', 'original_name' => 'private.png'])->id)->assertForbidden();
    }

    public function test_empty_database_and_no_active_year_are_safe(): void
    {
        // This separate connection exists only in memory; never resets the primary database.
        config(['database.connections.dashboard_empty' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('dashboard_empty');
        $this->artisan('migrate', ['--force' => true]);
        $admin = User::create(['name' => 'Admin Kosong', 'email' => 'empty@example.test', 'password' => 'isolated-fixture-pass-2026', 'role' => 'admin', 'is_active' => true]);
        $response = $this->actingAs($admin)->get('/admin')->assertOk()->assertViewHas('monthlyIncome', 0)->assertViewHas('totalArrears', 0)
            ->assertViewHas('selectedYear', null)->assertViewHas('activeStudentsCount', 0)->assertViewHas('teachersCount', 0)
            ->assertSee('Belum ada data pendaftar untuk periode ini')->assertSee('Belum ada pembayaran sah untuk periode ini');
        $this->capture('empty', $response);
        DB::setDefaultConnection('sqlite');
    }

    public function test_no_active_year_and_all_void_payments_have_honest_empty_states(): void
    {
        $registration = $this->registration();
        AcademicYear::query()->update(['is_active' => false]);
        $this->get('/admin')->assertOk()->assertViewHas('selectedYear', null)
            ->assertViewHas('classroomsCount', 0)->assertViewHas('ppdbApplicantsCount', 0)
            ->assertViewHas('pendingRegistrations', fn ($rows) => $rows->isEmpty());
        $this->get('/admin?academic_year_id='.$registration->academic_year_id)->assertViewHas('ppdbApplicantsCount', 1);
        SppPayment::query()->update(['voided_at' => now()]);
        $r = $this->get('/admin')->assertOk()->assertViewHas('monthlyIncome', 0)
            ->assertViewHas('recentPayments', fn ($rows) => $rows->isEmpty())->assertSee('Belum ada pembayaran sah untuk periode ini');
        $this->assertSame(array_fill(0, 12, 0), $this->chart($r, 'revenue')['datasets'][0]['data']);
    }

    public function test_invalid_html_filter_returns_to_clean_dashboard_with_errors(): void
    {
        $this->from('/admin?calendar_year=bad')->get('/admin?calendar_year=bad')
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasErrors('calendar_year');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get('/admin')->assertOk()->assertSee('tahun kalender harus berupa bilangan bulat.');
    }

    public function test_role_matrix_inactive_accounts_filter_validation_and_read_only(): void
    {
        $reg = $this->registration();
        $snapshot = fn () => collect(['students', 'classrooms', 'ppdb_registrations', 'ppdb_documents', 'spp_bills', 'spp_payments', 'spp_tariffs'])->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()->toJson()])->all();
        $before = $snapshot();
        auth()->logout();
        foreach (['/admin', '/guru', '/siswa'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['superadmin', 'admin', 'guru', 'siswa'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            foreach (['/admin' => ['admin', 'superadmin'], '/guru' => ['guru'], '/siswa' => ['siswa']] as $url => $allowed) {
                $response = $this->get($url);
                in_array($role, $allowed, true) ? $response->assertOk() : $response->assertForbidden();
            }
        }
        $this->actingAs($reg->user)->get('/siswa')->assertOk();
        $this->assertSame($before, $snapshot());
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);
        foreach (['calendar_year=bad', 'calendar_year=2101', 'academic_year_id=9999', 'academic_year_id[]=1'] as $filter) {
            $this->getJson('/admin?'.$filter)->assertUnprocessable();
        }
        $admin->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_queries_are_bounded_with_more_payments_registrations_and_students(): void
    {
        $countQueries = function (string $url) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };
        $adminBefore = $countQueries('/admin');
        $source = SppPayment::firstOrFail();
        $student = $source->student;
        for ($i = 0; $i < 35; $i++) {
            $payment = $source->replicate();
            $payment->receipt_number = 'KW/BEBAN/'.$i;
            $payment->save();
            $reg = $this->registration();
            $s = $student->replicate();
            $s->user_id = $reg->user_id;
            $s->nis = 'UJI'.$i;
            $s->nisn = $reg->nisn;
            $s->save();
            $s->sppBills()->create(['academic_year_id' => $s->entry_academic_year_id, 'month' => 6, 'year' => 2026, 'amount' => 100, 'due_date' => '2026-06-01', 'status' => 'unpaid']);
        }
        $after = $countQueries('/admin');
        $this->assertLessThanOrEqual($adminBefore + 3, $after);
        $this->get('/admin')->assertViewHas('recentPayments', fn ($r) => $r->count() === 5)->assertViewHas('pendingRegistrations', fn ($r) => $r->count() === 5);
        $this->actingAs(User::where('role', 'guru')->firstOrFail());
        $guruQueries = $countQueries('/guru');
        $this->assertLessThan(12, $guruQueries);
        if ($dir = getenv('DASHBOARD_PREVIEW_DIR')) {
            file_put_contents($dir.'/queries.json', json_encode(['admin_before' => $adminBefore, 'admin_after' => $after, 'guru' => $guruQueries, 'payments' => SppPayment::count(), 'students' => Student::count(), 'registrations' => PpdbRegistration::count()]));
        }
    }

    public function test_dashboard_views_for_visual_review(): void
    {
        $reg = $this->registration();
        $this->capture('admin', $this->get('/admin')->assertOk());
        $this->actingAs(User::where('role', 'superadmin')->firstOrFail());
        $this->capture('superadmin', $this->get('/admin')->assertOk());
        $this->actingAs(User::where('role', 'guru')->firstOrFail());
        $this->capture('guru', $this->get('/guru')->assertOk());
        $this->actingAs(Student::firstOrFail()->user);
        $this->capture('siswa', $this->get('/siswa')->assertOk());
        $this->actingAs($reg->user);
        $this->capture('pendaftar', $this->get('/siswa')->assertOk());
    }

    private function capture(string $name, $response): void
    {
        if (! $dir = getenv('DASHBOARD_PREVIEW_DIR')) {
            return;
        }
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $html = str_replace('</head>', '<style>'.file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file'])).'</style></head>', $response->getContent());
        $html = str_replace('</body>', '<script type="module">'.file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file'])).'</script></body>', $html);
        file_put_contents($dir.'/'.$name.'.html', $html);
    }
}
