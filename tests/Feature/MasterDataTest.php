<?php

namespace Tests\Feature;

use App\Enums\PpdbRegistrationStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbQuota;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppBill;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true]);
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => UserRole::SUPERADMIN, 'is_active' => true]));
    }

    public function test_master_creation_and_constraints(): void
    {
        $year = ['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => 1];
        $this->post('/admin/academic-years', $year)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/academic-years', $year)->assertSessionHasErrors('name');
        $id = DB::table('academic_years')->value('id');
        $guru = User::factory()->create(['role' => UserRole::GURU]);
        $class = ['academic_year_id' => $id, 'name' => 'VII A', 'grade_level' => 7, 'homeroom_teacher_id' => $guru->id, 'capacity' => 32];
        $this->post('/admin/classrooms', $class)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/classrooms', array_merge($class, ['name' => 'VII B', 'homeroom_teacher_id' => auth()->id()]))->assertSessionHasErrors('homeroom_teacher_id');
        $wave = ['academic_year_id' => $id, 'name' => 'Gelombang 1', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_active' => 1];
        $this->post('/admin/ppdb-waves', $wave)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/ppdb-waves', $wave)->assertSessionHasErrors('name');
        $this->post('/admin/ppdb-tracks', ['name' => 'Reguler', 'code' => 'REG', 'requires_kip' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $wid = DB::table('ppdb_waves')->value('id');
        $tid = DB::table('ppdb_tracks')->value('id');
        $this->post('/admin/ppdb-quotas', ['ppdb_wave_id' => $wid, 'quotas' => [$tid => 10]])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/spp-tariffs', ['academic_year_id' => $id, 'ppdb_wave_id' => $wid, 'ppdb_track_id' => $tid, 'amount_per_month' => 150000])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/teachers', ['user_id' => $guru->id, 'nip' => '123', 'subject' => 'IPA', 'show_on_profile' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/teachers', ['user_id' => $guru->id, 'nip' => '124'])->assertSessionHasErrors('user_id');
        foreach (['/admin/academic-years', '/admin/classrooms', '/admin/ppdb-waves', '/admin/ppdb-tracks', '/admin/ppdb-quotas', '/admin/spp-tariffs', '/admin/users', '/admin/teachers'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/profil')->assertOk()->assertSee($guru->name);
        $this->get('/ppdb')->assertOk();
        $this->delete('/admin/academic-years/'.$id)->assertSessionHasErrors('data');
        $this->delete('/admin/ppdb-waves/'.$wid)->assertSessionHasErrors('data');
        $this->assertDatabaseCount('ppdb_quotas', 1);
    }

    public function test_role_restrictions_and_lockout(): void
    {
        $this->post('/logout');
        foreach (['academic-years', 'classrooms', 'ppdb-waves', 'ppdb-tracks', 'ppdb-quotas', 'spp-tariffs', 'users', 'teachers'] as $module) {
            $this->get('/admin/'.$module)->assertRedirect('/login');
        }
        foreach (['admin', 'guru', 'siswa'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => true]));
            foreach (['academic-years', 'classrooms', 'ppdb-waves', 'ppdb-tracks', 'ppdb-quotas', 'spp-tariffs', 'users', 'teachers'] as $module) {
                $this->post('/admin/'.$module, [])->assertForbidden();
            }
        }
        $super = User::where('role', UserRole::SUPERADMIN)->first();
        $this->actingAs($super);
        $this->put('/admin/users/'.$super->id, ['name' => $super->name, 'email' => $super->email, 'role' => 'siswa', 'is_active' => 0])->assertSessionHasErrors('data');
        $this->delete('/admin/users/'.$super->id)->assertSessionHasErrors('data');
    }

    public function test_activation_and_user_password_retention(): void
    {
        foreach ([1, 2] as $i) {
            $this->post('/admin/academic-years', ['name' => 'Year '.$i, 'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => 1])->assertRedirect()->assertSessionHasNoErrors();
        }$this->assertSame(1, DB::table('academic_years')->where('is_active', true)->count());
        $user = User::factory()->create(['role' => UserRole::SISWA]);
        $hash = $user->password;
        $this->put('/admin/users/'.$user->id, ['name' => 'Ubah', 'email' => $user->email, 'role' => 'siswa', 'is_active' => 1, 'password' => ''])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($hash, $user->fresh()->password);
        $this->patch('/admin/academic-years/'.DB::table('academic_years')->value('id').'/activate')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('academic_years')->where('is_active', true)->count());
    }

    public function test_quota_accepted_guard_and_tariff_history(): void
    {
        $year = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true]);
        $wave = PpdbWave::create(['academic_year_id' => $year->id, 'name' => 'G1', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_active' => true]);
        $track = PpdbTrack::create(['name' => 'Reguler', 'code' => 'REG']);
        $studentUser = User::factory()->create(['role' => UserRole::SISWA, 'is_active' => true]);
        $registration = PpdbRegistration::create(['user_id' => $studentUser->id, 'registration_number' => 'UJI-1', 'academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id, 'full_name' => 'Siswa Uji', 'nisn' => '9999999999', 'nik' => '9999999999999999', 'family_card_number' => '9999999999999999', 'gender' => 'L', 'birth_place' => 'Uji', 'birth_date' => '2012-01-01', 'address' => 'Uji', 'phone' => '08123456789', 'previous_school' => 'MI', 'graduation_year' => 2026, 'father_name' => 'Ayah', 'father_job' => 'Uji', 'mother_name' => 'Ibu', 'mother_job' => 'Uji', 'guardian_phone' => '08123456789', 'status' => PpdbRegistrationStatus::ACCEPTED]);
        $this->post('/admin/ppdb-quotas', ['ppdb_wave_id' => $wave->id, 'quotas' => [$track->id => 0]])->assertSessionHasErrors('data');
        $this->post('/admin/ppdb-quotas', ['ppdb_wave_id' => $wave->id, 'quotas' => [$track->id => 5]])->assertRedirect()->assertSessionHasNoErrors();
        $quota = PpdbQuota::first();
        $this->delete('/admin/ppdb-quotas/'.$quota->id)->assertSessionHasErrors('data');
        $class = Classroom::create(['academic_year_id' => $year->id, 'name' => 'VII A', 'grade_level' => 7, 'capacity' => 32]);
        $student = Student::create(['user_id' => $studentUser->id, 'nis' => '20260001', 'nisn' => '9999999999', 'full_name' => 'Siswa Uji', 'gender' => 'L', 'birth_place' => 'Uji', 'birth_date' => '2012-01-01', 'address' => 'Uji', 'phone' => '08123456789', 'father_name' => 'Ayah', 'mother_name' => 'Ibu', 'guardian_phone' => '08123456789', 'classroom_id' => $class->id, 'entry_academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id]);
        $bill = SppBill::create(['student_id' => $student->id, 'academic_year_id' => $year->id, 'month' => 7, 'year' => 2026, 'amount' => 150000, 'due_date' => '2026-07-01', 'status' => 'unpaid']);
        $tariff = SppTariff::create(['academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id, 'amount_per_month' => 150000]);
        $this->put('/admin/spp-tariffs/'.$tariff->id, ['amount_per_month' => 200000])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(150000, $bill->fresh()->amount);
        $this->delete('/admin/spp-tariffs/'.$tariff->id)->assertSessionHasErrors('data');
        $other = AcademicYear::create(['name' => '2027/2028', 'start_date' => '2027-07-01', 'end_date' => '2028-06-30']);
        $this->post('/admin/spp-tariffs', ['academic_year_id' => $other->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id, 'amount_per_month' => 1])->assertSessionHasErrors('ppdb_wave_id');
    }

    public function test_teacher_account_retention_role_guard_and_form_rendering(): void
    {
        $teacherUser = User::factory()->create(['role' => UserRole::GURU, 'is_active' => true]);
        $profile = Teacher::create(['user_id' => $teacherUser->id, 'show_on_profile' => true]);
        $this->put('/admin/users/'.$teacherUser->id, ['name' => $teacherUser->name, 'email' => $teacherUser->email, 'role' => 'siswa', 'is_active' => 1])->assertSessionHasErrors('data');
        $this->put('/admin/teachers/'.$profile->id, ['user_id' => $teacherUser->id, 'show_on_profile' => 0])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/profil')->assertDontSee($teacherUser->name);
        $this->delete('/admin/teachers/'.$profile->id)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $teacherUser->id]);
        foreach (['academic-years', 'classrooms', 'ppdb-waves', 'ppdb-tracks', 'spp-tariffs', 'users', 'teachers'] as $module) {
            $response = $this->get('/admin/'.$module.'/create')->assertOk();
            if ($dir = getenv('MASTER_PREVIEW_DIR')) {
                $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
                $css = 'file:///'.str_replace('\\', '/', public_path('build/'.$manifest['resources/css/app.css']['file']));
                $js = file_get_contents(public_path('build/'.$manifest['resources/js/app.js']['file']));
                $html = str_replace('</head>', '<link rel="stylesheet" href="'.$css.'"></head>', $response->getContent());
                $html = str_replace('</body>', '<script type="module">'.$js.'</script></body>', $html);
                file_put_contents($dir.'/'.$module.'.html', $html);
            }
        }
    }

    public function test_user_creation_validation_hashing_and_disabled_login(): void
    {
        $secret = Str::random(20);
        $data = ['name' => 'Akun Uji', 'email' => 'akun-uji@example.test', 'password' => $secret, 'password_confirmation' => $secret, 'role' => UserRole::SISWA->value, 'is_active' => 1];
        $this->post('/admin/users', $data)->assertRedirect()->assertSessionHasNoErrors();
        $user = User::where('email', $data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($secret, $user->password));
        $this->post('/admin/users', $data)->assertSessionHasErrors('email');
        $this->post('/admin/users', array_merge($data, ['email' => 'lain@example.test', 'role' => 'other']))->assertSessionHasErrors('role');
        $this->put('/admin/users/'.$user->id, ['name' => $user->name, 'email' => $user->email, 'role' => 'siswa', 'is_active' => 0])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => $secret])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
