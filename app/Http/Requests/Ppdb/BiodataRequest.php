<?php

namespace App\Http\Requests\Ppdb;

use App\Enums\Gender;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BiodataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SISWA && $this->user()->isActive();
    }

    public function rules(): array
    {
        $id = $this->user()?->ppdbRegistration?->id;
        $rules = ['full_name' => ['required', 'string', 'max:150'], 'nisn' => ['required', 'string', 'regex:/^[0-9]{10}$/', Rule::unique('ppdb_registrations')->ignore($id)], 'nik' => ['required', 'string', 'regex:/^[0-9]{16}$/'], 'family_card_number' => ['required', 'string', 'regex:/^[0-9]{16}$/'], 'gender' => ['required', Rule::enum(Gender::class)], 'birth_place' => ['required', 'string', 'max:100'], 'birth_date' => ['required', 'date', 'before:today'], 'address' => ['required', 'string', function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 65535) {
                $fail('Alamat terlalu panjang.');
            }
        }], 'phone' => ['required', 'string', 'max:25', 'regex:/^(08|\+62)[0-9]{7,13}$/'], 'previous_school' => ['required', 'string', 'max:150'], 'graduation_year' => ['required', 'integer', 'between:1901,2155'], 'report_average' => ['nullable', 'numeric', 'between:0,100', 'decimal:0,2'], 'father_name' => ['required', 'string', 'max:150'], 'father_job' => ['required', 'string', 'max:100'], 'mother_name' => ['required', 'string', 'max:150'], 'mother_job' => ['required', 'string', 'max:100'], 'guardian_name' => ['nullable', 'string', 'max:150'], 'guardian_phone' => ['required', 'string', 'max:25', 'regex:/^(08|\+62)[0-9]{7,13}$/']];

        return $rules;
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.', 'max' => ':attribute maksimal :max karakter.', 'regex' => ':attribute tidak sesuai format yang diminta.', 'unique' => ':attribute sudah terdaftar.', 'enum' => ':attribute tidak valid.', 'date' => ':attribute tidak valid.', 'before' => 'Tanggal lahir harus sebelum hari ini.', 'integer' => ':attribute harus bilangan bulat.', 'between' => ':attribute harus antara :min dan :max.', 'numeric' => ':attribute harus berupa angka.', 'decimal' => 'Nilai rapor maksimal dua angka desimal.', 'exists' => 'Jalur tidak tersedia.', 'confirmed' => 'Konfirmasi kata sandi tidak cocok.', 'min' => 'Kata sandi minimal :min karakter.', 'email' => 'Email tidak valid.'];
    }

    public function attributes(): array
    {
        return ['full_name' => 'nama lengkap', 'nisn' => 'NISN (10 digit)', 'nik' => 'NIK (16 digit)', 'family_card_number' => 'nomor KK (16 digit)', 'gender' => 'jenis kelamin', 'birth_place' => 'tempat lahir', 'birth_date' => 'tanggal lahir', 'address' => 'alamat', 'phone' => 'telepon (08 atau +62)', 'previous_school' => 'sekolah asal', 'graduation_year' => 'tahun lulus', 'report_average' => 'nilai rapor', 'father_name' => 'nama ayah', 'father_job' => 'pekerjaan ayah', 'mother_name' => 'nama ibu', 'mother_job' => 'pekerjaan ibu', 'guardian_name' => 'nama wali', 'guardian_phone' => 'telepon wali (08 atau +62)', 'ppdb_track_id' => 'jalur', 'password' => 'kata sandi', 'email' => 'email'];
    }
}
