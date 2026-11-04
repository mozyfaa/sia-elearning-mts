<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class VoidSppPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && $this->user()->role === UserRole::SUPERADMIN;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('void_reason'))) {
            $this->merge(['void_reason' => preg_replace('/^\s+|\s+$/u', '', $this->input('void_reason'))]);
        }
    }

    public function rules(): array
    {
        return ['void_reason' => ['required', 'string', 'max:500']];
    }

    public function messages(): array
    {
        return ['void_reason.required' => 'Alasan pembatalan wajib diisi.', 'void_reason.string' => 'Alasan pembatalan harus berupa teks.', 'void_reason.max' => 'Alasan pembatalan maksimal 500 karakter.'];
    }
}
