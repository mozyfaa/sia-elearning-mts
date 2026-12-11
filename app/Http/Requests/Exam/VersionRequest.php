<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

class VersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && ($this->user()->isAdmin() || $this->user()->isSuperAdmin());
    }

    public function rules(): array
    {
        return ['duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'], 'expected_version' => ['required', 'integer', 'min:1']];
    }

    public function messages(): array
    {
        return ['required' => 'Kolom ini wajib diisi.', 'integer' => 'Nilai harus berupa angka bulat.', 'min' => 'Nilai harus lebih dari nol.', 'max' => 'Durasi maksimal 1440 menit.'];
    }
}
