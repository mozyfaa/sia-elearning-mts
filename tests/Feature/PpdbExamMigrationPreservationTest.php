<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PpdbExamMigrationPreservationTest extends TestCase
{
    public function test_r1_migration_preserves_existing_final_registrations_without_assignments(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $r1 = database_path('migrations/2026_12_05_000001_create_ppdb_exam_tables.php');
        $migrations = array_filter(glob(database_path('migrations/*.php')), fn ($path) => basename($path) < basename($r1));
        sort($migrations);
        $this->assertFileExists($r1);
        foreach ($migrations as $path) {
            (require $path)->up();
        }
        $year = DB::table('academic_years')->insertGetId(['name' => '2024/2025', 'start_date' => '2024-07-01', 'end_date' => '2025-06-30']);
        $wave = DB::table('ppdb_waves')->insertGetId(['academic_year_id' => $year, 'name' => 'Uji', 'start_date' => '2024-01-01', 'end_date' => '2024-06-30']);
        $track = DB::table('ppdb_tracks')->insertGetId(['name' => 'Reguler', 'code' => 'REG']);
        foreach (['accepted', 'rejected'] as $i => $status) {
            $user = DB::table('users')->insertGetId(['name' => 'Uji', 'email' => "uji{$i}@example.test", 'password' => 'fixture', 'role' => 'siswa']);
            DB::table('ppdb_registrations')->insert([
                'user_id' => $user, 'registration_number' => 'TEST-'.$i, 'academic_year_id' => $year,
                'ppdb_wave_id' => $wave, 'ppdb_track_id' => $track, 'full_name' => 'Uji', 'nisn' => sprintf('%010d', $i),
                'nik' => '1234567890123456', 'family_card_number' => '1234567890123456', 'gender' => 'L',
                'birth_place' => 'Uji', 'birth_date' => '2010-01-01', 'address' => 'Uji', 'phone' => '123',
                'previous_school' => 'Uji', 'graduation_year' => 2024, 'father_name' => 'Uji', 'father_job' => 'Uji',
                'mother_name' => 'Uji', 'mother_job' => 'Uji', 'guardian_phone' => '123', 'status' => $status,
            ]);
        }
        $before = DB::table('ppdb_registrations')->orderBy('id')->get()->toArray();
        (require $r1)->up();
        $this->assertEquals($before, DB::table('ppdb_registrations')->orderBy('id')->get()->toArray());
        $this->assertSame(0, DB::table('ppdb_exam_assignments')->count());
        $this->assertSame(0, DB::table('ppdb_exam_requirements')->count());
        $this->assertTrue(Schema::hasTable('students'));
        $this->assertTrue(Schema::hasTable('spp_bills'));
    }
}
