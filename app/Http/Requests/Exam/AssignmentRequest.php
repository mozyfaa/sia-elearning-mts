<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;

class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && ($this->user()->isAdmin() || $this->user()->isSuperAdmin());
    }

    public function rules(): array
    {
        return ['exam_version_id' => ['required', 'integer', 'exists:ppdb_exam_versions,id']];
    }

    public function messages(): array
    {
        return ['exam_version_id.required' => 'Pilih versi tes.', 'exam_version_id.exists' => 'Versi tes tidak ditemukan.', 'exam_version_id.integer' => 'Versi tes tidak valid.'];
    }
}
