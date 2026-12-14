<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\PpdbDocumentStatus as DocumentStatus;
use App\Enums\PpdbRegistrationStatus as RegistrationStatus;
use App\Enums\SppBillStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbDocument;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamVersion;
use App\Models\PpdbQuota;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppBill;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\User;
use App\Services\ConvertRegistrationToStudent;
use App\Services\NisGenerator;
use App\Services\PpdbExamAssignmentService;
use App\Services\PpdbExamRequirementService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbFinalDecisionTest extends TestCase
{
    public function test_required_exam_blocks_acceptance_until_final_and_preserves_conversion(): void
    {
        $package = PpdbExamPackage::create(['name' => 'Tes wajib']);
        $version = PpdbExamVersion::create(['package_id' => $package->id, 'version_number' => 1, 'duration_minutes' => 30]);
        $question = $version->questions()->create(['question_text' => 'Soal', 'position' => 1]);
        foreach (['A', 'B', 'C', 'D'] as $code) {
            $question->options()->create(['option_code' => $code, 'option_text' => $code, 'is_correct' => $code === 'A']);
        }
        $version->update(['status' => 'published']);
        $service = app(PpdbExamRequirementService::class);
        $requirement = $service->create($this->super, ['academic_year_id' => $this->year->id, 'exam_version_id' => $version->id, 'effective_from' => today()->addDay()->toDateString()]);
        $service->setEnabled($this->super, $requirement, true);
        $this->travel(2)->days();
        $reg = $this->registration();
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertUnconverted($reg);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
        $assignment = app(PpdbExamAssignmentService::class)->assign($this->admin, $reg, $package, $version);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $assignment->attempt()->create(['started_at' => now()->subHour(), 'expires_at' => now()->subMinutes(30), 'submitted_at' => now(), 'status' => 'expired', 'score' => 0]);
        $this->accept($reg)->assertSessionHasNoErrors();
        $this->assertSame(RegistrationStatus::ACCEPTED, $reg->fresh()->status);
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('spp_bills', 12);
    }

    private User $admin;

    private User $super;

    private AcademicYear $year;

    private PpdbWave $wave;

    private PpdbTrack $track;

    private Classroom $classroom;

    private PpdbQuota $quota;

    private SppTariff $tariff;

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
        $this->admin = User::factory()->create(['name' => 'Admin Uji', 'role' => UserRole::ADMIN, 'is_active' => true]);
        $this->super = User::factory()->create(['name' => 'Superadmin Uji', 'role' => UserRole::SUPERADMIN, 'is_active' => true]);
        $this->year = AcademicYear::create(['name' => '2024/2025', 'start_date' => '2024-07-15', 'end_date' => '2025-06-30', 'is_active' => true]);
        $this->wave = PpdbWave::create(['academic_year_id' => $this->year->id, 'name' => 'Gelombang Uji', 'start_date' => '2024-01-01', 'end_date' => '2024-05-31', 'is_active' => false]);
        $this->track = PpdbTrack::create(['name' => 'Reguler Uji', 'code' => 'REG', 'requires_kip' => false]);
        $this->classroom = Classroom::create(['academic_year_id' => $this->year->id, 'name' => 'VII A', 'grade_level' => 7, 'capacity' => 32]);
        $this->quota = PpdbQuota::create(['ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id, 'quota' => 10]);
        $this->tariff = SppTariff::create(['academic_year_id' => $this->year->id, 'ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id, 'amount_per_month' => 125000]);
        $this->actingAs($this->admin);
    }

    private function registration(array $overrides = []): PpdbRegistration
    {
        $i = ++$this->sequence;
        $user = User::factory()->create(['name' => 'Pendaftar Uji '.$i, 'role' => UserRole::SISWA, 'is_active' => true]);
        $reg = PpdbRegistration::create(array_merge([
            'user_id' => $user->id, 'registration_number' => 'PPDB-2024-'.sprintf('%04d', $i), 'academic_year_id' => $this->year->id,
            'ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id, 'full_name' => 'Pendaftar Uji '.$i,
            'nisn' => sprintf('%010d', $i), 'nik' => '0000000000000001', 'family_card_number' => '0000000000000002',
            'gender' => Gender::FEMALE, 'birth_place' => 'Banyumas', 'birth_date' => '2012-01-01', 'address' => 'Alamat uji',
            'phone' => '081234567890', 'previous_school' => 'MI Uji', 'graduation_year' => 2024, 'report_average' => '88.25',
            'father_name' => 'Ayah Uji', 'father_job' => 'Petani', 'mother_name' => 'Ibu Uji', 'mother_job' => 'Petani',
            'guardian_name' => 'Wali Uji', 'guardian_phone' => '081234567890', 'status' => RegistrationStatus::WAITING_VERIFICATION, 'submitted_at' => now(),
        ], $overrides));
        foreach ($reg->getRequiredDocumentTypes() as $type) {
            PpdbDocument::create(['ppdb_registration_id' => $reg->id, 'type' => $type,
                'file_path' => UploadedFile::fake()->image('berkas.png', 100, 100)->store('ppdb_documents/'.$reg->id, 'local'),
                'original_name' => 'berkas.png', 'status' => DocumentStatus::APPROVED]);
        }

        return $reg;
    }

    private function base(PpdbRegistration $reg): string
    {
        return '/admin/ppdb/registrations/'.$reg->id;
    }

    private function version(PpdbRegistration $reg): string
    {
        return ConvertRegistrationToStudent::version($reg->fresh(['track', 'documents']));
    }

    private function accept(PpdbRegistration $reg, array $extra = [])
    {
        return $this->post($this->base($reg).'/accept', array_merge(['classroom_id' => $this->classroom->id, 'version' => $this->version($reg)], $extra));
    }

    private function reject(PpdbRegistration $reg, array $extra = [])
    {
        return $this->patch($this->base($reg).'/reject', array_merge(['version' => $this->version($reg)], $extra));
    }

    private function assertUnconverted(PpdbRegistration $reg): void
    {
        $this->assertSame(RegistrationStatus::WAITING_VERIFICATION, $reg->fresh()->status);
        $this->assertNull($reg->fresh()->decided_by);
        $this->assertNull($reg->fresh()->decided_at);
        $this->assertNull($reg->fresh()->classroom_id);
        $this->assertFalse($reg->student()->exists());
    }

    public function test_authorization_http_methods_and_internal_fields(): void
    {
        $reg = $this->registration();
        auth()->logout();
        $this->accept($reg)->assertRedirect('/login');
        $this->reject($reg)->assertRedirect('/login');
        foreach ([UserRole::GURU, UserRole::SISWA] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
            $this->accept($reg)->assertForbidden();
            $this->reject($reg)->assertForbidden();
        }
        $inactive = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => false]);
        $this->actingAs($inactive);
        $this->accept($reg)->assertRedirect('/login');
        $this->assertUnconverted($reg);
        $this->actingAs($this->admin)->get($this->base($reg).'/accept')->assertMethodNotAllowed();
        $this->post($this->base($reg).'/reject')->assertMethodNotAllowed();
        $this->accept($reg, ['user_id' => $this->admin->id, 'status' => 'rejected', 'decided_by' => $this->super->id, 'nis' => 'fake', 'amount' => 1, 'quota' => 9999, 'student_id' => 999])->assertSessionHasNoErrors();
        $this->assertSame($reg->user_id, $reg->student()->first()->user_id);
        $this->assertSame($this->admin->id, $reg->fresh()->decided_by);
        $this->assertSame(125000, SppBill::first()->amount);
    }

    public function test_nonwaiting_states_and_final_metadata_block_both_decisions(): void
    {
        foreach ([RegistrationStatus::PENDING_DOCUMENTS, RegistrationStatus::REVISION, RegistrationStatus::ACCEPTED, RegistrationStatus::REJECTED] as $status) {
            $reg = $this->registration(['status' => $status]);
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->reject($reg)->assertSessionHasErrors('decision');
            $this->assertSame($status, $reg->fresh()->status);
        }
        $reg = $this->registration(['decided_by' => $this->admin->id, 'decided_at' => now()]);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->reject($reg)->assertSessionHasErrors('decision');
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
    }

    public function test_every_required_type_and_conditional_kip_must_be_present_and_approved(): void
    {
        $this->track->update(['requires_kip' => true]);
        $reg = $this->registration();
        foreach ($reg->documents()->get() as $doc) {
            foreach ([DocumentStatus::PENDING, DocumentStatus::REJECTED] as $status) {
                $doc->update(['status' => $status]);
                $this->accept($reg)->assertSessionHasErrors('decision');
                $this->reject($reg)->assertSessionHasErrors('decision');
                $this->assertUnconverted($reg);
            }
            $doc->update(['status' => DocumentStatus::APPROVED]);
            $attributes = $doc->getAttributes();
            $doc->delete();
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->reject($reg)->assertSessionHasErrors('decision');
            DB::table('ppdb_documents')->insert($attributes);
        }
        $this->accept($reg)->assertSessionHasNoErrors();
        $this->assertSame(RegistrationStatus::ACCEPTED, $reg->fresh()->status);
    }

    public function test_approved_files_still_require_private_path_availability_and_allowed_mime(): void
    {
        $reg = $this->registration();
        $doc = $reg->documents()->first();
        $original = $doc->file_path;
        foreach (['../secret.png', 'ppdb_documents/999/missing.png', 'ppdb_documents/'.$reg->id.'/missing.png'] as $path) {
            $doc->update(['file_path' => $path]);
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->reject($reg)->assertSessionHasErrors('decision');
            $this->assertUnconverted($reg);
        }
        $doc->update(['file_path' => $original]);
        Storage::disk('local')->put($original, '<html>unsafe</html>');
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_acceptance_copies_biodata_generates_nis_and_exact_twelve_snapshot_bills(): void
    {
        $reg = $this->registration();
        $submitted = $reg->submitted_at->toISOString();
        $this->accept($reg)->assertRedirect($this->base($reg))->assertSessionHasNoErrors();
        $student = $reg->student()->firstOrFail();
        foreach (['user_id', 'nisn', 'nik', 'full_name', 'gender', 'address', 'phone', 'father_name', 'mother_name', 'guardian_name', 'guardian_phone', 'birth_place', 'ppdb_wave_id', 'ppdb_track_id'] as $field) {
            $this->assertSame($reg->$field, $student->$field, $field);
        }
        $this->assertSame($reg->birth_date->toDateString(), $student->birth_date->toDateString());
        $this->assertSame('20240001', $student->nis);
        $this->assertSame($reg->id, $student->ppdb_registration_id);
        $this->assertSame($this->year->id, $student->entry_academic_year_id);
        $this->assertSame($this->classroom->id, $student->classroom_id);
        $this->assertSame(StudentStatus::ACTIVE, $student->status);
        $this->assertSame(UserRole::SISWA, $student->user->role);
        $this->assertSame(RegistrationStatus::ACCEPTED, $reg->fresh()->status);
        $this->assertSame($this->admin->id, $reg->fresh()->decided_by);
        $this->assertNotNull($reg->fresh()->decided_at);
        $this->assertSame($submitted, $reg->fresh()->submitted_at->toISOString());
        $this->assertNull($reg->fresh()->admin_note);
        $bills = $student->sppBills()->orderBy('year')->orderBy('month')->get();
        $this->assertCount(12, $bills);
        foreach ($bills as $i => $bill) {
            $date = $this->year->start_date->copy()->startOfMonth()->addMonths($i);
            $this->assertSame($date->month, $bill->month);
            $this->assertSame($date->year, $bill->year);
            $this->assertSame($date->toDateString(), $bill->due_date->toDateString());
            $this->assertSame(125000, $bill->amount);
            $this->assertSame(SppBillStatus::UNPAID, $bill->status);
            $this->assertSame($this->year->id, $bill->academic_year_id);
            $this->assertNull($bill->paid_at);
            $this->assertNull($bill->spp_payment_id);
        }
        $this->tariff->update(['amount_per_month' => 200000]);
        $this->assertSame([125000], $student->sppBills()->pluck('amount')->unique()->all());
        $this->assertDatabaseCount('spp_payments', 0);
        foreach ($reg->documents as $doc) {
            Storage::disk('local')->assertExists($doc->file_path);
        }
        $this->actingAs($reg->user)->get('/siswa/ppdb')->assertOk()->assertSee($student->nis)->assertSee('VII A')->assertSee('Selamat');
        $this->get('/siswa/spp')->assertOk();
        $this->get('/siswa/ppdb/biodata')->assertSessionHasErrors('registration');
    }

    public function test_two_admins_repeat_and_cross_decisions_do_not_overwrite_or_allocate_again(): void
    {
        $reg = $this->registration();
        $version = $this->version($reg);
        $this->accept($reg)->assertSessionHasNoErrors();
        $decision = $reg->fresh()->only(['decided_by', 'decided_at', 'classroom_id']);
        $this->actingAs($this->super);
        $this->accept($reg, ['version' => $version])->assertSessionHasErrors('decision');
        $this->reject($reg, ['version' => $version])->assertSessionHasErrors('decision');
        $this->assertEquals($decision, $reg->fresh()->only(['decided_by', 'decided_at', 'classroom_id']));
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('spp_bills', 12);
        $next = $this->registration();
        $this->accept($next)->assertSessionHasNoErrors();
        $this->assertSame('20240002', $next->student()->first()->nis);
        $this->assertSame($this->super->id, $next->fresh()->decided_by);
    }

    public function test_rejection_optional_note_both_admins_and_final_dashboard_without_academic_data(): void
    {
        foreach ([$this->admin, $this->super] as $i => $actor) {
            $reg = $this->registration();
            $this->actingAs($actor);
            $this->reject($reg, ['admin_note' => str_repeat('x', 4001)])->assertSessionHasErrors('admin_note');
            $note = $i ? '<script>alert(1)</script>' : null;
            $this->reject($reg, ['admin_note' => $note])->assertSessionHasNoErrors();
            $this->assertSame(RegistrationStatus::REJECTED, $reg->fresh()->status);
            $this->assertSame($actor->id, $reg->fresh()->decided_by);
            $this->assertNotNull($reg->fresh()->decided_at);
            $this->assertSame($note, $reg->fresh()->admin_note);
            $decidedAt = $reg->fresh()->decided_at->toISOString();
            $this->reject($reg, ['admin_note' => 'Tidak boleh menimpa'])->assertSessionHasErrors('decision');
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->assertSame($decidedAt, $reg->fresh()->decided_at->toISOString());
            $this->actingAs($reg->user)->get('/siswa/ppdb')->assertOk()->assertSee('Tidak Diterima')->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('Ubah Biodata');
            $this->get('/siswa/spp')->assertRedirect('/siswa/ppdb');
            $this->get('/siswa/ppdb/biodata')->assertSessionHasErrors('registration');
        }
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
    }

    public function test_classroom_required_invalid_foreign_year_full_and_allowed_grade(): void
    {
        $reg = $this->registration();
        $this->accept($reg, ['classroom_id' => null])->assertSessionHasErrors('classroom_id');
        $this->accept($reg, ['classroom_id' => 999])->assertSessionHasErrors('classroom_id');
        $this->accept($reg, ['classroom_id' => [$this->classroom->id]])->assertSessionHasErrors('classroom_id');
        $otherYear = AcademicYear::create(['name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $other = Classroom::create(['academic_year_id' => $otherYear->id, 'name' => 'VII X', 'grade_level' => 7, 'capacity' => 32]);
        $this->accept($reg, ['classroom_id' => $other->id])->assertSessionHasErrors('decision');
        $this->classroom->update(['capacity' => 0]);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->classroom->update(['capacity' => 32, 'grade_level' => 10]);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertUnconverted($reg);
        $this->classroom->update(['grade_level' => 8]);
        $this->accept($reg)->assertSessionHasNoErrors();
    }

    public function test_missing_zero_and_last_quota_are_enforced_without_partial_conversion(): void
    {
        $reg = $this->registration();
        $this->quota->delete();
        $this->accept($reg)->assertSessionHasErrors('decision');
        $quota = PpdbQuota::create(['ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id, 'quota' => 0]);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertUnconverted($reg);
        $quota->update(['quota' => 1]);
        $second = $this->registration();
        $this->accept($reg)->assertSessionHasNoErrors();
        $this->actingAs($this->super);
        $this->accept($second)->assertSessionHasErrors('decision');
        $this->assertUnconverted($second);
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('spp_bills', 12);
        $this->assertSame(1, PpdbRegistration::where('status', RegistrationStatus::ACCEPTED)->count());
    }

    public function test_last_classroom_seat_includes_inactive_assigned_students(): void
    {
        $this->classroom->update(['capacity' => 1]);
        $first = $this->registration();
        $second = $this->registration();
        $this->accept($first)->assertSessionHasNoErrors();
        $first->student()->update(['status' => StudentStatus::INACTIVE]);
        $this->actingAs($this->super);
        $this->accept($second)->assertSessionHasErrors('decision');
        $this->assertUnconverted($second);
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('spp_bills', 12);
    }

    public function test_tariff_missing_invalid_and_zero_uses_exact_combination(): void
    {
        $reg = $this->registration();
        $this->tariff->delete();
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertUnconverted($reg);
        $tariff = SppTariff::create(['academic_year_id' => $this->year->id, 'ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id, 'amount_per_month' => -1]);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $tariff->update(['amount_per_month' => 4294967296]);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $tariff->update(['amount_per_month' => 0]);
        $this->accept($reg)->assertSessionHasNoErrors();
        $this->assertSame(0, (int) SppBill::sum('amount'));
        $this->assertDatabaseCount('spp_bills', 12);
    }

    public function test_invalid_academic_period_and_wave_year_rollback(): void
    {
        $reg = $this->registration();
        foreach ([['start_date' => '2024-08-01'], ['start_date' => '2024-07-01', 'end_date' => '2025-05-31'], ['end_date' => '2026-06-30']] as $bad) {
            $this->year->update($bad);
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->assertUnconverted($reg);
        }
        $this->year->update(['start_date' => '2024-07-01', 'end_date' => '2025-06-30']);
        $other = AcademicYear::create(['name' => 'Other', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $this->wave->update(['academic_year_id' => $other->id]);
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('spp_bills', 0);
    }

    public function test_duplicate_student_identity_and_nis_collision_are_safe(): void
    {
        $existing = $this->registration();
        $this->accept($existing)->assertSessionHasNoErrors();
        $reg = $this->registration();
        $this->mock(NisGenerator::class)->shouldReceive('generate')->once()->andReturn('20240001');
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertUnconverted($reg);
        $student = $existing->student()->first();
        foreach (['nisn' => $reg->nisn, 'user_id' => $reg->user_id, 'ppdb_registration_id' => $reg->id] as $key => $value) {
            $original = $student->$key;
            $student->update([$key => $value]);
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->reject($reg)->assertSessionHasErrors('decision');
            $student->update([$key => $original]);
        }
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('spp_bills', 12);
    }

    public function test_generator_failure_and_student_unique_constraint_rollback_without_sql_leak(): void
    {
        $reg = $this->registration();
        $this->mock(NisGenerator::class)->shouldReceive('generate')->once()->andThrow(new \OverflowException('sensitive generator detail'));
        $this->accept($reg)->assertSessionHasErrors('decision');
        $this->assertUnconverted($reg);
        $this->assertDatabaseCount('spp_bills', 0);
        $this->assertStringNotContainsString('sensitive', session('errors')->first('decision'));
        $this->app->forgetInstance(NisGenerator::class);
        $this->app->forgetInstance(ConvertRegistrationToStudent::class);
        Student::creating(fn ($student) => $student->user_id = 999999);
        try {
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->assertUnconverted($reg);
            $this->assertDatabaseCount('students', 0);
            $this->assertDatabaseCount('spp_bills', 0);
            $this->assertStringNotContainsString('SQL', session('errors')->first('decision'));
        } finally {
            Student::flushEventListeners();
        }
    }

    public function test_fifth_bill_failure_rolls_back_everything_and_next_nis_remains_available(): void
    {
        $reg = $this->registration();
        $count = 0;
        SppBill::creating(function () use (&$count) {
            if (++$count === 5) {
                throw new \RuntimeException('simulated failure');
            }
        });
        try {
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->assertUnconverted($reg);
            $this->assertDatabaseCount('students', 0);
            $this->assertDatabaseCount('spp_bills', 0);
        } finally {
            SppBill::flushEventListeners();
        }
        $this->accept($reg)->assertSessionHasNoErrors();
        $this->assertSame('20240001', $reg->student()->first()->nis);
        $this->assertDatabaseCount('spp_bills', 12);
    }

    public function test_stale_form_detects_resubmission_and_replaced_file_even_if_approved(): void
    {
        $reg = $this->registration();
        $version = $this->version($reg);
        $reg->update(['submitted_at' => now()->subDay()]);
        $this->accept($reg, ['version' => $version])->assertSessionHasErrors('decision');
        $this->reject($reg, ['version' => $version])->assertSessionHasErrors('decision');
        $version = $this->version($reg);
        $reg->documents()->first()->update(['file_path' => UploadedFile::fake()->image('replaced.png')->store('ppdb_documents/'.$reg->id, 'local')]);
        $this->accept($reg, ['version' => $version])->assertSessionHasErrors('decision');
        $this->assertUnconverted($reg);
        $this->accept($reg)->assertSessionHasNoErrors();
    }

    public function test_cancelled_bill_save_cannot_leave_eleven_bills_or_an_accepted_registration(): void
    {
        $reg = $this->registration();
        $count = 0;
        SppBill::creating(function () use (&$count) {
            return ++$count !== 5;
        });
        try {
            $this->accept($reg)->assertSessionHasErrors('decision');
            $this->assertUnconverted($reg);
            $this->assertDatabaseCount('students', 0);
            $this->assertDatabaseCount('spp_bills', 0);
        } finally {
            SppBill::flushEventListeners();
        }
    }

    public function test_master_edits_keep_capacity_quota_and_historical_bill_amount_consistent(): void
    {
        $first = $this->registration();
        $second = $this->registration();
        $this->accept($first)->assertSessionHasNoErrors();
        $this->accept($second)->assertSessionHasNoErrors();
        $this->actingAs($this->super);
        $this->put('/admin/classrooms/'.$this->classroom->id, ['academic_year_id' => $this->year->id, 'name' => 'VII A', 'grade_level' => 7, 'capacity' => 1])->assertSessionHasErrors('data');
        $this->assertSame(32, $this->classroom->fresh()->capacity);
        $this->post('/admin/ppdb-quotas', ['ppdb_wave_id' => $this->wave->id, 'quotas' => [$this->track->id => 1]])->assertSessionHasErrors('data');
        $this->assertSame(10, $this->quota->fresh()->quota);
        $this->put('/admin/spp-tariffs/'.$this->tariff->id, ['academic_year_id' => $this->year->id, 'ppdb_wave_id' => $this->wave->id, 'ppdb_track_id' => $this->track->id, 'amount_per_month' => 250000])->assertSessionHasNoErrors();
        $third = $this->registration();
        $this->accept($third)->assertSessionHasNoErrors();
        $this->assertSame(125000, $first->student()->first()->sppBills()->first()->amount);
        $this->assertSame(250000, $third->student()->first()->sppBills()->first()->amount);
    }

    public function test_login_role_redirects_and_unconverted_spp_access_regression(): void
    {
        $reg = $this->registration();
        foreach ([[$this->super, '/admin'], [$this->admin, '/admin'], [User::factory()->create(['role' => UserRole::GURU]), '/guru'], [$reg->user, '/siswa']] as [$user,$target]) {
            auth()->logout();
            $this->post('/login', ['email' => $user->email, 'password' => 'isolated-fixture-pass-2026'])->assertRedirect($target);
        }
        $this->get('/siswa/spp')->assertRedirect('/siswa/ppdb');
        $this->get('/')->assertOk();
        $this->get('/ppdb')->assertOk();
    }

    public function test_decision_views_and_visual_fixtures(): void
    {
        $reg = $this->registration();
        $this->capture('ready', $this->get($this->base($reg))->assertOk()->assertSee('Siap Diputuskan')->assertSee('Pilih kelas tujuan'));
        $this->quota->update(['quota' => 0]);
        $this->from($this->base($reg))->accept($reg)->assertSessionHasErrors('decision');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->capture('quota-full', $this->get($this->base($reg))->assertOk()->assertSee('Kuota jalur pada gelombang ini sudah penuh'));
        $this->quota->update(['quota' => 10]);
        $this->classroom->update(['capacity' => 0]);
        $this->from($this->base($reg))->accept($reg)->assertSessionHasErrors('decision');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->capture('class-full', $this->get($this->base($reg))->assertOk()->assertSee('Kapasitas kelas sudah penuh'));
        $this->classroom->update(['capacity' => 32]);
        $this->tariff->delete();
        $this->from($this->base($reg))->accept($reg)->assertSessionHasErrors('decision');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->capture('tariff-missing', $this->get($this->base($reg))->assertOk()->assertSee('Tarif SPP belum diatur'));
        $this->tariff->replicate()->save();
        $this->accept($reg)->assertSessionHasNoErrors();
        $this->capture('accepted', $this->get($this->base($reg))->assertOk()->assertSee('20240001')->assertDontSee('accept-registration-form'));
        $this->actingAs($reg->user);
        $this->capture('student-accepted', $this->get('/siswa/ppdb')->assertOk()->assertSee('Selamat'));
        $this->actingAs($this->super);
        $rejected = $this->registration();
        $this->reject($rejected, ['admin_note' => 'Terima kasih telah mengikuti seleksi.'])->assertSessionHasNoErrors();
        $this->capture('rejected', $this->get($this->base($rejected))->assertOk()->assertSee('Tidak Diterima')->assertDontSee('accept-registration-form'));
        $this->actingAs($rejected->user);
        $this->capture('student-rejected', $this->get('/siswa/ppdb')->assertOk()->assertSee('Terima kasih telah mengikuti seleksi.'));
    }

    private function capture(string $name, $response): void
    {
        if ($directory = getenv('DECISION_PREVIEW_DIR')) {
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
            $css = 'file:///'.str_replace('\\', '/', public_path('build/'.$manifest['resources/css/app.css']['file']));
            $js = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));
            $html = str_replace('</head>', '<link rel="stylesheet" href="'.$css.'"></head>', $response->getContent());
            $html = str_replace('</body>', '<script type="module">'.$js.'</script></body>', $html);
            file_put_contents($directory.'/'.$name.'.html', $html);
        }
    }
}
