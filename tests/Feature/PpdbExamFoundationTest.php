<?php

namespace Tests\Feature;

use App\Enums\PpdbExamVersionStatus;
use App\Enums\PpdbRegistrationStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\PpdbExamAnswer;
use App\Models\PpdbExamAssignment;
use App\Models\PpdbExamAttempt;
use App\Models\PpdbExamOption;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamQuestion;
use App\Models\PpdbExamRequirement;
use App\Models\PpdbExamVersion;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PpdbExamFoundationTest extends TestCase
{
    private AcademicYear $year;

    private PpdbWave $wave;

    private PpdbTrack $track;

    private PpdbRegistration $registration;

    private PpdbExamPackage $package;

    private PpdbExamVersion $version;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->year = AcademicYear::create(['name' => '2024/2025', 'start_date' => '2024-07-01', 'end_date' => '2025-06-30']);
        $this->wave = PpdbWave::create(['academic_year_id' => $this->year->id, 'name' => 'Gelombang', 'start_date' => '2024-01-01', 'end_date' => '2024-05-31']);
        $this->track = PpdbTrack::create(['name' => 'Reguler', 'code' => 'REG']);
        $this->registration = $this->makeRegistration();
        $this->package = PpdbExamPackage::create(['name' => 'Tes']);
        $this->version = $this->makeVersion(1);
    }

    private function makeRegistration(PpdbRegistrationStatus $status = PpdbRegistrationStatus::PENDING_DOCUMENTS): PpdbRegistration
    {
        $i = ++$this->sequence;

        return PpdbRegistration::create([
            'user_id' => User::factory()->create(['role' => UserRole::SISWA])->id,
            'registration_number' => 'PPDB-2024-'.sprintf('%04d', $i), 'academic_year_id' => $this->year->id,
            'ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id,
            'full_name' => 'Uji', 'nisn' => sprintf('%010d', $i), 'nik' => '0000000000000001',
            'family_card_number' => '0000000000000002', 'gender' => 'P', 'birth_place' => 'Uji',
            'birth_date' => '2012-01-01', 'address' => 'Uji', 'phone' => '081234567890',
            'previous_school' => 'MI Uji', 'graduation_year' => 2024, 'father_name' => 'Ayah',
            'father_job' => 'Petani', 'mother_name' => 'Ibu', 'mother_job' => 'Petani',
            'guardian_phone' => '081234567890', 'status' => $status,
        ]);
    }

    private function makeVersion(int $number): PpdbExamVersion
    {
        return PpdbExamVersion::create(['package_id' => $this->package->id, 'version_number' => $number, 'duration_minutes' => 60]);
    }

    private function makeQuestion(PpdbExamVersion $version, int $position = 1): PpdbExamQuestion
    {
        return PpdbExamQuestion::create(['exam_version_id' => $version->id, 'question_text' => 'Soal', 'position' => $position]);
    }

    private function makeOptions(PpdbExamQuestion $question): array
    {
        $result = [];
        foreach (['A', 'B', 'C', 'D'] as $code) {
            $result[] = PpdbExamOption::create(['question_id' => $question->id, 'option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
        }

        return $result;
    }

    private function assignment(PpdbExamVersion $version): PpdbExamAssignment
    {
        return PpdbExamAssignment::create(['ppdb_registration_id' => $this->registration->id, 'exam_version_id' => $version->id, 'assigned_at' => now()]);
    }

    private function attempt(PpdbExamAssignment $assignment): PpdbExamAttempt
    {
        return PpdbExamAttempt::create(['assignment_id' => $assignment->id, 'started_at' => now(), 'expires_at' => now()->addHour()]);
    }

    private function rejected(callable $action, string $exception): void
    {
        try {
            $action();
            $this->fail('Operasi yang tidak valid seharusnya ditolak.');
        } catch (\Throwable $error) {
            if (! $error instanceof $exception) {
                throw $error;
            }
            $this->assertInstanceOf($exception, $error);
        }
    }

    public function test_schema_relations_and_safe_defaults(): void
    {
        foreach (['packages', 'versions', 'questions', 'options', 'assignments', 'attempts', 'answers', 'requirements'] as $table) {
            $this->assertTrue(Schema::hasTable('ppdb_exam_'.$table));
        }
        foreach (['users', 'ppdb_registrations', 'ppdb_documents', 'students', 'spp_bills', 'spp_payments'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
        $accepted = $this->makeRegistration(PpdbRegistrationStatus::ACCEPTED);
        $rejected = $this->makeRegistration(PpdbRegistrationStatus::REJECTED);
        $requirement = PpdbExamRequirement::create(['academic_year_id' => $this->year->id, 'exam_version_id' => $this->version->id, 'effective_from' => '2025-01-01']);
        $this->assertFalse($requirement->fresh()->is_enabled);
        $this->assertSame(0, PpdbExamAssignment::count());
        $this->assertSame(PpdbRegistrationStatus::ACCEPTED, $accepted->fresh()->status);
        $this->assertSame(PpdbRegistrationStatus::REJECTED, $rejected->fresh()->status);
        $question = $this->makeQuestion($this->version);
        $options = $this->makeOptions($question);
        $assignment = $this->assignment($this->version);
        $attempt = $this->attempt($assignment);
        $answer = PpdbExamAnswer::create(['attempt_id' => $attempt->id, 'question_id' => $question->id, 'selected_option_id' => $options[0]->id]);
        $loaded = PpdbExamPackage::with('versions.questions.options')->findOrFail($this->package->id);
        $this->assertCount(4, $loaded->versions->first()->questions->first()->options);
        $this->assertSame($this->package->id, $question->version->package->id);
        $this->assertSame($question->id, $options[0]->question->id);
        $this->assertSame($assignment->id, $this->registration->examAssignments()->first()->id);
        $this->assertSame($attempt->id, $assignment->attempt->id);
        $this->assertSame($answer->id, $attempt->answers->first()->id);
        $this->assertSame($assignment->id, $answer->attempt->assignment->id);
        $this->assertArrayNotHasKey('is_correct', $loaded->toArray()['versions'][0]['questions'][0]['options'][0]);
    }

    public function test_unique_foreign_key_and_option_constraints(): void
    {
        $this->rejected(fn () => PpdbExamVersion::create(['package_id' => $this->package->id, 'version_number' => 2, 'duration_minutes' => 0]), ValidationException::class);
        $question = $this->makeQuestion($this->version);
        $options = $this->makeOptions($question);
        $this->rejected(fn () => $this->makeVersion(1), QueryException::class);
        $this->rejected(fn () => $this->makeQuestion($this->version), QueryException::class);
        $this->rejected(fn () => PpdbExamOption::create(['question_id' => $question->id, 'option_code' => 'A', 'option_text' => 'Duplikat']), QueryException::class);
        $this->rejected(fn () => PpdbExamOption::create(['question_id' => $question->id, 'option_code' => 'E', 'option_text' => 'Tidak valid']), ValidationException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_options')->insert(['question_id' => $question->id, 'option_code' => 'E', 'option_text' => 'Tidak valid']), QueryException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_assignments')->insert(['ppdb_registration_id' => 999999, 'exam_version_id' => $this->version->id, 'assigned_at' => now()]), QueryException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_assignments')->insert(['ppdb_registration_id' => $this->registration->id, 'exam_version_id' => 999999, 'assigned_at' => now()]), QueryException::class);
        $assignment = $this->assignment($this->version);
        $this->rejected(fn () => $this->assignment($this->version), QueryException::class);
        $attempt = $this->attempt($assignment);
        $this->rejected(fn () => $this->attempt($assignment), QueryException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_attempts')->insert(['assignment_id' => $assignment->id, 'started_at' => now(), 'expires_at' => now()]), QueryException::class);
        PpdbExamAnswer::create(['attempt_id' => $attempt->id, 'question_id' => $question->id, 'selected_option_id' => $options[0]->id]);
        $this->rejected(fn () => PpdbExamAnswer::create(['attempt_id' => $attempt->id, 'question_id' => $question->id, 'selected_option_id' => $options[1]->id]), QueryException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_attempts')->insert(['assignment_id' => 999999, 'started_at' => now(), 'expires_at' => now()]), QueryException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_packages')->where('id', $this->package->id)->delete(), QueryException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_assignments')->where('id', $assignment->id)->delete(), QueryException::class);
    }

    public function test_publication_validation_and_locked_versions_preserve_content(): void
    {
        $this->rejected(fn () => $this->version->validateForPublication(), ValidationException::class);
        $question = $this->makeQuestion($this->version);
        $options = $this->makeOptions($question);
        $options[3]->delete();
        $this->rejected(fn () => $this->version->validateForPublication(), ValidationException::class);
        $option = PpdbExamOption::create(['question_id' => $question->id, 'option_code' => 'D', 'option_text' => 'D', 'is_correct' => true]);
        $this->rejected(fn () => $this->version->validateForPublication(), ValidationException::class);
        $option->update(['is_correct' => false]);
        $this->version->validateForPublication();
        $stale = PpdbExamVersion::findOrFail($this->version->id);
        $this->version->update(['status' => PpdbExamVersionStatus::PUBLISHED]);
        $this->rejected(fn () => $stale->update(['duration_minutes' => 1]), ValidationException::class);
        $this->rejected(fn () => $this->version->delete(), ValidationException::class);
        $this->rejected(fn () => $question->update(['question_text' => 'Diubah']), ValidationException::class);
        $this->rejected(fn () => $question->delete(), ValidationException::class);
        $this->rejected(fn () => $option->update(['is_correct' => true]), ValidationException::class);
        $this->rejected(fn () => $option->delete(), ValidationException::class);
        $new = $this->makeVersion(2);
        $this->makeQuestion($new);
        $this->assertSame('Soal', $question->fresh()->question_text);
        $this->assertSame(60, (int) $this->version->fresh()->duration_minutes);
    }

    public function test_assigned_draft_and_moves_between_versions_are_locked(): void
    {
        $question = $this->makeQuestion($this->version);
        $option = $this->makeOptions($question)[0];
        $other = $this->makeVersion(2);
        $otherQuestion = $this->makeQuestion($other);
        $otherOption = $this->makeOptions($otherQuestion)[0];
        $assignment = $this->assignment($this->version);
        $this->assertTrue($this->version->isLocked());
        $this->rejected(fn () => $this->version->update(['duration_minutes' => 90]), ValidationException::class);
        $this->rejected(fn () => $question->update(['exam_version_id' => $other->id]), ValidationException::class);
        $this->rejected(fn () => $otherQuestion->update(['exam_version_id' => $this->version->id]), ValidationException::class);
        $this->rejected(fn () => $option->update(['question_id' => $otherQuestion->id]), ValidationException::class);
        $this->rejected(fn () => $otherOption->update(['question_id' => $question->id]), ValidationException::class);
        $this->rejected(fn () => $assignment->delete(), ValidationException::class);
        $this->assertTrue($this->version->fresh()->isLocked());
    }

    public function test_answer_must_match_option_question_and_assigned_version(): void
    {
        $question = $this->makeQuestion($this->version);
        $options = $this->makeOptions($question);
        $other = $this->makeVersion(2);
        $otherQuestion = $this->makeQuestion($other);
        $otherOption = $this->makeOptions($otherQuestion)[0];
        $attempt = $this->attempt($this->assignment($this->version));
        $this->rejected(fn () => PpdbExamAnswer::create(['attempt_id' => $attempt->id, 'question_id' => $question->id, 'selected_option_id' => $otherOption->id]), ValidationException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_answers')->insert(['attempt_id' => $attempt->id, 'question_id' => $question->id, 'selected_option_id' => $otherOption->id]), QueryException::class);
        $this->rejected(fn () => PpdbExamAnswer::create(['attempt_id' => $attempt->id, 'question_id' => $otherQuestion->id, 'selected_option_id' => $otherOption->id]), ValidationException::class);
        $this->rejected(fn () => DB::table('ppdb_exam_answers')->insert(['attempt_id' => 999999, 'question_id' => $question->id, 'selected_option_id' => $options[0]->id]), QueryException::class);
        $this->assertSame(0, PpdbExamAnswer::count());
    }
}
