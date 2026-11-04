<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\PpdbRegistration;
use App\Models\SppPayment;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportData;
use App\Services\VoidSppPayment;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true]);
        $this->seed([UserSeeder::class, AcademicDataSeeder::class, ExampleStudentSeeder::class]);
        $this->withoutVite();
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
    }

    private function workbook(string $url)
    {
        $r = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('.xlsx', $r->headers->get('Content-Disposition'));

        $file = $r->baseResponse->getFile()->getPathname();
        try {
            return IOFactory::load($file);
        } finally {
            unlink($file);
        }
    }

    private function registration(array $override = []): PpdbRegistration
    {
        $s = Student::firstOrFail();

        return PpdbRegistration::create(array_merge($s->only(['user_id', 'full_name', 'nisn', 'gender', 'birth_place', 'birth_date', 'address', 'phone', 'father_name', 'mother_name', 'guardian_phone', 'ppdb_wave_id', 'ppdb_track_id']), [
            'registration_number' => 'PPDB-UJI', 'academic_year_id' => $s->entry_academic_year_id, 'nik' => '1234567890123456', 'family_card_number' => '9999999999999999', 'previous_school' => 'MI Uji', 'graduation_year' => 2026, 'father_job' => 'Petani', 'mother_job' => 'Petani', 'status' => 'accepted', 'submitted_at' => now(),
        ], $override));
    }

    public function test_payments_do_not_double_count_and_void_contributes_zero(): void
    {
        $sum = SppPayment::sum('total_amount');
        $response = $this->get('/admin/reports/payments')->assertOk()->assertViewHas('summary', fn ($s) => $s['Pemasukan Sah (Rp)'] === $sum && $s['Transaksi Sah'] === 3);
        $book = $this->workbook('/admin/reports/payments/export');
        $sheet = $book->getActiveSheet();
        $this->assertSame(7, $sheet->getHighestDataRow());
        $this->assertSame('A5', $sheet->getFreezePane());
        $this->assertSame('A4:K7', $sheet->getAutoFilter()->getRange());
        $this->assertEquals($sum, array_sum(array_column(array_slice($sheet->toArray(null, true, false), 4), 7)));
        $payment = SppPayment::firstOrFail();
        $payment->update(['voided_at' => now()]);
        $this->get('/admin/reports/payments?status=all')->assertViewHas('summary', fn ($s) => $s['Pemasukan Sah (Rp)'] === $sum - $payment->total_amount && $s['Transaksi Dibatalkan'] === 1);
        $sheet = $this->workbook('/admin/reports/payments/export?status=all')->getActiveSheet();
        $this->assertSame('Dibatalkan', $sheet->getCell('J5')->getValue());
        $this->assertSame(0, $sheet->getCell('H5')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('H5')->getDataType());
    }

    public function test_cross_academic_year_allocation_is_filtered_amount_only(): void
    {
        $p = SppPayment::firstOrFail();
        $bills = $p->bills()->orderBy('id')->get();
        $year = AcademicYear::create(['name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $bills[0]->update(['academic_year_id' => $year->id]);
        $query = '?academic_year_id='.$year->id.'&classroom_id='.$p->student->classroom_id.'&method=transfer&start_date=2026-07-01&end_date=2026-07-31';
        $this->get('/admin/reports/payments'.$query)->assertOk()->assertViewHas('summary', fn ($s) => $s['Pemasukan Sah (Rp)'] === $bills[0]->amount && $s['Transaksi Sah'] === 1);
        $sheet = $this->workbook('/admin/reports/payments/export'.$query)->getActiveSheet();
        $this->assertStringContainsString('Tahun ajaran: 2025/2026', $sheet->getCell('A3')->getValue());
        $this->assertEquals($p->total_amount, $sheet->getCell('G5')->getValue());
        $this->assertEquals($bills[0]->amount, $sheet->getCell('H5')->getValue());
        $this->assertSame(5, $sheet->getHighestDataRow());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('B5')->getDataType());
    }

    public function test_arrears_include_inactive_and_exclude_today_future_and_paid(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 12:00:00'));
        $student = Student::firstOrFail();
        $student->update(['status' => 'inactive']);
        $student->sppBills()->where('status', 'unpaid')->update(['due_date' => '2027-01-01']);
        $bills = $student->sppBills()->where('status', 'unpaid')->limit(3)->get();
        foreach ([-1, 0, 1] as $i => $offset) {
            $bills[$i]->update(['due_date' => today()->addDays($offset)]);
        }
        $filter = '?classroom_id='.$student->classroom_id.'&academic_year_id='.$student->entry_academic_year_id;
        $this->get('/admin/reports/arrears'.$filter)->assertOk()->assertViewHas('summary', fn ($s) => $s['Total Tunggakan (Rp)'] === $bills[0]->amount);
        $sheet = $this->workbook('/admin/reports/arrears/export'.$filter)->getActiveSheet();
        $this->assertSame(5, $sheet->getHighestDataRow());
        $this->assertSame(1, $sheet->getCell('E5')->getValue());
        $this->assertSame(1, $sheet->getCell('F5')->getValue());
        $this->assertEquals($bills[0]->amount, $sheet->getCell('G5')->getValue());
    }

    public function test_actual_void_reopens_arrears_and_counts_one_student_across_months(): void
    {
        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $payment = SppPayment::firstOrFail();
        $student = $payment->student;
        $filter = ['student_id' => $student->id];
        $data = app(ReportData::class);
        $before = $data->summary('arrears', $filter);
        $billCount = $payment->bills()->count();
        app(VoidSppPayment::class)->void($payment, User::where('role', 'superadmin')->firstOrFail(), 'Uji laporan');
        $after = $data->summary('arrears', $filter);
        $this->assertSame(1, $after['Siswa Menunggak']);
        $this->assertSame($before['Tagihan Menunggak'] + $billCount, $after['Tagihan Menunggak']);
        $this->assertSame($before['Total Tunggakan (Rp)'] + $payment->total_amount, $after['Total Tunggakan (Rp)']);
        $this->get('/admin/reports/arrears?student_id='.$student->id.'&month=7&year=2026&as_of=2027-07-01')
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
        $this->get('/admin/reports/payments')->assertViewHas('summary', fn ($summary) => $summary['Transaksi Sah'] === 2);
    }

    public function test_ppdb_filters_identifiers_and_minimal_data(): void
    {
        $r = $this->registration();
        $f = '?academic_year_id='.$r->academic_year_id.'&wave_id='.$r->ppdb_wave_id.'&track_id='.$r->ppdb_track_id.'&status=accepted';
        $this->get('/admin/reports/ppdb'.$f)->assertOk()->assertViewHas('summary', fn ($s) => $s['Diterima'] === 1 && $s['Total Pendaftar'] === 1);
        $sheet = $this->workbook('/admin/reports/ppdb/export'.$f)->getActiveSheet();
        $this->assertSame($r->registration_number, $sheet->getCell('A5')->getValue());
        $this->assertSame($r->nisn, $sheet->getCell('C5')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C5')->getDataType());
        $this->assertStringNotContainsString($r->nik, json_encode($sheet->toArray()));
        $this->assertStringNotContainsString($r->family_card_number, json_encode($sheet->toArray()));
        $empty = $this->workbook('/admin/reports/ppdb/export?status=rejected')->getActiveSheet();
        $this->assertSame(4, $empty->getHighestDataRow());
        $r->update(['status' => 'rejected']);
        $this->get('/admin/reports/ppdb')->assertViewHas('summary', fn ($summary) => $summary['Diterima'] === 0 && $summary['Tidak Diterima'] === 1);
    }

    public function test_formula_injection_is_literal_without_changing_content(): void
    {
        $student = Student::firstOrFail();
        foreach (['=HYPERLINK("https://invalid")', '+SUM(1,1)', '-1+2', '@SUM(1,1)'] as $text) {
            $student->update(['full_name' => $text]);
            $sheet = $this->workbook('/admin/reports/students/'.$student->id.'/export')->getSheet(0);
            $this->assertSame($text, $sheet->getCell('C5')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C5')->getDataType());
        }
    }

    public function test_student_workbook_archives_void_and_does_not_mutate_business_data(): void
    {
        $s = Student::firstOrFail();
        $p = $s->payments()->firstOrFail();
        $p->update(['voided_at' => now()]);
        $p->bills()->update(['spp_payment_id' => null, 'status' => 'unpaid', 'paid_at' => null]);
        $this->registration();
        $snapshot = fn () => collect(['ppdb_registrations', 'students', 'spp_bills', 'spp_payments', 'classrooms', 'spp_tariffs'])->mapWithKeys(fn ($t) => [$t => DB::table($t)->orderBy('id')->get()->toJson()])->all();
        $before = $snapshot();
        foreach (['payments', 'arrears', 'ppdb'] as $type) {
            $this->get('/admin/reports/'.$type)->assertOk();
            $this->workbook('/admin/reports/'.$type.'/export');
        }
        $this->get('/admin/reports/students/'.$s->id)->assertOk()->assertSee('Dibatalkan');
        $book = $this->workbook('/admin/reports/students/'.$s->id.'/export');
        $this->assertSame(3, $book->getSheetCount());
        $this->assertSame('Ringkasan Siswa', $book->getSheet(0)->getTitle());
        $this->assertSame('Tagihan', $book->getSheet(1)->getTitle());
        $this->assertSame(DataType::TYPE_NUMERIC, $book->getSheet(1)->getCell('E5')->getDataType());
        $this->assertSame('Dibatalkan', $book->getSheet(2)->getCell('J5')->getValue());
        $this->assertSame(0, $book->getSheet(2)->getCell('H5')->getValue());
        $this->assertSame($before, $snapshot());
        $this->get('/admin/reports/students/999999/export')->assertNotFound();
    }

    public function test_authorization_and_validation_apply_to_html_and_exports(): void
    {
        $urls = ['/admin/reports', '/admin/reports/payments/export', '/admin/reports/ppdb/export', '/admin/reports/arrears/export', '/admin/reports/students/1/export'];
        auth()->logout();
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['guru', 'siswa'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            foreach ($urls as $url) {
                $this->get($url)->assertForbidden();
            }
        }
        $this->actingAs(User::where('role', 'superadmin')->firstOrFail())->get('/admin/reports')->assertOk();
        foreach (['start_date=bad', 'start_date=2026-02-01&end_date=2026-01-01', 'academic_year_id=999', 'classroom_id=999', 'method=bad', 'month=13', 'path=../../x', 'search[]=x'] as $filter) {
            $this->getJson('/admin/reports/payments/export?'.$filter)->assertUnprocessable();
        }
        $this->getJson('/admin/reports/ppdb?status=bad')->assertUnprocessable();
        $this->get('/admin/reports/arrears?search=none')->assertOk();
        $this->get('/admin/reports/payments/export?start_date=bad')->assertRedirect('/admin/reports/payments')->assertSessionHasErrors('start_date');

        $this->get('/admin/reports/students?export=excel')->assertUnprocessable();
    }

    public function test_invalid_export_filter_returns_to_report_with_indonesian_errors(): void
    {
        $this->get('/admin/reports/payments/export?start_date=bad')
            ->assertRedirect('/admin/reports/payments')
            ->assertSessionHasErrors(['start_date' => 'tanggal awal harus berupa tanggal YYYY-MM-DD.']);
        $this->withCookie(config('session.cookie'), session()->getId());
        $response = $this->get('/admin/reports/payments')->assertOk()->assertSee('tanggal awal harus berupa tanggal YYYY-MM-DD.');
        if ($dir = getenv('REPORT_PREVIEW_DIR')) {
            $this->capturePreview($dir.'/validation.html', $response->getContent());
        }
    }

    private function capturePreview(string $path, string $html): void
    {
        $m = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $html = str_replace('</head>', '<style>'.file_get_contents(public_path('build/'.$m['resources/css/app.css']['file'])).'</style></head>', $html);
        $html = str_replace('</body>', '<script type="module">'.file_get_contents(public_path('build/'.$m['resources/js/app.js']['file'])).'</script></body>', $html);
        file_put_contents($path, $html);
    }

    public function test_export_includes_all_pages_with_bounded_queries(): void
    {
        $source = SppPayment::firstOrFail();
        for ($i = 1; $i <= 24; $i++) {
            $p = $source->replicate();
            $p->receipt_number = 'KW/2026/11/'.sprintf('%04d', $i);
            $p->save();
        }
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/admin/reports/payments')->assertOk()->assertViewHas('rows', fn ($p) => $p->count() === 20 && $p->total() === 27);
        $this->assertLessThan(25, count(DB::getQueryLog()));
        DB::disableQueryLog();
        $sheet = $this->workbook('/admin/reports/payments/export')->getActiveSheet();
        $this->assertSame(31, $sheet->getHighestDataRow());
    }

    public function test_report_views_for_visual_review(): void
    {
        $this->registration();
        foreach (['payments', 'arrears', 'ppdb', 'students', 'students/1', 'payments?method=cash'] as $name) {
            $response = $this->get('/admin/reports/'.$name)->assertOk();
            if ($dir = getenv('REPORT_PREVIEW_DIR')) {
                $this->capturePreview($dir.'/'.str_replace(['/', '?', '='], '-', $name).'.html', $response->getContent());
            }
        }
    }
}
