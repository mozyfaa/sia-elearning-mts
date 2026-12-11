<?php

namespace Tests\Feature;

use App\Models\PpdbExamOption;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamQuestion;
use App\Models\PpdbExamVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PpdbExamPublicationValidationTest extends TestCase
{
    public function test_publication_rejects_blank_text_and_nonconsecutive_order(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $package = PpdbExamPackage::create(['name' => 'Uji']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $question = PpdbExamQuestion::create(['exam_version_id' => $version->id, 'question_text' => 'Pertanyaan', 'position' => 1]);
        foreach (['A', 'B', 'C', 'D'] as $code) {
            PpdbExamOption::create(['question_id' => $question->id, 'option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
        }
        $version->validateForPublication();
        $this->assertCount(4, $question->options);
        foreach (['question', 'position', 'option'] as $case) {
            if ($case === 'question') {
                $question->update(['question_text' => '   ']);
            } elseif ($case === 'position') {
                $question->update(['position' => 2]);
            } else {
                $question->options()->first()->update(['option_text' => '   ']);
            }
            try {
                $version->validateForPublication();
                $this->fail('Publikasi harus menolak data tidak lengkap.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('questions', $exception->errors());
            }
            $question->update(['question_text' => 'Pertanyaan', 'position' => 1]);
        }
    }
}
