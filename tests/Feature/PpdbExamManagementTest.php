<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamVersion;
use App\Models\User;
use App\Services\PpdbExamService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PpdbExamManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->withoutVite();
    }

    public function test_package_and_duration_edits_reject_stale_or_invalid_forms(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]));
        $package = PpdbExamPackage::create(['name' => 'Awal', 'description' => 'Asli']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $service = app(PpdbExamService::class);
        $packageToken = $service->packageFingerprint($package);
        $durationToken = $service->durationFingerprint($version);
        $url = '/admin/ppdb/exams/'.$package->id;
        $data = ['name' => 'Pertama', 'description' => 'Baru', 'expected_package_fingerprint' => $packageToken];
        $this->get($url.'/edit')->assertOk()->assertSee($packageToken);
        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->put($url, array_replace($data, ['name' => 'Kedua']))->assertSessionHasErrors('package');
        $this->put($url, array_replace($data, ['expected_package_fingerprint' => 'invalid']))->assertSessionHasErrors('expected_package_fingerprint');
        $this->put($url, array_replace($data, ['expected_package_fingerprint' => str_repeat('f', 64)]))->assertSessionHasErrors('package');
        $this->assertSame('Pertama', $package->fresh()->name);
        $this->assertSame('Baru', $package->fresh()->description);
        $this->actingAs(User::factory()->create(['role' => UserRole::SUPERADMIN, 'is_active' => true]));
        $this->put($url, ['name' => 'Superadmin', 'description' => 'Sah', 'expected_package_fingerprint' => $service->packageFingerprint($package->fresh())])->assertSessionHasNoErrors();
        $this->assertSame('Superadmin', $package->fresh()->name);
        $durationUrl = $url.'/versions/'.$version->id;
        $this->get($durationUrl)->assertOk()->assertSee($durationToken);
        $this->put($durationUrl.'/duration', ['duration_minutes' => 0, 'expected_duration_fingerprint' => $durationToken])->assertSessionHasErrors('duration_minutes');
        $this->put($durationUrl.'/duration', ['duration_minutes' => -1, 'expected_duration_fingerprint' => $durationToken])->assertSessionHasErrors('duration_minutes');
        $this->put($durationUrl.'/duration', ['duration_minutes' => 45, 'expected_duration_fingerprint' => $durationToken])->assertSessionHasNoErrors();
        $this->put($durationUrl.'/duration', ['duration_minutes' => 60, 'expected_duration_fingerprint' => $durationToken])->assertSessionHasErrors('duration');
        $this->put($durationUrl.'/duration', ['duration_minutes' => 60])->assertSessionHasErrors('expected_duration_fingerprint');
        $this->assertSame(45, $version->fresh()->duration_minutes);
    }

    public function test_admin_can_create_edit_delete_publish_and_preserve_history(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]));
        $this->get('/admin/ppdb/exams')->assertOk()->assertSee('Belum ada paket tes')->assertSee('Tes Seleksi PPDB');
        $this->post('/admin/ppdb/exams', ['name' => 'Tes Uji', 'description' => 'Contoh', 'created_by' => 999, 'request_id' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $package = PpdbExamPackage::firstOrFail();
        $this->assertNotSame(999, $package->created_by);
        $base = '/admin/ppdb/exams/'.$package->id;
        $this->get($base)->assertOk()->assertSee('Buat Versi Draft');
        $this->post($base.'/versions', ['duration_minutes' => 30, 'expected_version' => 1])->assertSessionHasNoErrors();
        $this->post($base.'/versions', ['duration_minutes' => 30, 'expected_version' => 1])->assertSessionHasErrors('version');
        $version = $package->versions()->firstOrFail();
        $url = $base.'/versions/'.$version->id;
        $this->get($url)->assertOk()->assertSee('Belum ada soal');
        $this->post($url.'/publish')->assertSessionHasErrors('questions');
        $this->get($url.'/questions/create')->assertOk();
        $data = ['question_text' => '<script>uji</script>', 'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'], 'correct_option' => 'B', 'expected_position' => 1];
        $this->post($url.'/questions', $data)->assertSessionHasNoErrors();
        $this->post($url.'/questions', $data)->assertSessionHasErrors('question');
        $question = $version->questions()->firstOrFail();
        $this->assertCount(4, $question->options);
        $this->assertSame('B', $question->options->firstWhere('is_correct', true)->option_code);
        $this->get($url)->assertOk()->assertSee('&lt;script&gt;uji&lt;/script&gt;', false)->assertDontSee('<script>uji</script>', false);
        $this->get($url.'/questions/'.$question->id.'/edit')->assertOk();
        $data['expected_fingerprint'] = app(PpdbExamService::class)->questionFingerprint($question);
        $data['question_text'] = 'Soal baru';
        $this->put($url.'/questions/'.$question->id, $data)->assertSessionHasNoErrors();
        $data['expected_position'] = 2;
        $this->post($url.'/questions', $data)->assertSessionHasNoErrors();
        $second = $version->questions()->where('position', 2)->firstOrFail();
        $this->delete($url.'/questions/'.$question->id)->assertSessionHasNoErrors();
        $this->assertSame(1, $second->fresh()->position);
        $this->post($url.'/publish')->assertSessionHasNoErrors();
        $this->assertSame('published', $version->fresh()->status->value);
        $this->assertNotNull($version->fresh()->published_at);
        $this->put($url.'/questions/'.$second->id, $data)->assertForbidden();
        $this->delete($url.'/questions/'.$second->id)->assertForbidden();
        $this->post($url.'/publish')->assertForbidden();
        $this->post($base.'/versions', ['duration_minutes' => 45, 'expected_version' => 2])->assertSessionHasNoErrors();
        $this->assertSame('Soal baru', $second->fresh()->question_text);
        $this->assertSame(2, $package->versions()->count());
    }

    public function test_role_access_and_cross_package_version_are_enforced(): void
    {
        $package = PpdbExamPackage::create(['name' => 'Paket']);
        $other = PpdbExamPackage::create(['name' => 'Lain']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $this->get('/admin/ppdb/exams')->assertRedirect('/login');
        foreach ([UserRole::GURU, UserRole::SISWA] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
            $this->get('/admin/ppdb/exams')->assertForbidden();
            $this->post('/admin/ppdb/exams', ['name' => 'x'])->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => UserRole::SUPERADMIN, 'is_active' => true]));
        $this->get('/admin/ppdb/exams')->assertOk()->assertSee('Tes Seleksi PPDB');
        $this->get('/admin/ppdb/exams/'.$other->id.'/versions/'.$version->id)->assertNotFound();
    }

    public function test_cross_version_question_and_invalid_question_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]));
        $package = PpdbExamPackage::create(['name' => 'Paket']);
        $first = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $second = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 2, 'duration_minutes' => 30]);
        $question = $first->questions()->create(['question_text' => 'Asli', 'position' => 1]);
        $url = '/admin/ppdb/exams/'.$package->id.'/versions/'.$second->id;
        $data = ['question_text' => 'Ubah', 'options' => ['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D'], 'correct_option' => 'A', 'expected_position' => 1, 'expected_fingerprint' => str_repeat('a', 64)];
        $this->put($url.'/questions/'.$question->id, $data)->assertNotFound();
        $this->delete($url.'/questions/'.$question->id)->assertNotFound();
        $this->post($url.'/questions', array_replace($data, ['correct_option' => 'E']))->assertSessionHasErrors('correct_option');
        $this->assertSame('Asli', $question->fresh()->question_text);
        $this->assertSame(0, $second->questions()->count());
    }

    public function test_stale_question_edit_is_rejected_without_overwriting_options(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]));
        $package = PpdbExamPackage::create(['name' => 'Uji']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $question = $version->questions()->create(['question_text' => 'Awal', 'position' => 1]);
        foreach (['A', 'B', 'C', 'D'] as $code) {
            $question->options()->create(['option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
        }
        $fingerprint = app(PpdbExamService::class)->questionFingerprint($question);
        $url = '/admin/ppdb/exams/'.$package->id.'/versions/'.$version->id.'/questions/'.$question->id;
        $data = ['question_text' => 'Pertama', 'expected_position' => 1, 'expected_fingerprint' => $fingerprint, 'options' => ['A' => 'Baru', 'B' => 'B', 'C' => 'C', 'D' => 'D'], 'correct_option' => 'A'];
        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->put($url, array_replace($data, ['question_text' => 'Kedua']))->assertSessionHasErrors('question');
        $this->assertSame('Pertama', $question->fresh()->question_text);
        $this->assertSame('Baru', $question->fresh()->options()->where('option_code', 'A')->firstOrFail()->option_text);
    }

    public function test_package_creation_is_idempotent_and_allows_intentional_same_name(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]));
        $token = (string) Str::uuid();
        $data = ['name' => 'Paket', 'description' => 'Uji', 'request_id' => $token];
        $first = $this->post('/admin/ppdb/exams', $data)->assertSessionHasNoErrors();
        $second = $this->post('/admin/ppdb/exams', $data)->assertSessionHasNoErrors();
        $this->assertSame($first->headers->get('Location'), $second->headers->get('Location'));
        $this->assertDatabaseCount('ppdb_exam_packages', 1);
        $this->post('/admin/ppdb/exams', array_replace($data, ['name' => 'Lain']))->assertSessionHasErrors('request_id');
        $this->post('/admin/ppdb/exams', array_replace($data, ['request_id' => (string) Str::uuid()]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ppdb_exam_packages', 2);
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]));
        $this->post('/admin/ppdb/exams', $data)->assertSessionHasErrors('request_id');
        $this->assertDatabaseCount('ppdb_exam_packages', 2);
    }
}
