<?php

namespace App\Http\Requests\MasterData;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SUPERADMIN && $this->user()->isActive();
    }

    public function messages(): array
    {
        return array_merge(['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.', 'unique' => ':attribute sudah digunakan.', 'exists' => ':attribute tidak valid.', 'integer' => ':attribute harus bilangan bulat.', 'min' => ':attribute minimal :min.', 'max.string' => ':attribute maksimal :max karakter.', 'max.numeric' => ':attribute maksimal :max.', 'max.file' => 'Gambar maksimal 2 MB.', 'date' => ':attribute tidak valid.', 'after' => 'Tanggal akhir harus setelah tanggal mulai.', 'after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.', 'email' => 'Email tidak valid.', 'confirmed' => 'Konfirmasi kata sandi tidak cocok.', 'enum' => 'Peran tidak valid.', 'regex' => ':attribute tidak valid.', 'image' => 'Berkas harus gambar.', 'mimes' => 'Format gambar harus JPG, PNG atau WebP.', 'boolean' => ':attribute tidak valid.', 'array' => ':attribute tidak valid.'], []);
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'email' => 'email', 'password' => 'kata sandi', 'role' => 'peran', 'academic_year_id' => 'tahun ajaran', 'ppdb_wave_id' => 'gelombang', 'ppdb_track_id' => 'jalur', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal akhir', 'capacity' => 'kapasitas', 'grade_level' => 'tingkat kelas', 'homeroom_teacher_id' => 'wali kelas', 'code' => 'kode jalur', 'quotas.*' => 'kuota', 'amount_per_month' => 'tarif', 'user_id' => 'akun guru', 'nip' => 'NIP', 'photo' => 'foto'];
    }

    protected function prepareForValidation(): void
    {
        if ($this instanceof PpdbTrackRequest && is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper((string) $this->input('code'))]);
        } if ($this instanceof ClassroomRequest && ! $this->has('capacity')) {
            $this->merge(['capacity' => 32]);
        }
    }

    public function rules(): array
    {
        $id = collect($this->route()->parameters())->first(fn ($v) => $v instanceof Model)?->getKey();
        $year = ['required', 'integer', 'exists:academic_years,id'];
        $wave = ['required', 'integer', Rule::exists('ppdb_waves', 'id')];
        $track = ['required', 'integer', 'exists:ppdb_tracks,id'];

        return match (static::class) {
            AcademicYearRequest::class => ['name' => ['required', 'string', 'max:20', Rule::unique('academic_years')->ignore($id)], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after:start_date'], 'is_active' => ['sometimes', 'boolean']],
            ClassroomRequest::class => ['academic_year_id' => $year, 'name' => ['required', 'string', 'max:50', Rule::unique('classrooms')->where('academic_year_id', $this->input('academic_year_id'))->ignore($id)], 'grade_level' => ['required', 'integer', Rule::in([7, 8, 9])], 'capacity' => ['required', 'integer', 'min:1', 'max:65535'], 'homeroom_teacher_id' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::GURU->value)]],
            PpdbWaveRequest::class => ['academic_year_id' => $year, 'name' => ['required', 'string', 'max:100', Rule::unique('ppdb_waves')->where('academic_year_id', $this->input('academic_year_id'))->ignore($id)], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'is_active' => ['sometimes', 'boolean']],
            PpdbTrackRequest::class => ['name' => ['required', 'string', 'max:100'], 'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('ppdb_tracks')->ignore($id)], 'requires_kip' => ['sometimes', 'boolean']],
            PpdbQuotaRequest::class => ['ppdb_wave_id' => $wave, 'quotas' => ['required', 'array'], 'quotas.*' => ['required', 'integer', 'min:0', 'max:65535']],
            SppTariffRequest::class => $this->isMethod('POST') ? ['academic_year_id' => $year, 'ppdb_wave_id' => ['required', Rule::exists('ppdb_waves', 'id')->where('academic_year_id', $this->input('academic_year_id'))], 'ppdb_track_id' => ['required', 'exists:ppdb_tracks,id', Rule::unique('spp_tariffs')->where('academic_year_id', $this->input('academic_year_id'))->where('ppdb_wave_id', $this->input('ppdb_wave_id'))->ignore($id)], 'amount_per_month' => ['required', 'integer', 'min:0', 'max:4294967295']] : ['amount_per_month' => ['required', 'integer', 'min:0', 'max:4294967295']],
            UserRequest::class => ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)], 'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'], 'role' => ['required', Rule::enum(UserRole::class)], 'is_active' => ['sometimes', 'boolean']],
            TeacherRequest::class => ['user_id' => ['required', Rule::exists('users', 'id')->where('role', UserRole::GURU->value), Rule::unique('teachers')->ignore($id)], 'nip' => ['nullable', 'string', 'max:30', Rule::unique('teachers')->ignore($id)], 'subject' => ['nullable', 'string', 'max:100'], 'phone' => ['nullable', 'string', 'max:25', 'regex:/^(08|\+62)[0-9]{7,13}$/'], 'position' => ['nullable', 'string', 'max:100'], 'show_on_profile' => ['sometimes', 'boolean'], 'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            default => []
        };
    }
}
