<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PpdbExamAssignment;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamRequirement;
use App\Models\PpdbExamVersion;
use App\Models\User;
use App\Services\PpdbExamAssignmentService;
use App\Services\PpdbExamAttemptService;
use App\Services\PpdbExamRequirementService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PpdbExamTakingTest extends TestCase
{
    public function test_requirement_pages_and_mutations_are_restricted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $super = User::factory()->create(['role' => UserRole::SUPERADMIN, 'is_active' => true]);
        $teacher = User::factory()->create(['role' => UserRole::GURU, 'is_active' => true]);
        $data = ['academic_year_id' => $this->assignment->registration->academic_year_id, 'exam_version_id' => $this->assignment->exam_version_id, 'effective_from' => today()->addDay()->toDateString(), 'is_enabled' => true];
        $url = '/admin/ppdb/exams/requirements';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->student)->get($url)->assertForbidden();
        $this->actingAs($teacher)->get($url)->assertForbidden();
        $this->post($url, $data)->assertForbidden();
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Kewajiban Tes');
        $this->post($url, $data)->assertForbidden();
        $this->actingAs($super)->post($url, $data)->assertSessionHasNoErrors();
        $requirement = PpdbExamRequirement::firstOrFail();
        $this->assertFalse($requirement->is_enabled);
        $this->put($url.'/'.$requirement->id, ['is_enabled' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($requirement->fresh()->is_enabled);
        $this->assertDatabaseCount('ppdb_exam_attempts', 0);
    }

    public function test_requirement_is_prospective_conflict_checked_and_requires_final_score(): void
    {
        $super = User::factory()->create(['role' => UserRole::SUPERADMIN, 'is_active' => true]);
        $registration = $this->assignment->registration;
        $service = app(PpdbExamRequirementService::class);
        $data = ['academic_year_id' => $registration->academic_year_id, 'exam_version_id' => $this->assignment->exam_version_id, 'effective_from' => today()->addDay()->toDateString()];
        $requirement = $service->create($super, $data);
        $this->assertFalse($requirement->is_enabled);
        $service->setEnabled($super, $requirement, true);
        $this->assertTrue($requirement->fresh()->is_enabled);
        $other = $service->create($super, $data);
        try {
            $service->setEnabled($super, $other, true);
            $this->fail('Cakupan bertabrakan harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('requirement', $e->errors());
        }
        $this->travel(2)->days();
        $service->assertSatisfied($registration->fresh()); // Historical registration remains optional.
        DB::table('ppdb_registrations')->where('id', $registration->id)->update(['created_at' => now()]);
        try {
            $service->assertSatisfied($registration->fresh());
            $this->fail('Tes wajib yang belum selesai harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }
        $this->assignment->attempt()->create(['started_at' => now()->subHour(), 'expires_at' => now()->subMinutes(30), 'submitted_at' => now(), 'status' => 'expired', 'score' => 0]);
        $service->assertSatisfied($registration->fresh());
        $this->assertSame('waiting_verification', $registration->fresh()->status->value);
    }

    public function test_admin_results_are_authorized_and_hide_unfinished_scores(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $teacher = User::factory()->create(['role' => UserRole::GURU, 'is_active' => true]);
        $base = '/admin/ppdb/exams/results';
        $this->get($base)->assertRedirect('/login');
        $this->actingAs($this->student)->get($base)->assertForbidden();
        $this->get($base.'/'.$this->assignment->id)->assertForbidden();
        $this->actingAs($teacher)->get($base)->assertForbidden();
        $this->get($base.'/'.$this->assignment->id)->assertForbidden();
        $this->actingAs($admin)->get($base)->assertOk()->assertSee('Belum Mulai');
        $this->get($base.'/'.$this->assignment->id)->assertOk()->assertSee('Hasil belum tersedia');
        $this->get('/admin/ppdb/exams/assignments')->assertOk()->assertSee('Belum Mulai');
        $this->get($base.'?status=expired')->assertOk()->assertSee('Belum ada penugasan');
    }

    public function test_assignment_service_is_idempotent_and_does_not_start_attempt(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $package = PpdbExamPackage::create(['name' => 'Paket penugasan']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $question = $version->questions()->create(['position' => 1, 'question_text' => 'Soal uji']);
        foreach (['A', 'B', 'C', 'D'] as $code) {
            $question->options()->create(['option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
        }
        $version->update(['status' => 'published']);
        $service = app(PpdbExamAssignmentService::class);
        $registration = $this->assignment->registration;
        $first = $service->assign($admin, $registration, $package, $version);
        $second = $service->assign($admin, $registration, $package, $version);
        $this->assertSame($first->id, $second->id);
        $this->assertSame($admin->id, $first->assigned_by);
        $this->assertSame(1, $registration->examAssignments()->where('exam_version_id', $version->id)->count());
        $this->assertNull($first->attempt);
    }

    public function test_admin_assignment_endpoint_is_idempotent_and_student_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $url = '/admin/ppdb/registrations/'.$this->assignment->ppdb_registration_id.'/exam-assignment';
        $data = ['exam_version_id' => $this->assignment->exam_version_id, 'assigned_by' => 999];
        $this->actingAs($admin)->post($url, $data)->assertSessionHasNoErrors();
        $this->actingAs($this->student)->post($url, $data)->assertForbidden();
        $this->assertSame(1, PpdbExamAssignment::where('ppdb_registration_id', $this->assignment->ppdb_registration_id)->count());
        $this->assertDatabaseCount('ppdb_exam_attempts', 0);
    }

    private User $student;

    private PpdbExamAssignment $assignment;

    private $question;

    private $options;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->withoutVite();
        $this->student = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);
        $year = DB::table('academic_years')->insertGetId(['name' => '2024/2025', 'start_date' => '2024-07-01', 'end_date' => '2025-06-30']);
        $wave = DB::table('ppdb_waves')->insertGetId(['academic_year_id' => $year, 'name' => 'Uji', 'start_date' => '2024-01-01', 'end_date' => '2024-06-30']);
        $track = DB::table('ppdb_tracks')->insertGetId(['name' => 'Reguler', 'code' => 'REG']);
        $registration = DB::table('ppdb_registrations')->insertGetId([
            'user_id' => $this->student->id, 'registration_number' => 'TEST-1', 'academic_year_id' => $year,
            'ppdb_wave_id' => $wave, 'ppdb_track_id' => $track, 'full_name' => 'Uji', 'nisn' => '1234567890',
            'nik' => '1234567890123456', 'family_card_number' => '1234567890123456', 'gender' => 'L',
            'birth_place' => 'Uji', 'birth_date' => '2010-01-01', 'address' => 'Uji', 'phone' => '123',
            'previous_school' => 'Uji', 'graduation_year' => 2024, 'father_name' => 'Uji', 'father_job' => 'Uji',
            'mother_name' => 'Uji', 'mother_job' => 'Uji', 'guardian_phone' => '123',
            'status' => 'waiting_verification', 'submitted_at' => now(),
        ]);
        foreach (['birth_certificate', 'family_card', 'diploma', 'photo', 'report_card'] as $type) {
            DB::table('ppdb_documents')->insert(['ppdb_registration_id' => $registration, 'type' => $type, 'file_path' => 'test', 'original_name' => 'test', 'status' => 'approved']);
        }
        $package = PpdbExamPackage::create(['name' => 'Tes Uji']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $this->question = $version->questions()->create(['position' => 1, 'question_text' => '<script>uji</script>']);
        foreach (['A', 'B', 'C', 'D'] as $code) {
            $this->question->options()->create(['option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
        }
        $this->options = $this->question->options()->orderBy('option_code')->get();
        $version->update(['status' => 'published']);
        $this->assignment = PpdbExamAssignment::create(['ppdb_registration_id' => $registration, 'exam_version_id' => $version->id, 'assigned_at' => now()]);
    }

    public function test_complete_exam_and_conflicting_answers_do_not_change_final_score(): void
    {
        $this->actingAs($this->student);
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->get($base)->assertOk()->assertSee('Petunjuk Tes Seleksi');
        $this->assertDatabaseCount('ppdb_exam_attempts', 0);
        $this->post($base.'/mulai')->assertRedirect($base.'/kerjakan');
        $this->post($base.'/mulai')->assertRedirect($base.'/kerjakan');
        $this->assertDatabaseCount('ppdb_exam_attempts', 1);
        $this->get($base.'/kerjakan')->assertOk()->assertDontSee('is_correct')->assertDontSee('"score"')->assertDontSee('<script>uji</script>', false);
        $answer = ['question_id' => $this->question->id, 'option_id' => $this->options[0]->id, 'expected_revision' => 0];
        $this->patchJson($base.'/jawaban', $answer)->assertOk()->assertExactJson(['message' => 'Tersimpan.', 'revision' => 1]);
        $this->patchJson($base.'/jawaban', array_replace($answer, ['option_id' => $this->options[1]->id]))->assertStatus(409);
        $this->assertDatabaseCount('ppdb_exam_answers', 1);
        $this->post($base.'/kirim')->assertRedirect($base.'/selesai');
        $this->post($base.'/kirim')->assertRedirect($base.'/selesai');
        $this->patchJson($base.'/jawaban', $answer)->assertStatus(409);
        $this->assertSame('100.00', $this->assignment->attempt->fresh()->score);
        $this->get($base.'/selesai')->assertOk()->assertSee('Hasil tes akan diproses')->assertDontSee('100.00');
        $this->assertDatabaseHas('ppdb_registrations', ['id' => $this->assignment->ppdb_registration_id, 'status' => 'waiting_verification']);
    }

    public function test_expiration_finalizes_on_request_and_scheduler_without_browser(): void
    {
        $this->actingAs($this->student);
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->post($base.'/mulai');
        $answer = ['question_id' => $this->question->id, 'option_id' => $this->options[0]->id, 'expected_revision' => 0];
        $this->patchJson($base.'/jawaban', $answer)->assertOk();
        $this->travel(31)->minutes();
        $this->artisan('ppdb:expire-exams')->assertSuccessful();
        $this->assertSame('expired', $this->assignment->attempt->fresh()->status->value);
        $this->assertSame('100.00', $this->assignment->attempt->fresh()->score);
        $this->patchJson($base.'/jawaban', $answer)->assertStatus(409);
        $this->get($base.'/kerjakan')->assertRedirect($base.'/selesai');
    }

    public function test_ownership_and_eligibility_are_enforced(): void
    {
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->get($base)->assertRedirect('/login');
        $other = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);
        $this->actingAs($other)->get($base)->assertForbidden();
        $this->get('/siswa/ppdb/tes')->assertOk()->assertSee('Tes seleksi belum tersedia');
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $this->actingAs($admin)->post($base.'/mulai')->assertForbidden();
        DB::table('ppdb_registrations')->where('id', $this->assignment->ppdb_registration_id)->update(['status' => 'accepted']);
        $this->actingAs($this->student)->post($base.'/mulai')->assertSessionHasErrors('exam');
        $this->assertDatabaseCount('ppdb_exam_attempts', 0);
    }

    public function test_invalid_options_and_unapproved_documents_are_rejected(): void
    {
        $this->actingAs($this->student);
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        DB::table('ppdb_documents')->where('ppdb_registration_id', $this->assignment->ppdb_registration_id)->where('type', 'photo')->update(['status' => 'pending']);
        $this->post($base.'/mulai')->assertSessionHasErrors('exam');
        DB::table('ppdb_documents')->where('ppdb_registration_id', $this->assignment->ppdb_registration_id)->where('type', 'photo')->update(['status' => 'approved']);
        $this->post($base.'/mulai')->assertRedirect($base.'/kerjakan');
        $this->patchJson($base.'/jawaban', ['question_id' => $this->question->id, 'option_id' => 999999, 'expected_revision' => 0])->assertStatus(409);
        $this->patchJson($base.'/jawaban', ['question_id' => 999999, 'option_id' => $this->options[0]->id, 'expected_revision' => 0])->assertStatus(409);
        $this->patchJson($base.'/jawaban', ['question_id' => $this->question->id, 'option_id' => $this->options[1]->id, 'expected_revision' => 0])->assertOk();
        $this->post($base.'/kirim');
        $this->assertSame('0.00', $this->assignment->attempt->fresh()->score);
        $this->assertDatabaseCount('ppdb_exam_answers', 1);
    }

    public function test_server_deadline_and_unsaved_answers_control_expiration_score(): void
    {
        $this->actingAs($this->student);
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->post($base.'/mulai', ['expires_at' => now()->addDay(), 'score' => 100]);
        $attempt = $this->assignment->attempt;
        $this->assertSame(30, (int) $attempt->started_at->diffInMinutes($attempt->expires_at));
        $this->travel(30)->minutes();
        $this->patchJson($base.'/jawaban', ['question_id' => $this->question->id, 'option_id' => $this->options[0]->id, 'expected_revision' => 0])->assertStatus(409)->assertJsonPath('finished', true);
        $this->assertSame('expired', $attempt->fresh()->status->value);
        $this->assertSame('0.00', $attempt->fresh()->score);
        $this->assertDatabaseCount('ppdb_exam_answers', 0);
    }

    public function test_revision_rejects_stale_answer_after_the_choice_changes_back(): void
    {
        $this->actingAs($this->student);
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->post($base.'/mulai');
        $data = ['question_id' => $this->question->id, 'option_id' => $this->options[0]->id, 'expected_revision' => 0];
        $this->patchJson($base.'/jawaban', $data)->assertOk()->assertJsonPath('revision', 1);
        $this->patchJson($base.'/jawaban', array_replace($data, ['option_id' => $this->options[1]->id, 'expected_revision' => 1]))->assertOk()->assertJsonPath('revision', 2);
        $this->patchJson($base.'/jawaban', array_replace($data, ['expected_revision' => 2]))->assertOk()->assertJsonPath('revision', 3);
        $this->patchJson($base.'/jawaban', array_replace($data, ['option_id' => $this->options[2]->id, 'expected_revision' => 1]))->assertStatus(409);
        $this->assertDatabaseHas('ppdb_exam_answers', ['attempt_id' => $this->assignment->attempt->id, 'question_id' => $this->question->id, 'selected_option_id' => $this->options[0]->id, 'revision' => 3]);
    }

    public function test_missing_revision_schema_disables_exam_without_a_database_error(): void
    {
        Schema::partialMock()->shouldReceive('hasColumn')->with('ppdb_exam_answers', 'revision')->andReturn(false);
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->actingAs($this->student)->get('/siswa/ppdb/tes')->assertOk()->assertSee('Tes seleksi belum tersedia');
        $this->post($base.'/mulai')->assertStatus(503);
        $this->assertDatabaseCount('ppdb_exam_attempts', 0);
    }

    public function test_rejected_registration_unpublished_version_and_inactive_user_cannot_start(): void
    {
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->actingAs($this->student);
        DB::table('ppdb_registrations')->where('id', $this->assignment->ppdb_registration_id)->update(['status' => 'rejected']);
        $this->post($base.'/mulai')->assertSessionHasErrors('exam');
        DB::table('ppdb_registrations')->where('id', $this->assignment->ppdb_registration_id)->update(['status' => 'waiting_verification']);
        DB::table('ppdb_exam_versions')->where('id', $this->assignment->exam_version_id)->update(['status' => 'draft']);
        $this->post($base.'/mulai')->assertSessionHasErrors('exam');
        $this->student->update(['is_active' => false]);
        $this->get('/siswa/ppdb/tes')->assertRedirect('/login');
        $this->assertDatabaseCount('ppdb_exam_attempts', 0);
    }

    public function test_actual_question_and_option_from_another_version_are_rejected(): void
    {
        $package = PpdbExamPackage::create(['name' => 'Paket lain']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $question = $version->questions()->create(['position' => 1, 'question_text' => 'Soal lain']);
        $option = $question->options()->create(['option_code' => 'A', 'option_text' => 'Pilihan lain', 'is_correct' => true]);
        $base = '/siswa/ppdb/tes/'.$this->assignment->id;
        $this->actingAs($this->student)->post($base.'/mulai');
        $this->patchJson($base.'/jawaban', ['question_id' => $question->id, 'option_id' => $option->id, 'expected_revision' => 0])->assertStatus(409);
        $this->patchJson($base.'/jawaban', ['question_id' => $this->question->id, 'option_id' => $option->id, 'expected_revision' => 0])->assertStatus(409);
        $this->assertDatabaseCount('ppdb_exam_answers', 0);
    }

    public function test_unanswered_question_scores_zero_and_finalization_rolls_back_on_database_error(): void
    {
        $package = PpdbExamPackage::create(['name' => 'Dua soal']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        foreach ([1, 2] as $position) {
            $question = $version->questions()->create(['position' => $position, 'question_text' => 'Soal '.$position]);
            foreach (['A', 'B', 'C', 'D'] as $code) {
                $question->options()->create(['option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
            }
        }
        $version->update(['status' => 'published']);
        $assignment = PpdbExamAssignment::create(['ppdb_registration_id' => $this->assignment->ppdb_registration_id, 'exam_version_id' => $version->id, 'assigned_at' => now()]);
        $base = '/siswa/ppdb/tes/'.$assignment->id;
        $this->actingAs($this->student)->post($base.'/mulai');
        $question = $version->questions()->orderBy('position')->firstOrFail();
        $this->patchJson($base.'/jawaban', ['question_id' => $question->id, 'option_id' => $question->options()->where('option_code', 'A')->value('id'), 'expected_revision' => 0])->assertOk();
        DB::unprepared("CREATE TRIGGER reject_exam_final BEFORE UPDATE ON ppdb_exam_attempts BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        try {
            app(PpdbExamAttemptService::class)->submit($assignment);
            $this->fail('Finalisasi seharusnya gagal.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('test failure', $exception->getMessage());
        }
        $this->assertSame('in_progress', $assignment->attempt->fresh()->status->value);
        $this->assertNull($assignment->attempt->fresh()->score);
        DB::unprepared('DROP TRIGGER reject_exam_final');
        $this->post($base.'/kirim')->assertRedirect($base.'/selesai');
        $this->assertSame('50.00', $assignment->attempt->fresh()->score);
    }
}
