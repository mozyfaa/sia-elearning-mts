<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbRegistration;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('session.driver'));
        $this->artisan('migrate', ['--force' => true]);
        $this->seed([UserSeeder::class, AcademicDataSeeder::class, ExampleStudentSeeder::class]);
        $this->withoutVite();
    }

    public function test_admin_displays_identity_finance_and_changes_academic_status_only(): void
    {
        $student = Student::firstOrFail();
        $payment = $student->payments()->firstOrFail();
        $payment->update(['voided_at' => now()]);
        $student->update(['guardian_name' => 'Wali Uji']);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $base = '/admin/students/'.$student->id;
        $this->get($base)->assertOk()->assertSee('Aktif')->assertSee('Laki-laki')->assertSee('Wali Uji')->assertSee($student->father_name)->assertSee($student->mother_name)->assertSee($student->classroom->homeroomTeacher->name)->assertSee('Dibatalkan')->assertSee($payment->method->label())->assertSee($payment->paid_at->format('d/m/Y'))->assertSee(number_format($payment->total_amount, 0, ',', '.'));
        $this->get('/admin/students')->assertOk()->assertSee('Perempuan');
        $this->patch($base.'/status', ['original_status' => 'active', 'status' => 'lulus'])->assertSessionHasErrors('status');
        $this->patch($base.'/status', ['original_status' => 'active', 'status' => 'inactive', 'is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($student->fresh()->isActive());
        $this->assertTrue($student->user->isActive());
        $this->get('/admin/students?status=inactive')->assertSee($student->full_name)->assertSee('Tidak Aktif');
        $this->actingAs($student->user)->get('/siswa/spp')->assertRedirect('/siswa/ppdb');
        $this->actingAs(User::where('role', 'superadmin')->firstOrFail())->patch($base.'/status', ['original_status' => 'inactive', 'status' => 'active'])->assertSessionHasNoErrors();
        $this->assertTrue($student->fresh()->isActive());
        $this->assertCount(12, $student->sppBills);
    }

    public function test_transfer_checks_current_occupancy_and_preserves_history(): void
    {
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        [$first,$second,$third] = Student::orderBy('id')->get()->all();
        $reg = PpdbRegistration::create(array_merge($first->only(['user_id', 'full_name', 'nisn', 'nik', 'gender', 'birth_date', 'birth_place', 'address', 'phone', 'father_name', 'mother_name', 'guardian_phone', 'ppdb_wave_id', 'ppdb_track_id', 'classroom_id']), [
            'nik' => '0000000000000001', 'academic_year_id' => $first->entry_academic_year_id, 'family_card_number' => '0000000000000002', 'previous_school' => 'MI Uji', 'graduation_year' => 2026, 'father_job' => 'Petani', 'mother_job' => 'Petani', 'registration_number' => 'PPDB-UJI', 'status' => 'accepted', 'decided_at' => now(), 'decided_by' => auth()->id(),
        ]));
        $first->update(['ppdb_registration_id' => $reg->id]);
        $history = fn () => [$reg->fresh()->getRawOriginal(), $first->sppBills()->get()->toArray(), $first->payments()->get()->toArray()];
        $before = $history();
        $origin = $first->classroom_id;
        $target = $second->classroom;
        $second->update(['status' => 'inactive']);
        $transfer = fn ($id) => $this->post('/admin/students/'.$first->id.'/transfer', ['original_classroom_id' => $origin, 'classroom_id' => $id, 'nis' => 'FORGED', 'user_id' => 999999]);
        $target->update(['capacity' => 1]);
        $transfer($target->id)->assertSessionHasErrors('classroom_id');
        $transfer(9999)->assertSessionHasErrors('classroom_id');
        $year = AcademicYear::create(['name' => 'Historis', 'start_date' => '2024-07-01', 'end_date' => '2025-06-30']);
        $foreign = Classroom::create(['name' => 'VII X', 'academic_year_id' => $year->id, 'grade_level' => 7, 'capacity' => 32]);
        $transfer($foreign->id)->assertSessionHasErrors('classroom_id');
        $transfer($origin)->assertSessionHasNoErrors();
        $this->assertEquals($origin, $first->fresh()->classroom_id);
        $target->update(['capacity' => 2]);
        $transfer($target->id)->assertSessionHasNoErrors();
        $transfer($target->id)->assertSessionHasErrors('classroom_id');
        $this->post('/admin/students/'.$third->id.'/transfer', ['original_classroom_id' => $third->classroom_id, 'classroom_id' => $target->id])->assertSessionHasErrors('classroom_id');
        $this->assertSame($target->id, $first->fresh()->classroom_id);
        foreach (['nis', 'entry_academic_year_id', 'user_id', 'ppdb_wave_id', 'ppdb_track_id'] as $key) {
            $this->assertSame($first->$key, $first->fresh()->$key);
        }
        $this->assertSame($before, $history());
        $this->actingAs(User::where('role', 'superadmin')->firstOrFail())->put('/admin/classrooms/'.$target->id, array_merge($target->only(['name', 'academic_year_id', 'grade_level']), ['capacity' => 1]))->assertSessionHasErrors('data');
    }

    public function test_guest_wrong_roles_and_disabled_admin_cannot_mutate(): void
    {
        $student = Student::firstOrFail();
        $base = '/admin/students/'.$student->id;
        $this->get($base)->assertRedirect('/login');
        foreach (['guru', 'siswa'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            $this->post($base.'/transfer')->assertForbidden();
            $this->patch($base.'/status')->assertForbidden();
        }
        $admin = User::where('role', 'admin')->firstOrFail();
        $admin->update(['is_active' => false]);
        $this->actingAs($admin)->patch($base.'/status')->assertRedirect('/login');
        $this->assertTrue($student->fresh()->isActive());
    }
}
