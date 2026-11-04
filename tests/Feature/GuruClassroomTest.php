<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicDataSeeder;
use Database\Seeders\ExampleStudentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GuruClassroomTest extends TestCase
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

    public function test_ownership_and_existing_inactive_visibility_on_direct_urls(): void
    {
        $guru = User::where('role', 'guru')->firstOrFail();
        $room = $guru->homeroomClassrooms()->firstOrFail();
        $other = Classroom::whereKeyNot($room->id)->firstOrFail();
        $student = $room->students()->firstOrFail();
        $otherStudent = $other->students()->firstOrFail();
        $url = '/guru/classes/'.$room->id;
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($student->user)->get($url)->assertForbidden();
        $this->actingAs($guru)->get('/guru')->assertOk();
        $this->get('/guru/classes')->assertSee($room->name)->assertDontSee($other->name);
        $this->get('/guru/classes/'.$other->id)->assertForbidden();
        $this->get('/guru/classes/'.$other->id.'/students/'.$student->id)->assertForbidden();
        $this->get($url.'/students/'.$otherStudent->id)->assertForbidden();
        $this->post($url.'/students/'.$student->id)->assertMethodNotAllowed();
        $this->post('/admin/spp/payments', [])->assertForbidden();
        $student->update(['status' => 'inactive']);
        $this->get($url)->assertOk()->assertDontSee($student->full_name)->assertSee('Belum ada santri aktif');
        $this->get($url.'/students/'.$student->id)->assertOk()->assertSee($student->full_name);
        $this->get('/guru/classes')->assertViewHas('classrooms', fn ($rooms) => $rooms->first()->active_count === 0 && $rooms->first()->students_count === 1);
        $other->update(['homeroom_teacher_id' => $guru->id]);
        $room->academicYear->update(['is_active' => false]);
        $this->get('/guru/classes')->assertSee($other->name)->assertSee($room->name);
        $guru->homeroomClassrooms()->update(['homeroom_teacher_id' => null]);
        $this->get('/guru/classes')->assertSee('Tidak Ada Kelas yang Diampu');
    }

    public function test_month_boundaries_paid_counts_history_and_eager_loading(): void
    {
        $this->travelTo(Carbon::parse('2026-07-10 12:00:00'));
        $guru = User::where('role', 'guru')->firstOrFail();
        $room = $guru->homeroomClassrooms()->firstOrFail();
        $student = $room->students()->firstOrFail();
        $url = '/guru/classes/'.$room->id;
        $bills = $student->sppBills()->where('status', 'unpaid')->orderBy('due_date')->get();
        foreach ([-1, 0, 1] as $i => $offset) {
            $bills[$i]->update(['due_date' => today()->addDays($offset)]);
            $this->assertSame($offset < 0 ? 'Menunggak' : 'Belum Lunas', $bills[$i]->status_label);
        }
        $year = AcademicYear::create(['name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $student->sppBills()->create(['academic_year_id' => $year->id, 'month' => 7, 'year' => 2025, 'amount' => 200, 'due_date' => '2025-07-01', 'status' => 'unpaid']);
        $this->actingAs($guru)->get($url)->assertOk()->assertSee('Lunas Bulan Berjalan')->assertSee('2025/2026')->assertSee('2026/2027');
        $detail = $url.'/students/'.$student->id;
        $this->get($detail)->assertOk()->assertSee('Menunggak')->assertSee('Belum Lunas')->assertSee('Lunas')->assertViewHas('student', fn ($s) => $s->payments->isNotEmpty() && $s->payments->every(fn ($p) => $p->relationLoaded('bills')));
        $page = $this->get($url)->getContent();
        $this->assertMatchesRegularExpression('/Lunas Bulan Berjalan<\/p>\s*<h3[^>]*>\s*1 Santri/s', $page);
        $this->get('/guru/classes')->assertViewHas('classrooms', fn ($rooms) => ! $rooms->first()->relationLoaded('students') && $rooms->first()->overdue_count === 1);
        $payment = $student->payments()->firstOrFail();
        $payment->update(['voided_at' => now()]);
        $this->get($detail)->assertDontSee($payment->receipt_number)->assertSee('Belum ada pembayaran');
        $student->sppBills()->delete();
        $this->get($detail)->assertSee('Belum ada tagihan');
        $this->get($url)->assertSee('Belum tersedia');
    }

    public function test_class_list_query_count_does_not_grow_with_occupancy(): void
    {
        $guru = User::where('role', 'guru')->firstOrFail();
        $room = $guru->homeroomClassrooms()->firstOrFail();
        $this->actingAs($guru);
        $queries = function () {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get('/guru/classes')->assertOk();
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $count;
        };
        $initial = $queries();
        Student::where('classroom_id', '!=', $room->id)->update(['classroom_id' => $room->id]);
        $this->assertSame($initial, $queries());
        $this->get('/guru/classes')->assertViewHas('classrooms', fn ($rooms) => $rooms->first()->students_count === 3);
    }
}
