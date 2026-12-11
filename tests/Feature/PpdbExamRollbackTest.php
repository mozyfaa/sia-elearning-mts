<?php

namespace Tests\Feature;

use App\Models\PpdbExamPackage;
use App\Models\PpdbExamVersion;
use App\Services\PpdbExamService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PpdbExamRollbackTest extends TestCase
{
    public function test_update_and_publish_failures_leave_original_data_unchanged(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $package = PpdbExamPackage::create(['name' => 'Uji']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $question = $version->questions()->create(['question_text' => 'Asli', 'position' => 1]);
        foreach (['A', 'B', 'C', 'D'] as $code) {
            $question->options()->create(['option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
        }
        $service = app(PpdbExamService::class);
        $fingerprint = $service->questionFingerprint($question);
        DB::unprepared("CREATE TRIGGER test_fail_option BEFORE UPDATE ON ppdb_exam_options WHEN NEW.option_code = 'D' BEGIN SELECT RAISE(ABORT, 'simulated'); END");
        try {
            $service->saveQuestion($version, $question, ['question_text' => 'Baru', 'expected_position' => 1, 'expected_fingerprint' => $fingerprint, 'options' => ['A' => 'Baru', 'B' => 'B', 'C' => 'C', 'D' => 'Baru'], 'correct_option' => 'A']);
            $this->fail('Update harus dibatalkan.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('simulated', $error->getMessage());
        }
        $this->assertSame('Asli', $question->fresh()->question_text);
        $this->assertSame('A', $question->options()->where('option_code', 'A')->firstOrFail()->option_text);
        DB::unprepared("CREATE TRIGGER test_fail_publish BEFORE UPDATE ON ppdb_exam_versions WHEN NEW.status = 'published' BEGIN SELECT RAISE(ABORT, 'simulated'); END");
        try {
            $service->publish($version);
            $this->fail('Publikasi harus dibatalkan.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('simulated', $error->getMessage());
        }
        $this->assertSame('draft', $version->fresh()->status->value);
        $this->assertNull($version->fresh()->published_at);
    }

    public function test_failed_option_write_rolls_back_the_entire_question(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $package = PpdbExamPackage::create(['name' => 'Uji']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        try {
            app(PpdbExamService::class)->saveQuestion($version, null, [
                'question_text' => 'Uji', 'expected_position' => 1,
                'options' => ['A' => 'A', 'B' => 'B', 'C' => 'C'], 'correct_option' => 'A',
            ]);
            $this->fail('Penyimpanan parsial seharusnya gagal.');
        } catch (\ErrorException $error) {
            $this->assertStringContainsString('D', $error->getMessage());
        }
        $this->assertSame(0, DB::table('ppdb_exam_questions')->count());
        $this->assertSame(0, DB::table('ppdb_exam_options')->count());
    }
}
