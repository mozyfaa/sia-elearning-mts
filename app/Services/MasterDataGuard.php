<?php

namespace App\Services;

use App\Enums\PpdbRegistrationStatus;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppTariff;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MasterDataGuard
{
    public static function run(callable $action, ?Model $target = null, ?Request $input = null, ?string $operation = null)
    {
        try {
            return DB::transaction(function () use ($action, $target, $input, $operation) {
                DB::table('migrations')->orderBy('id')->lockForUpdate()->first();
                $r = $input ?? request();
                $model = $target ?? collect($r->route()->parameters())->first(fn ($v) => $v instanceof Model);
                if ($r instanceof FormRequest) {
                    Validator::make($r->all(), $r->rules(), $r->messages(), $r->attributes())->validate();
                }
                $method = $operation ?? $r->route()->getActionMethod();
                if (in_array($method, ['store', 'update']) && $r->routeIs('admin.ppdb-waves.*')) {
                    $q = PpdbWave::where('academic_year_id', $r->input('academic_year_id'))->where('name', $r->input('name'));
                    if ($model) {
                        $q->whereKeyNot($model->id);
                    }if ($q->exists()) {
                        self::fail('Nama gelombang sudah digunakan pada tahun ajaran ini.');
                    }
                }
                if ($model instanceof Teacher && $method === 'update' && $r->input('user_id') != $model->user_id && Classroom::where('homeroom_teacher_id', $model->user_id)->exists()) {
                    self::fail('Akun guru yang masih menjadi wali kelas tidak dapat diganti.');
                }
                if ($model instanceof User && in_array($method, ['update', 'destroy'])) {
                    $role = $r->input('role', $model->role->value);
                    $active = $r->boolean('is_active');
                    if ($model->id === auth()->id() && ($method === 'destroy' || ! $active || $role !== UserRole::SUPERADMIN->value)) {
                        self::fail('Akun sendiri tidak boleh dihapus, dinonaktifkan, atau diturunkan perannya.');
                    }
                    if ($model->role === UserRole::SUPERADMIN && $model->is_active && ($method === 'destroy' || ! $active || $role !== UserRole::SUPERADMIN->value) && User::where('role', UserRole::SUPERADMIN)->where('is_active', true)->count() <= 1) {
                        self::fail('Minimal satu Superadmin aktif harus dipertahankan.');
                    }
                    if ($method === 'update' && $role !== $model->role->value && self::referenced($model)) {
                        self::fail('Peran akun dengan data terkait tidak dapat diubah.');
                    }
                }
                if ($model && $method === 'destroy') {
                    if (self::referenced($model)) {
                        self::fail('Data masih digunakan dan tidak dapat dihapus. Nonaktifkan akun bila diperlukan.');
                    }
                    if ($model instanceof Teacher && Classroom::where('homeroom_teacher_id', $model->user_id)->exists()) {
                        self::fail('Guru masih menjadi wali kelas.');
                    }
                    if ($model instanceof SppTariff && Student::where('entry_academic_year_id', $model->academic_year_id)->where('ppdb_wave_id', $model->ppdb_wave_id)->where('ppdb_track_id', $model->ppdb_track_id)->exists()) {
                        self::fail('Tarif masih menjadi acuan siswa.');
                    }
                }
                if ($model && $method === 'update' && $model instanceof Classroom && $r->input('academic_year_id') != $model->academic_year_id && self::referenced($model)) {
                    self::fail('Tahun ajaran kelas dengan data terkait tidak dapat diubah.');
                }
                if ($model instanceof Classroom && $method === 'update' && (int) $r->input('capacity') < $model->students()->lockForUpdate()->get(['id'])->count()) {
                    self::fail('Kapasitas kelas tidak boleh kurang dari jumlah siswa yang menempati kelas.');
                }
                if ($model && $method === 'update' && $model instanceof PpdbWave && $r->input('academic_year_id') != $model->academic_year_id && self::referenced($model)) {
                    self::fail('Tahun ajaran gelombang dengan data terkait tidak dapat diubah.');
                }
                if ($r->routeIs('admin.ppdb-quotas.update')) {
                    foreach ($r->input('quotas', []) as $track => $quota) {
                        if (! ctype_digit((string) $track) || ! PpdbTrack::whereKey($track)->exists()) {
                            self::fail('Jalur kuota tidak valid.');
                        }
                        $accepted = PpdbRegistration::where('ppdb_wave_id', $r->input('ppdb_wave_id'))->where('ppdb_track_id', $track)->where('status', PpdbRegistrationStatus::ACCEPTED)->lockForUpdate()->get()->count();
                        if ($quota < $accepted) {
                            self::fail('Kuota tidak boleh kurang dari jumlah pendaftar diterima.');
                        }
                    }
                }

                return $action();
            }, 3);
        } catch (QueryException $e) {
            self::fail('Data berbenturan dengan data terkait atau sudah digunakan. Periksa kembali masukan Anda.');
        }
    }

    private static function referenced($model): bool
    {
        $schema = DB::connection()->getDriverName() === 'sqlite' ? 'main' : DB::connection()->getDatabaseName();
        foreach (Schema::getTables($schema) as $table) {
            foreach (Schema::getForeignKeys($table['name']) as $fk) {
                if ($fk['foreign_table'] === $model->getTable()) {
                    foreach ($fk['columns'] as $i => $column) {
                        if (DB::table($table['name'])->where($column, $model->getAttribute($fk['foreign_columns'][$i]))->exists()) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['data' => $message]);
    }
}
