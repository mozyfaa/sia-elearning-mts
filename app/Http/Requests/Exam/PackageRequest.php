<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && ($this->user()->isAdmin() || $this->user()->isSuperAdmin());
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:5000'], 'request_id' => [$this->isMethod('post') ? 'required' : 'nullable', 'uuid'], 'expected_package_fingerprint' => [$this->isMethod('post') ? 'nullable' : 'required', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/']];
    }

    public function messages(): array
    {
        return ['required' => 'Kolom ini wajib diisi.', 'string' => 'Kolom ini harus berupa teks.', 'max' => 'Isi kolom terlalu panjang.', 'uuid' => 'Identitas permintaan tidak valid.', 'expected_package_fingerprint.*' => 'Identitas formulir tidak valid. Muat ulang halaman.'];
    }
}
