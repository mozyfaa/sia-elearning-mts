<?php

namespace Tests\Feature;

use App\Enums\PpdbDocumentStatus as DocStatus;
use App\Enums\PpdbRegistrationStatus as Status;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\PpdbDocument;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\User;
use App\Services\RegistrationNumberGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PpdbApplicantTest extends TestCase
{
    private $year;

    private $wave;

    private $track;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true]);
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $this->year = AcademicYear::create(['name' => '2026/2027', 'start_date' => today()->startOfYear(), 'end_date' => today()->endOfYear(), 'is_active' => true]);
        $this->wave = PpdbWave::create(['academic_year_id' => $this->year->id, 'name' => 'Gelombang Uji', 'start_date' => today(), 'end_date' => today(), 'is_active' => true]);
        $this->track = PpdbTrack::create(['name' => 'Jalur Uji', 'code' => 'UJI', 'requires_kip' => false]);
    }

    private function payload(array $extra = []): array
    {
        $secret = Str::random(20);

        return array_merge(['ppdb_track_id' => $this->track->id, 'full_name' => 'Calon Siswa Uji', 'nisn' => '0000000001', 'nik' => '0000000000000001', 'family_card_number' => '0000000000000002', 'gender' => 'L', 'birth_place' => 'Banyumas', 'birth_date' => '2012-01-01', 'address' => 'Alamat Uji', 'phone' => '081234567890', 'previous_school' => 'MI Uji', 'graduation_year' => 2026, 'report_average' => '88.25', 'father_name' => 'Ayah Uji', 'father_job' => 'Petani', 'mother_name' => 'Ibu Uji', 'mother_job' => 'Petani', 'guardian_name' => null, 'guardian_phone' => '+6281234567890', 'email' => 'pendaftar@example.test', 'password' => $secret, 'password_confirmation' => $secret], $extra);
    }

    private function register(): PpdbRegistration
    {
        $this->post('/ppdb/daftar', $this->payload())->assertRedirect('/siswa/ppdb')->assertSessionHasNoErrors();

        return PpdbRegistration::firstOrFail();
    }

    private function complete(PpdbRegistration $reg): void
    {
        foreach ($reg->getRequiredDocumentTypes() as $type) {
            $this->post('/siswa/ppdb/upload', ['type' => $type->value, 'file' => UploadedFile::fake()->image($type->value.'.png')])->assertRedirect()->assertSessionHasNoErrors();
        }
    }

    public function test_open_closed_and_active_year_checks(): void
    {
        $this->get('/ppdb/daftar')->assertOk();
        $this->wave->update(['is_active' => false]);
        $this->get('/ppdb/daftar')->assertRedirect('/ppdb');
        $this->post('/ppdb/daftar', $this->payload())->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('users', 0);
        $this->wave->update(['is_active' => true, 'start_date' => today()->addDay(), 'end_date' => today()->addDays(2)]);
        $this->get('/ppdb/daftar')->assertRedirect('/ppdb');
        $this->wave->update(['start_date' => today(), 'end_date' => today()]);
        $this->year->update(['is_active' => false]);
        $this->get('/ppdb/daftar')->assertRedirect('/ppdb');
    }

    public function test_atomic_registration_internal_fields_number_and_login(): void
    {
        $data = $this->payload(['role' => 'superadmin', 'status' => 'accepted', 'user_id' => 999, 'academic_year_id' => 999, 'ppdb_wave_id' => 999, 'classroom_id' => 999]);
        $this->post('/ppdb/daftar', $data)->assertRedirect('/siswa/ppdb');
        $reg = PpdbRegistration::firstOrFail();
        $this->assertAuthenticatedAs($reg->user);
        $this->assertSame(UserRole::SISWA, $reg->user->role);
        $this->assertTrue(Hash::check($data['password'], $reg->user->password));
        $this->assertSame(Status::PENDING_DOCUMENTS, $reg->status);
        $this->assertMatchesRegularExpression('/^PPDB-'.now()->year.'-0001$/', $reg->registration_number);
        $this->assertSame('0000000001', $reg->nisn);
        $this->assertSame($this->wave->id, $reg->ppdb_wave_id);
        $this->assertNull($reg->classroom_id);
        $this->get('/siswa/ppdb')->assertOk()->assertSee($reg->registration_number);
        $this->post('/ppdb/daftar', $data)->assertRedirect();
        $this->assertDatabaseCount('users', 1);
        $this->get('/siswa/spp')->assertRedirect('/siswa/ppdb');
        $this->get('/register')->assertNotFound();
        $this->get('/siswa/ppdb/cetak-bukti')->assertNotFound();
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
    }

    public function test_validation_duplicates_and_generated_sequence(): void
    {
        $bad = $this->payload(['nisn' => '123', 'nik' => '1', 'family_card_number' => '2', 'birth_date' => today()->toDateString(), 'phone' => '123', 'guardian_phone' => '123', 'ppdb_track_id' => 999, 'password' => 'short', 'password_confirmation' => 'different', 'full_name' => str_repeat('x', 151)]);
        $this->post('/ppdb/daftar', $bad)->assertSessionHasErrors(['nisn', 'nik', 'family_card_number', 'birth_date', 'phone', 'guardian_phone', 'ppdb_track_id', 'password', 'full_name']);
        $this->register();
        $this->post('/logout');
        $this->post('/ppdb/daftar', $this->payload())->assertSessionHasErrors(['nisn', 'email']);
        $this->post('/ppdb/daftar', $this->payload(['nisn' => '0000000002', 'email' => 'second@example.test']))->assertRedirect('/siswa/ppdb');
        $this->assertSame(2, PpdbRegistration::count());
        $this->assertTrue(str_ends_with(PpdbRegistration::latest('id')->first()->registration_number, '0002'));
    }

    public function test_failed_registration_rolls_back_user(): void
    {
        $this->mock(RegistrationNumberGenerator::class, fn ($mock) => $mock->shouldReceive('generate')->once()->andThrow(new \RuntimeException('simulated')));
        $this->post('/ppdb/daftar', $this->payload())->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('ppdb_registrations', 0);
        $this->assertGuest();
    }

    public function test_biodata_states_and_internal_fields(): void
    {
        $reg = $this->register();
        $data = $this->payload(['full_name' => 'Nama Diperbarui', 'status' => 'accepted', 'ppdb_track_id' => 999, 'decided_by' => 999]);
        foreach ([Status::PENDING_DOCUMENTS, Status::REVISION] as $status) {
            $reg->update(['status' => $status]);
            $this->put('/siswa/ppdb/biodata', $data)->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($status, $reg->fresh()->status);
            $this->assertSame($this->track->id, $reg->fresh()->ppdb_track_id);
        }foreach ([Status::WAITING_VERIFICATION, Status::ACCEPTED, Status::REJECTED] as $status) {
            $reg->update(['status' => $status]);
            $this->put('/siswa/ppdb/biodata', $data)->assertSessionHasErrors('registration');
            $this->get('/siswa/ppdb')->assertOk()->assertSee($status->label());
        }
    }

    public function test_private_upload_replacement_and_idor(): void
    {
        $reg = $this->register();
        $this->post('/siswa/ppdb/upload', ['type' => 'photo', 'file' => UploadedFile::fake()->image('original.png')])->assertRedirect()->assertSessionHasNoErrors();
        $doc = PpdbDocument::firstOrFail();
        $old = $doc->file_path;
        Storage::disk('local')->assertExists($old);
        Storage::disk('public')->assertMissing($old);
        $this->assertNotSame('original.png', basename($old));
        $this->get('/ppdb/dokumen/'.$doc->id)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post('/siswa/ppdb/upload', ['type' => 'photo', 'file' => UploadedFile::fake()->image('replacement.png')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ppdb_documents', 1);
        Storage::disk('local')->assertMissing($old);
        $other = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);
        $this->actingAs($other)->get('/ppdb/dokumen/'.$doc->id)->assertForbidden();
        $this->get('/siswa/ppdb')->assertOk()->assertDontSee($reg->registration_number);
        $this->post('/siswa/ppdb/upload', ['type' => 'photo', 'file' => UploadedFile::fake()->image('x.png')])->assertNotFound();
        foreach ([UserRole::ADMIN, UserRole::GURU] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)->get('/ppdb/dokumen/'.$doc->id)->assertForbidden();
            $this->get('/siswa/ppdb')->assertForbidden();
        }
    }

    public function test_upload_validation_and_locked_states(): void
    {
        $reg = $this->register();
        foreach ([['photo', UploadedFile::fake()->create('file.pdf', 10, 'application/pdf')], ['photo', UploadedFile::fake()->image('large.png')->size(2049)], ['report_card', UploadedFile::fake()->create('bad.php', 1, 'text/plain')], ['other', UploadedFile::fake()->image('ok.png')]] as [$type,$file]) {
            $this->post('/siswa/ppdb/upload', ['type' => $type, 'file' => $file])->assertSessionHasErrors();
        }foreach ([Status::WAITING_VERIFICATION, Status::ACCEPTED, Status::REJECTED] as $status) {
            $reg->update(['status' => $status]);
            $this->post('/siswa/ppdb/upload', ['type' => 'photo', 'file' => UploadedFile::fake()->image('x.png')])->assertSessionHasErrors('registration');
        }$this->assertDatabaseCount('ppdb_documents', 0);
    }

    public function test_completeness_kip_submission_and_double_submit(): void
    {
        $reg = $this->register();
        $this->post('/siswa/ppdb/ajukan')->assertSessionHasErrors('registration');
        $this->complete($reg);
        $this->track->update(['requires_kip' => true]);
        $this->post('/siswa/ppdb/ajukan')->assertSessionHasErrors('registration');
        $this->post('/siswa/ppdb/upload', ['type' => 'kip', 'file' => UploadedFile::fake()->image('kip.png')])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/siswa/ppdb/ajukan')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(Status::WAITING_VERIFICATION, $reg->fresh()->status);
        $submitted = $reg->fresh()->submitted_at->toISOString();
        $this->post('/siswa/ppdb/ajukan')->assertSessionHasErrors('registration');
        $this->assertSame($submitted, $reg->fresh()->submitted_at->toISOString());
        $this->assertDatabaseCount('ppdb_registrations', 1);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
    }

    public function test_revision_rejected_replacement_and_rollback(): void
    {
        $reg = $this->register();
        $this->complete($reg);
        $doc = $reg->documents()->where('type', 'photo')->first();
        $old = $doc->file_path;
        $reg->update(['status' => Status::REVISION]);
        $doc->update(['status' => DocStatus::REJECTED, 'note' => 'Perbaiki']);
        $approved = $reg->documents()->where('type', 'diploma')->first();
        $approved->update(['status' => DocStatus::APPROVED]);
        $this->post('/siswa/ppdb/ajukan')->assertSessionHasErrors('registration');
        $this->post('/siswa/ppdb/upload', ['type' => 'diploma', 'file' => UploadedFile::fake()->image('x.png')])->assertSessionHasErrors('registration');
        PpdbDocument::updating(function () {
            throw new \RuntimeException('simulated failure');
        });
        try {
            $this->post('/siswa/ppdb/upload', ['type' => 'photo', 'file' => UploadedFile::fake()->image('x.png')])->assertSessionHasErrors('registration');
            Storage::disk('local')->assertExists($old);
            $this->assertCount(5, Storage::disk('local')->allFiles('ppdb_documents/'.$reg->id));
        } finally {
            PpdbDocument::flushEventListeners();
        }
        $this->post('/siswa/ppdb/upload', ['type' => 'photo', 'file' => UploadedFile::fake()->image('fixed.png')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(DocStatus::PENDING, $doc->fresh()->status);
        $this->assertNull($doc->fresh()->note);
        $this->post('/siswa/ppdb/ajukan')->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_guest_roles_and_valid_pdf(): void
    {
        $this->get('/siswa/ppdb')->assertRedirect('/login');
        $this->post('/siswa/ppdb/ajukan')->assertRedirect('/login');
        $reg = $this->register();
        $pdf = UploadedFile::fake()->createWithContent('rapor.pdf', "%PDF-1.7\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
        $this->post('/siswa/ppdb/upload', ['type' => 'report_card', 'file' => $pdf])->assertRedirect()->assertSessionHasNoErrors();
        $doc = PpdbDocument::firstOrFail();
        $this->assertStringEndsWith('.pdf', $doc->file_path);
        $this->get('/ppdb/dokumen/'.$doc->id)->assertOk();
        foreach ([UserRole::ADMIN, UserRole::GURU] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)->post('/siswa/ppdb/ajukan')->assertForbidden();
        }
    }

    public function test_ppdb_views_render_for_review(): void
    {
        $this->capture('registration', $this->get('/ppdb/daftar')->assertOk());
        $reg = $this->register();
        $this->capture('dashboard', $this->get('/siswa/ppdb')->assertOk());
        $this->capture('biodata', $this->get('/siswa/ppdb/biodata')->assertOk());
        $this->put('/siswa/ppdb/biodata', [])->assertSessionHasErrors();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->capture('errors', $this->get('/siswa/ppdb/biodata')->assertOk()->assertSee('wajib diisi'));
        $this->complete($reg);
        $this->post('/siswa/ppdb/ajukan')->assertRedirect()->assertSessionHasNoErrors();
        $this->capture('waiting', $this->get('/siswa/ppdb')->assertOk());
        $reg->update(['status' => Status::REVISION, 'admin_note' => 'Perbaiki berkas pasfoto.']);
        $reg->documents()->where('type', 'photo')->update(['status' => DocStatus::REJECTED->value, 'note' => 'Foto perlu diperjelas.']);
        $this->capture('revision', $this->get('/siswa/ppdb')->assertOk());
    }

    private function capture($name, $response): void
    {
        if ($dir = getenv('PPDB_PREVIEW_DIR')) {
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
            $css = 'file:///'.str_replace('\\', '/', public_path('build/'.$manifest['resources/css/app.css']['file']));
            $js = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));
            $html = str_replace('</head>', '<link rel="stylesheet" href="'.$css.'"></head>', $response->getContent());
            $html = str_replace('</body>', '<script type="module">'.$js.'</script></body>', $html);
            file_put_contents($dir.'/'.$name.'.html', $html);
        }
    }
}
