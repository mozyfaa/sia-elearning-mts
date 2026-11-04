<?php

namespace App\Http\Requests\Admin;

use App\Enums\StudentStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPERADMIN], true);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StudentStatus::class)],
            'original_status' => ['required', Rule::enum(StudentStatus::class)],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Lengkapi pilihan atau muat ulang formulir.', 'integer' => 'Pilihan kelas tidak valid.', 'exists' => 'Kelas tujuan tidak ditemukan.', 'enum' => 'Status siswa tidak valid.'];
    }
}
