<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class TransferStudentClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPERADMIN], true);
    }

    public function rules(): array
    {
        return [
            'classroom_id' => ['bail', 'required', 'integer', 'exists:classrooms,id'],
            'original_classroom_id' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Lengkapi pilihan atau muat ulang formulir.', 'integer' => 'Pilihan kelas tidak valid.', 'exists' => 'Kelas tujuan tidak ditemukan.', 'enum' => 'Status siswa tidak valid.'];
    }
}
