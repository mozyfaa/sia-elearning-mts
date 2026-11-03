<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbQuota;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppTariff;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicDataSeeder extends Seeder
{
    public function run(): void
    {
        $year = AcademicYear::updateOrCreate(['name' => '2026/2027'], [
            'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true,
        ]);
        $teacher = User::where('email', 'guru@mts.com')->firstOrFail();
        foreach ([7 => 'VII A', 8 => 'VIII A', 9 => 'IX A'] as $grade => $name) {
            Classroom::firstOrCreate(['academic_year_id' => $year->id, 'name' => $name], [
                'grade_level' => $grade, 'capacity' => 32,
                'homeroom_teacher_id' => $grade === 7 ? $teacher->id : null,
            ]);
        }

        $waves = [];
        foreach ([1 => ['2026-01-01', '2026-03-31'], 2 => ['2026-04-01', '2026-06-30'], 3 => ['2026-07-01', '2026-12-31']] as $number => [$start, $end]) {
            // The DDL has no unique constraint for a wave name within a year.
            $waves[] = PpdbWave::firstOrCreate(['academic_year_id' => $year->id, 'name' => "Gelombang $number"], [
                'start_date' => $start, 'end_date' => $end, 'is_active' => $number === 3,
            ]);
        }
        $tracks = [];
        foreach ([['REG', 'Reguler', false, 60], ['PRS', 'Prestasi', false, 25], ['AFR', 'Afirmasi', true, 20]] as [$code, $name, $kip, $quota]) {
            $tracks[] = [PpdbTrack::firstOrCreate(['code' => $code], ['name' => $name, 'requires_kip' => $kip]), $quota];
        }
        $amounts = [[150000, 120000, 75000], [160000, 130000, 80000], [175000, 140000, 90000]];
        foreach ($waves as $i => $wave) {
            foreach ($tracks as $j => [$track, $quota]) {
                PpdbQuota::firstOrCreate(['ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id], ['quota' => $quota]);
                SppTariff::firstOrCreate(['academic_year_id' => $year->id, 'ppdb_wave_id' => $wave->id, 'ppdb_track_id' => $track->id], ['amount_per_month' => $amounts[$i][$j]]);
            }
        }
    }
}
