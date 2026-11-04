<?php

namespace Tests\Feature;

use App\Enums\PpdbDocumentStatus as DocStatus;
use App\Enums\PpdbDocumentType as Type;
use App\Enums\PpdbRegistrationStatus as Status;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\PpdbDocument;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\User;
use App\Services\PpdbDocumentReview;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbDocumentReviewTest extends TestCase
{
    private $admin;

    private $super;

    private $owner;

    private $year;

    private $wave;

    private $track;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true]);
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $this->admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $this->super = User::factory()->create(['role' => UserRole::SUPERADMIN, 'is_active' => true]);
        $this->owner = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);
        $this->year = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true]);
        $this->wave = PpdbWave::create(['academic_year_id' => $this->year->id, 'name' => 'Gelombang 1', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_active' => true]);
        $this->track = PpdbTrack::create(['name' => 'Reguler', 'code' => 'REG', 'requires_kip' => false]);
    }

    private function registration(array $extra = []): PpdbRegistration
    {
        $i = ++$this->sequence;
        $user = $i === 1 ? $this->owner : User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);

        return PpdbRegistration::create(array_merge(['user_id' => $user->id, 'registration_number' => 'PPDB-2026-'.str_pad($i, 4, '0', STR_PAD_LEFT), 'academic_year_id' => $this->year->id, 'ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id, 'full_name' => 'Pendaftar Uji '.$i, 'nisn' => str_pad($i, 10, '0', STR_PAD_LEFT), 'nik' => '0000000000000001', 'family_card_number' => '0000000000000002', 'gender' => 'L', 'birth_place' => 'Banyumas', 'birth_date' => '2012-01-01', 'address' => 'Alamat uji', 'phone' => '081234567890', 'previous_school' => 'MI Uji', 'graduation_year' => 2026, 'report_average' => '88.25', 'father_name' => 'Ayah Uji', 'father_job' => 'Petani', 'mother_name' => 'Ibu Uji', 'mother_job' => 'Petani', 'guardian_phone' => '081234567890', 'status' => Status::WAITING_VERIFICATION, 'submitted_at' => now()], $extra));
    }

    private function document($reg, Type $type = Type::BIRTH_CERTIFICATE, array $extra = []): PpdbDocument
    {
        $file = UploadedFile::fake()->image('dokumen.png');
        $path = $file->store('ppdb_documents/'.$reg->id, 'local');

        return PpdbDocument::create(array_merge(['ppdb_registration_id' => $reg->id, 'type' => $type, 'file_path' => $path, 'original_name' => 'dokumen.png', 'status' => DocStatus::PENDING], $extra));
    }

    private function base($reg): string
    {
        return '/admin/ppdb/registrations/'.$reg->id;
    }

    private function docUrl($reg, $doc, $action): string
    {
        return $this->base($reg).'/documents/'.$doc->id.'/'.$action;
    }

    private function verify($reg, $doc, $action, array $extra = [])
    {
        return $this->patch($this->docUrl($reg, $doc, $action), array_merge(['version' => PpdbDocumentReview::version($doc->fresh())], $extra));
    }

    public function test_authorization_all_routes(): void
    {
        $reg = $this->registration();
        $doc = $this->document($reg);
        $routes = [['get', '/admin/ppdb/registrations'], ['get', $this->base($reg)], ['get', $this->docUrl($reg, $doc, 'preview')], ['patch', $this->docUrl($reg, $doc, 'approve')], ['patch', $this->docUrl($reg, $doc, 'reject')], ['patch', $this->base($reg).'/request-revision']];
        foreach ($routes as [$method,$url]) {
            $this->$method($url)->assertRedirect('/login');
        }foreach ([$this->owner, User::factory()->create(['role' => UserRole::GURU, 'is_active' => true])] as $user) {
            $this->actingAs($user);
            foreach ($routes as [$method,$url]) {
                $this->$method($url)->assertForbidden();
            }
        }foreach ([$this->admin, $this->super] as $user) {
            $this->actingAs($user)->get('/admin/ppdb/registrations')->assertOk();
            $this->get($this->base($reg))->assertOk();
            $this->get($this->docUrl($reg, $doc, 'preview'))->assertOk();
        }
    }

    public function test_search_filters_pagination_and_empty(): void
    {
        $this->actingAs($this->admin)->get('/admin/ppdb/registrations')->assertOk()->assertSee('Belum ada pendaftar');
        $reg = $this->registration();
        $this->registration(['status' => Status::PENDING_DOCUMENTS]);
        $this->get('/admin/ppdb/registrations?search='.urlencode($reg->registration_number))->assertViewHas('registrations', fn ($p) => $p->total() === 1);
        $this->get('/admin/ppdb/registrations?search=Pendaftar')->assertViewHas('registrations', fn ($p) => $p->total() === 2);
        foreach (['year_id' => $this->year->id, 'wave_id' => $this->wave->id, 'track_id' => $this->track->id, 'status' => 'waiting_verification'] as $key => $value) {
            $this->get('/admin/ppdb/registrations?'.$key.'='.$value)->assertOk();
        }for ($i = 0; $i < 15; $i++) {
            $this->registration();
        }$this->get('/admin/ppdb/registrations?page=2')->assertViewHas('registrations', fn ($p) => $p->count() === 2);
        $this->getJson('/admin/ppdb/registrations?status=bad&wave_id[]=1')->assertUnprocessable()->assertJsonValidationErrors(['status', 'wave_id']);
        $this->get('/admin/ppdb')->assertRedirect('/admin/ppdb/registrations');
    }

    public function test_private_preview_idor_headers_missing_mime_and_path(): void
    {
        $reg = $this->registration();
        $other = $this->registration();
        $doc = $this->document($reg);
        $this->actingAs($this->admin);
        $response = $this->get($this->docUrl($reg, $doc, 'preview'))->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->get($this->docUrl($reg, $doc, 'preview').'?download=1')->assertOk();
        $this->get($this->docUrl($other, $doc, 'preview'))->assertNotFound();
        $this->getJson($this->docUrl($reg, $doc, 'preview').'?path=../../secret')->assertUnprocessable();
        Storage::disk('public')->assertMissing($doc->file_path);
        $doc->update(['file_path' => '../secret']);
        $this->get($this->docUrl($reg, $doc, 'preview'))->assertNotFound();
        $doc->update(['file_path' => 'ppdb_documents/'.$reg->id.'/missing.png']);
        $this->get($this->docUrl($reg, $doc, 'preview'))->assertNotFound();
        Storage::disk('local')->put($doc->file_path, '<html>unsafe</html>');
        $this->get($this->docUrl($reg, $doc, 'preview'))->assertStatus(415);
        $pdf = UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.7\n%%EOF");
        $doc->update(['file_path' => $pdf->store('ppdb_documents/'.$reg->id, 'local')]);
        $this->get($this->docUrl($reg, $doc, 'preview'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_approve_stale_reject_and_final_endpoints_disabled(): void
    {
        $reg = $this->registration();
        $doc = $this->document($reg);
        $version = PpdbDocumentReview::version($doc);
        $this->actingAs($this->admin);
        $this->verify($reg, $doc, 'approve')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(DocStatus::APPROVED, $doc->fresh()->status);
        $this->assertSame(Status::WAITING_VERIFICATION, $reg->fresh()->status);
        Storage::disk('local')->assertExists($doc->file_path);
        $this->actingAs($this->super)->patch($this->docUrl($reg, $doc, 'reject'), ['version' => $version, 'note' => 'Stale review'])->assertSessionHasErrors('review');
        $this->assertSame(DocStatus::APPROVED, $doc->fresh()->status);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
        foreach (['accept', 'reject'] as $action) {
            $this->post('/admin/ppdb/'.$reg->id.'/'.$action)->assertNotFound();
        }$this->assertNull($reg->fresh()->decided_at);
        $this->assertNull($reg->fresh()->decided_by);
        $this->assertNull($reg->fresh()->classroom_id);
    }

    public function test_rejection_notes_and_all_registration_states(): void
    {
        $reg = $this->registration();
        $doc = $this->document($reg);
        $this->actingAs($this->admin);
        $this->verify($reg, $doc, 'reject')->assertSessionHasErrors('note');
        $this->verify($reg, $doc, 'reject', ['note' => str_repeat('x', 501)])->assertSessionHasErrors('note');
        foreach ([Status::PENDING_DOCUMENTS, Status::REVISION, Status::ACCEPTED, Status::REJECTED] as $status) {
            $reg->update(['status' => $status]);
            $this->verify($reg, $doc, 'approve')->assertSessionHasErrors('review');
            $this->verify($reg, $doc, 'reject', ['note' => 'Alasan'])->assertSessionHasErrors('review');
            $this->patch($this->base($reg).'/request-revision')->assertSessionHasErrors('review');
        }$reg->update(['status' => Status::WAITING_VERIFICATION]);
        $this->verify($reg, $doc, 'reject', ['note' => 'Dokumen tidak terbaca.', 'status' => 'accepted', 'decided_by' => $this->admin->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(DocStatus::REJECTED, $doc->fresh()->status);
        $this->assertSame(Status::WAITING_VERIFICATION, $reg->fresh()->status);
        Storage::disk('local')->assertExists($doc->file_path);
        $this->verify($this->registration(), $doc, 'approve')->assertNotFound();
    }

    public function test_complete_revision_cycle_and_all_approved_does_not_accept(): void
    {
        $reg = $this->registration();
        foreach ($reg->getRequiredDocumentTypes() as $type) {
            $this->document($reg, $type);
        }$this->actingAs($this->admin);
        $this->patch($this->base($reg).'/request-revision')->assertSessionHasErrors('review');
        $photo = $reg->documents()->where('type', 'photo')->first();
        foreach ($reg->documents as $doc) {
            if ($doc->id === $photo->id) {
                $this->verify($reg, $doc, 'reject', ['note' => 'Foto kabur.'])->assertSessionHasNoErrors();
            } else {
                $this->verify($reg, $doc, 'approve')->assertSessionHasNoErrors();
            }
        }$submitted = $reg->submitted_at->toISOString();
        $this->patch($this->base($reg).'/request-revision', ['admin_note' => 'Mohon perbaiki foto.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(Status::REVISION, $reg->fresh()->status);
        $this->assertStringContainsString('Foto kabur.', $reg->fresh()->admin_note);
        $this->assertSame($submitted, $reg->fresh()->submitted_at->toISOString());
        $this->patch($this->base($reg).'/request-revision')->assertSessionHasErrors('review');
        $this->actingAs($this->owner)->get('/siswa/ppdb')->assertOk()->assertSee('Foto kabur.');
        $this->post('/siswa/ppdb/upload', ['type' => 'photo', 'file' => UploadedFile::fake()->image('fixed.png')])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/siswa/ppdb/ajukan')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(4, $reg->documents()->where('status', DocStatus::APPROVED)->count());
        $this->actingAs($this->super);
        $this->verify($reg, $photo, 'approve')->assertRedirect()->assertSessionHasNoErrors();
        $this->get($this->base($reg))->assertOk()->assertSee('Semua berkas wajib telah disetujui');
        $this->assertSame(Status::WAITING_VERIFICATION, $reg->fresh()->status);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
    }

    public function test_version_detects_replaced_pending_file_and_transaction_rollback(): void
    {
        $reg = $this->registration();
        $doc = $this->document($reg);
        $old = PpdbDocumentReview::version($doc);
        $doc->update(['file_path' => UploadedFile::fake()->image('new.png')->store('ppdb_documents/'.$reg->id, 'local')]);
        $this->actingAs($this->admin)->patch($this->docUrl($reg, $doc, 'approve'), ['version' => $old])->assertSessionHasErrors('review');
        PpdbDocument::updating(fn () => throw new \RuntimeException('simulated'));
        try {
            app(PpdbDocumentReview::class)->verify($reg, $doc->fresh(), DocStatus::APPROVED, PpdbDocumentReview::version($doc->fresh()), null);
            $this->fail('Expected rollback');
        } catch (\RuntimeException $e) {
            $this->assertSame(DocStatus::PENDING, $doc->fresh()->status);
            $this->assertSame(Status::WAITING_VERIFICATION, $reg->fresh()->status);
        } finally {
            PpdbDocument::flushEventListeners();
        }
        PpdbDocument::updating(fn () => throw new QueryException('sqlite', 'sensitive SQL', [], new \PDOException('sensitive detail')));
        try {
            $response = $this->verify($reg, $doc, 'approve')->assertSessionHasErrors('review');
            $this->assertStringNotContainsString('sensitive SQL', session('errors')->first('review'));
            $this->assertSame(DocStatus::PENDING, $doc->fresh()->status);
        } finally {
            PpdbDocument::flushEventListeners();
        }
    }

    public function test_detail_kip_and_escaped_data(): void
    {
        $this->track->update(['requires_kip' => true]);
        $reg = $this->registration(['full_name' => '<script>alert(1)</script>', 'admin_note' => '<img src=x onerror=bad>']);
        $doc = $this->document($reg, Type::PHOTO, ['original_name' => '<svg onload=bad>.png', 'status' => DocStatus::REJECTED, 'note' => '<script>bad</script>']);
        $this->actingAs($this->admin)->get($this->base($reg))->assertOk()->assertViewHas('requiredTypes', fn ($types) => count($types) === 6)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<svg onload=bad>', false)->assertSee('Rata-rata Rapor');
    }

    public function test_filter_results_and_rejected_note_requirement(): void
    {
        $reg = $this->registration();
        $other = $this->registration(['status' => Status::REVISION]);
        $this->actingAs($this->admin);
        foreach (['year_id' => $this->year->id, 'wave_id' => $this->wave->id, 'track_id' => $this->track->id] as $key => $value) {
            $this->get('/admin/ppdb/registrations?'.$key.'='.$value)->assertViewHas('registrations', fn ($p) => $p->total() === 2);
        }
        $this->get('/admin/ppdb/registrations?status=revision')->assertViewHas('registrations', fn ($p) => $p->pluck('id')->all() === [$other->id]);
        $doc = $this->document($reg, Type::PHOTO, ['status' => DocStatus::REJECTED, 'note' => null]);
        $this->patch($this->base($reg).'/request-revision')->assertSessionHasErrors('review');
        $this->assertSame(Status::WAITING_VERIFICATION, $reg->fresh()->status);
    }

    public function test_preview_and_review_views_for_visual_inspection(): void
    {
        $this->actingAs($this->admin);
        $this->capture('empty', $this->get('/admin/ppdb/registrations')->assertOk());
        $reg = $this->registration();
        foreach ($reg->getRequiredDocumentTypes() as $type) {
            $this->document($reg, $type);
        }
        $this->capture('index', $this->get('/admin/ppdb/registrations')->assertOk());
        $this->capture('detail', $this->get($this->base($reg))->assertOk());
        $doc = $reg->documents()->where('type', 'photo')->first();
        $response = $this->get($this->docUrl($reg, $doc, 'preview'))->assertOk();
        if ($dir = getenv('REVIEW_PREVIEW_DIR')) {
            file_put_contents($dir.'/document.png', $response->streamedContent());
        }
        $this->verify($reg, $doc, 'reject')->assertSessionHasErrors('note');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->capture('errors', $this->get($this->base($reg))->assertOk()->assertSee('catatan penolakan wajib diisi'));
        foreach ($reg->documents()->get() as $file) {
            $this->verify($reg, $file, 'approve')->assertSessionHasNoErrors();
        }$this->capture('approved', $this->get($this->base($reg))->assertOk()->assertSee('Semua berkas wajib telah disetujui'));
    }

    private function capture($name, $response): void
    {
        if ($dir = getenv('REVIEW_PREVIEW_DIR')) {
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
            $css = 'file:///'.str_replace('\\', '/', public_path('build/'.$manifest['resources/css/app.css']['file']));
            $js = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));
            $html = str_replace('</head>', '<link rel="stylesheet" href="'.$css.'"></head>', $response->getContent());
            $html = str_replace('</body>', '<script type="module">'.$js.'</script></body>', $html);
            file_put_contents($dir.'/'.$name.'.html', $html);
        }
    }
}
