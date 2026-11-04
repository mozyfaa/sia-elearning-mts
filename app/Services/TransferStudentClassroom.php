<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferStudentClassroom
{
    public function transfer(Student $student, int $originalId, int $destinationId): bool
    {
        return DB::transaction(function () use ($student, $originalId, $destinationId) {
            $anchor = DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->first();
            if (! $anchor) {
                throw ValidationException::withMessages(['classroom_id' => 'Pengunci data akademik tidak tersedia.']);
            }
            $current = Student::whereKey($student->id)->lockForUpdate()->firstOrFail();
            if ($current->classroom_id !== $originalId) {
                throw ValidationException::withMessages(['classroom_id' => 'Kelas asal telah berubah. Periksa kembali penempatan siswa.']);
            }
            if ($originalId === $destinationId) {
                return false;
            }
            $rooms = Classroom::whereKey([$originalId, $destinationId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $rooms->get($destinationId);
            if (! $target || $rooms->get($originalId)->academic_year_id !== $target->academic_year_id) {
                throw ValidationException::withMessages(['classroom_id' => 'Pilih kelas pada tahun ajaran yang sama.']);
            }
            if ($target->students()->lockForUpdate()->get(['id'])->count() >= $target->capacity) {
                throw ValidationException::withMessages(['classroom_id' => 'Kapasitas kelas tujuan sudah penuh.']);
            }
            $current->update(['classroom_id' => $destinationId]);

            return true;
        }, 3);
    }
}
