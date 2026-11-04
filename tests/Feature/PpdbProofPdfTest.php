<?php

namespace Tests\Feature;

use App\Models\PpdbRegistration;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\SchoolProfileSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbProofPdfTest extends TestCase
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

    private function registration(): PpdbRegistration
    {
        $s = Student::firstOrFail();

        return PpdbRegistration::create(array_merge($s->only(['user_id', 'full_name', 'nisn', 'gender', 'birth_place', 'birth_date', 'address', 'phone', 'father_name', 'mother_name', 'guardian_name', 'guardian_phone', 'ppdb_wave_id', 'ppdb_track_id']), [
            'academic_year_id' => $s->entry_academic_year_id, 'registration_number' => 'PPDB-2026-0001', 'nik' => '0000000000000001', 'family_card_number' => '0000000000000002', 'previous_school' => 'MI Uji', 'graduation_year' => 2026, 'father_job' => 'Petani', 'mother_job' => 'Petani', 'status' => 'waiting_verification', 'submitted_at' => now(),
        ]));
    }

    public function test_submitted_states_render_actual_a4_pdf_without_business_changes(): void
    {
        $r = $this->registration();
        $this->actingAs($r->user);
        foreach (['waiting_verification', 'revision', 'accepted', 'rejected'] as $status) {
            $r->update(['status' => $status]);
            $before = $r->fresh()->getAttributes();
            $response = $this->get('/siswa/ppdb/proof?registration_id=999')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            preg_match('~/MediaBox \\[0\\.000 0\\.000 ([0-9.]+) ([0-9.]+)\\]~', $response->getContent(), $box);
            $this->assertEqualsWithDelta(595.28, (float) ($box[1] ?? 0), 0.05);
            $this->assertEqualsWithDelta(841.89, (float) ($box[2] ?? 0), 0.05);
            $this->assertSame($before, $r->fresh()->getAttributes());
            $this->assertFalse(Pdf::getDomPDF()->getOptions()->getIsRemoteEnabled());
            $this->assertFalse(Pdf::getDomPDF()->getOptions()->getIsPhpEnabled());
            if ($dir = getenv('PDF_PREVIEW_DIR')) {
                file_put_contents($dir.'/ppdb.pdf', $response->getContent());
            }
        }
        $this->captureUi('ppdb-ui', $this->get('/siswa/ppdb')->assertSee('Unduh Bukti Pendaftaran'));
    }

    public function test_ownership_submission_role_and_safe_filename(): void
    {
        $r = $this->registration();
        $this->get('/siswa/ppdb/proof')->assertRedirect('/login');
        foreach (['guru', 'admin', 'superadmin'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail())->get('/siswa/ppdb/proof')->assertForbidden();
        }
        $other = Student::whereKeyNot(Student::first()->id)->firstOrFail();
        $this->actingAs($other->user)->get('/siswa/ppdb/proof?registration_id='.$r->id)->assertNotFound();
        $this->actingAs($r->user);
        $r->update(['submitted_at' => null]);
        $this->get('/siswa/ppdb/proof')->assertForbidden();
        $r->update(['submitted_at' => now(), 'registration_number' => '../PPDB/2026/0001']);
        $response = $this->get('/siswa/ppdb/proof')->assertOk();
        $this->assertStringNotContainsString('../', $response->headers->get('Content-Disposition'));
        $r->user->update(['is_active' => false]);
        $this->get('/siswa/ppdb/proof')->assertRedirect('/login');
    }

    public function test_official_profile_escape_and_untrusted_logo_fallback(): void
    {
        $r = $this->registration()->load(['academicYear', 'wave', 'track']);
        $school = SchoolProfile::firstOrFail();
        Storage::fake('public');
        $logo = UploadedFile::fake()->image('logo.png', 80, 80)->store('school', 'public');
        $school->update(['logo' => $logo]);
        $html = view('pdf.registration-proof', ['registration' => $r, 'school' => $school])->render();
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->actingAs($r->user)->get('/siswa/ppdb/proof')->assertOk();
        foreach (['https://127.0.0.1/private', '../../.env', 'school/missing.png'] as $logo) {
            $school->update(['logo' => $logo, 'official_name' => 'Madrasah Resmi <script>uji</script>']);
            $this->actingAs($r->user)->get('/siswa/ppdb/proof')->assertOk();
        }
        $html = view('pdf.registration-proof', ['registration' => $r, 'school' => $school])->render();
        $this->assertStringContainsString('Madrasah Resmi &lt;script&gt;uji&lt;/script&gt;', $html);
        $this->assertStringNotContainsString($r->family_card_number, $html);
        $this->assertStringContainsString($r->registration_number, $html);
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
