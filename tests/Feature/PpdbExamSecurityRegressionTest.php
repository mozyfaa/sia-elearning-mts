<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PpdbExamSecurityRegressionTest extends TestCase
{
    public function test_package_markup_is_escaped_and_inactive_admin_is_rejected(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]));
        $payload = ['name' => '<script>uji</script>', 'description' => '<img src=x onerror=alert(1)>', 'request_id' => (string) Str::uuid()];
        $this->post('/admin/ppdb/exams', $payload)->assertSessionHasNoErrors();
        $package = PpdbExamPackage::firstOrFail();
        $this->get('/admin/ppdb/exams/'.$package->id)->assertOk()
            ->assertSee('&lt;script&gt;uji&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>uji</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
        $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => false]));
        $this->get('/admin/ppdb/exams')->assertRedirect('/login');
    }

    public function test_option_markup_is_escaped_and_system_fields_cannot_be_injected(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $this->actingAs($admin)->withoutVite();
        $package = PpdbExamPackage::create(['name' => 'Uji']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $url = '/admin/ppdb/exams/'.$package->id.'/versions/'.$version->id;
        $this->post($url.'/questions', [
            'question_text' => 'Uji', 'expected_position' => 1,
            'options' => ['A' => '<script>uji</script>', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'],
            'correct_option' => 'B', 'is_correct' => true, 'exam_version_id' => 999,
            'status' => 'published', 'published_at' => '2020-01-01',
        ])->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('&lt;script&gt;uji&lt;/script&gt;', false)->assertDontSee('<script>uji</script>', false);
        $this->assertSame('draft', $version->fresh()->status->value);
        $this->assertNull($version->fresh()->published_at);
        $question = $version->questions()->firstOrFail();
        $this->assertSame($version->id, $question->exam_version_id);
        $this->assertSame('B', $question->options->firstWhere('is_correct', true)->option_code);
        foreach ([UserRole::GURU, UserRole::SISWA] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
            $this->get($url)->assertForbidden()->assertDontSee('Jawaban benar');
            $this->post($url.'/publish')->assertForbidden();
            $this->delete($url.'/questions/'.$question->id)->assertForbidden();
        }
    }
}
