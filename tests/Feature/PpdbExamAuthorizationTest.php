<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PpdbExamAssignment;
use App\Models\PpdbExamAttempt;
use App\Models\PpdbExamOption;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamQuestion;
use App\Models\PpdbExamVersion;
use App\Models\User;
use App\Services\PpdbExamService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PpdbExamAuthorizationTest extends TestCase
{
    private User $admin;

    private User $superadmin;

    private User $guru;

    private User $student;

    private User $otherStudent;

    private PpdbExamPackage $package;

    private PpdbExamVersion $version;

    private PpdbExamQuestion $question;

    private PpdbExamOption $option;

    private PpdbExamAssignment $assignment;

    private PpdbExamAttempt $attempt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();

        $this->admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $this->superadmin = User::factory()->create(['role' => UserRole::SUPERADMIN, 'is_active' => true]);
        $this->guru = User::factory()->create(['role' => UserRole::GURU, 'is_active' => true]);
        $this->student = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);
        $this->otherStudent = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);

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
        ]);
        $package = DB::table('ppdb_exam_packages')->insertGetId(['name' => 'Tes']);
        $version = DB::table('ppdb_exam_versions')->insertGetId(['package_id' => $package, 'version_number' => 1, 'duration_minutes' => 30]);
        $question = DB::table('ppdb_exam_questions')->insertGetId(['exam_version_id' => $version, 'question_text' => 'Soal', 'position' => 1]);
        $option = DB::table('ppdb_exam_options')->insertGetId(['question_id' => $question, 'option_code' => 'A', 'option_text' => 'Pilihan', 'is_correct' => true]);
        $assignment = DB::table('ppdb_exam_assignments')->insertGetId(['ppdb_registration_id' => $registration, 'exam_version_id' => $version, 'assigned_at' => now()]);
        $attempt = DB::table('ppdb_exam_attempts')->insertGetId(['assignment_id' => $assignment, 'started_at' => now(), 'expires_at' => now()->addMinutes(30)]);
        $this->package = PpdbExamPackage::findOrFail($package);
        $this->version = PpdbExamVersion::findOrFail($version);
        $this->question = PpdbExamQuestion::findOrFail($question);
        $this->option = PpdbExamOption::findOrFail($option);
        $this->assignment = PpdbExamAssignment::findOrFail($assignment);
        $this->attempt = PpdbExamAttempt::findOrFail($attempt);
    }

    public function test_roles_and_guest_have_only_the_intended_permissions(): void
    {
        foreach ([$this->admin, $this->superadmin] as $user) {
            $gate = Gate::forUser($user);
            $this->assertTrue($gate->allows('viewAny', PpdbExamPackage::class));
            $this->assertTrue($gate->allows('view', $this->package));
            $this->assertTrue($gate->allows('create', PpdbExamPackage::class));
            $this->assertTrue($gate->allows('create', PpdbExamVersion::class));
            $this->assertTrue($gate->allows('create', PpdbExamAssignment::class));
            $this->assertTrue($gate->allows('view', $this->assignment));
            $this->assertTrue($gate->allows('view', $this->attempt));
            $this->assertTrue($gate->allows('view', $this->question));
            $this->assertTrue($gate->allows('view', $this->option));
        }
        foreach ([$this->guru, $this->student, null] as $user) {
            $gate = Gate::forUser($user);
            $this->assertFalse($gate->allows('viewAny', PpdbExamPackage::class));
            $this->assertFalse($gate->allows('create', PpdbExamPackage::class));
            $this->assertFalse($gate->allows('create', PpdbExamVersion::class));
            $this->assertFalse($gate->allows('create', PpdbExamAssignment::class));
            $this->assertFalse($gate->allows('view', $this->question));
            $this->assertFalse($gate->allows('view', $this->option));
            $this->assertFalse($gate->allows('update', $this->question));
            $this->assertFalse($gate->allows('update', $this->option));
        }
        $inactive = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => false]);
        $this->assertFalse(Gate::forUser($inactive)->allows('create', PpdbExamPackage::class));
    }

    public function test_student_ownership_uses_persisted_registration_not_mutable_relations(): void
    {
        $this->assertTrue(Gate::forUser($this->student)->allows('view', $this->assignment));
        $this->assertTrue(Gate::forUser($this->student)->allows('view', $this->attempt));
        foreach ([$this->otherStudent, $this->guru, null] as $user) {
            $this->assertFalse(Gate::forUser($user)->allows('view', $this->assignment));
            $this->assertFalse(Gate::forUser($user)->allows('view', $this->attempt));
        }
        $this->assertFalse(Gate::forUser($this->student)->allows('view', new PpdbExamAssignment));
        $this->assertFalse(Gate::forUser($this->student)->allows('view', new PpdbExamAttempt));
        $inactive = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => false]);
        $this->assertFalse(Gate::forUser($inactive)->allows('view', $this->assignment));
    }

    public function test_admin_can_only_modify_unlocked_versions_and_children(): void
    {
        $gate = Gate::forUser($this->admin);
        $this->assertFalse($gate->allows('update', $this->version));
        $this->assertFalse($gate->allows('publish', $this->version));
        $this->assertFalse($gate->allows('delete', $this->version));
        $this->assertFalse($gate->allows('update', $this->question));
        $this->assertFalse($gate->allows('update', $this->option));

        $id = DB::table('ppdb_exam_versions')->insertGetId(['package_id' => $this->package->id, 'version_number' => 2, 'duration_minutes' => 30]);
        $draft = PpdbExamVersion::findOrFail($id);
        $this->assertTrue($gate->allows('update', $draft));
        $this->assertTrue($gate->allows('publish', $draft));
        $this->assertTrue($gate->allows('create', [PpdbExamQuestion::class, $draft]));
        DB::table('ppdb_exam_versions')->where('id', $id)->update(['status' => 'published']);
        $draft->refresh();
        $this->assertFalse($gate->allows('update', $draft));
        $this->assertFalse($gate->allows('create', [PpdbExamQuestion::class, $draft]));
    }

    public function test_duration_update_rejects_assigned_and_published_versions(): void
    {
        $this->actingAs($this->admin);
        $service = app(PpdbExamService::class);
        $url = '/admin/ppdb/exams/'.$this->package->id.'/versions/';
        $this->put($url.$this->version->id.'/duration', ['duration_minutes' => 45, 'expected_duration_fingerprint' => $service->durationFingerprint($this->version)])->assertForbidden();
        $id = DB::table('ppdb_exam_versions')->insertGetId(['package_id' => $this->package->id, 'version_number' => 2, 'duration_minutes' => 30, 'status' => 'published']);
        $published = PpdbExamVersion::findOrFail($id);
        $this->put($url.$id.'/duration', ['duration_minutes' => 45, 'expected_duration_fingerprint' => $service->durationFingerprint($published)])->assertForbidden();
        $this->assertSame(30, $this->version->fresh()->duration_minutes);
        $this->assertSame(30, $published->fresh()->duration_minutes);
    }
}
