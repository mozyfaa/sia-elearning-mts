<?php

namespace App\Http\Requests\Admin;

use App\Enums\PpdbRegistrationStatus;
use App\Enums\SppPaymentMethod;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPERADMIN], true);
    }

    public function rules(): array
    {
        $ppdb = $this->routeIs('admin.reports.ppdb*');

        return [
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => array_filter(['nullable', 'date_format:Y-m-d', $this->filled('start_date') ? 'after_or_equal:start_date' : null]),
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'method' => ['nullable', Rule::enum(SppPaymentMethod::class)],
            'status' => ['nullable', $ppdb ? Rule::enum(PpdbRegistrationStatus::class) : Rule::in(['valid', 'void', 'all'])],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:1000,9999'],
            'as_of' => ['nullable', 'date_format:Y-m-d'],
            'wave_id' => ['nullable', 'integer', 'exists:ppdb_waves,id'],
            'track_id' => ['nullable', 'integer', 'exists:ppdb_tracks,id'],
            'export' => ['nullable', Rule::in(['excel'])],
            'search' => ['nullable', 'string', 'max:150'],
            'path' => ['prohibited'], 'filename' => ['prohibited'], 'disk' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['date_format' => ':attribute harus berupa tanggal YYYY-MM-DD.', 'after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.', 'integer' => ':attribute harus berupa bilangan bulat.', 'exists' => ':attribute tidak ditemukan.', 'enum' => ':attribute tidak valid.', 'in' => ':attribute tidak valid.', 'between' => ':attribute di luar rentang yang diizinkan.', 'prohibited' => 'Parameter lokasi file tidak diperbolehkan.', 'string' => ':attribute harus berupa teks.', 'max' => ':attribute terlalu panjang.'];
    }

    public function attributes(): array
    {
        return [
            'start_date' => 'tanggal awal', 'end_date' => 'tanggal akhir',
            'academic_year_id' => 'tahun ajaran', 'classroom_id' => 'kelas',
            'student_id' => 'siswa', 'method' => 'metode pembayaran', 'status' => 'status',
            'month' => 'bulan', 'year' => 'tahun', 'as_of' => 'tanggal acuan',
            'wave_id' => 'gelombang', 'track_id' => 'jalur', 'search' => 'pencarian',
        ];
    }

    protected function getRedirectUrl()
    {
        return preg_replace('~/export$~', '', $this->url());
    }
}
