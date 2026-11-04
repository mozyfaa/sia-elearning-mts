<?php

namespace App\Http\Requests\Ppdb;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class AdminPpdbRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPERADMIN], true);
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.', 'max' => ':attribute maksimal :max karakter.', 'size' => ':attribute tidak valid.', 'min' => ':attribute minimal :min.', 'integer' => ':attribute tidak valid.', 'exists' => ':attribute tidak ditemukan.', 'enum' => ':attribute tidak valid.', 'boolean' => ':attribute tidak valid.', 'prohibited' => 'Parameter path tidak diperbolehkan.'];
    }

    public function attributes(): array
    {
        return ['page' => 'halaman', 'download' => 'mode unduh', 'search' => 'pencarian', 'year_id' => 'tahun ajaran', 'wave_id' => 'gelombang', 'track_id' => 'jalur', 'status' => 'status', 'note' => 'catatan penolakan', 'admin_note' => 'instruksi perbaikan', 'version' => 'versi dokumen'];
    }

    protected function getRedirectUrl()
    {
        return $this->isMethod('GET') ? route('admin.ppdb.index') : parent::getRedirectUrl();
    }
}
