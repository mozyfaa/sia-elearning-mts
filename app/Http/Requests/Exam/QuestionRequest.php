<?php

namespace App\Http\Requests\Exam;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && ($this->user()->isAdmin() || $this->user()->isSuperAdmin());
    }

    public function rules(): array
    {
        return ['question_text' => ['required', 'string', 'max:10000'], 'options' => ['required', 'array'], 'options.A' => ['required', 'string', 'max:5000'], 'options.B' => ['required', 'string', 'max:5000'], 'options.C' => ['required', 'string', 'max:5000'], 'options.D' => ['required', 'string', 'max:5000'], 'correct_option' => ['required', Rule::in(['A', 'B', 'C', 'D'])], 'expected_position' => ['required', 'integer', 'min:1'], 'expected_fingerprint' => [$this->isMethod('put') ? 'required' : 'nullable', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/']];
    }

    public function messages(): array
    {
        return ['required' => 'Kolom ini wajib diisi.', 'string' => 'Kolom ini harus berupa teks.', 'max' => 'Isi kolom terlalu panjang.', 'in' => 'Pilih satu jawaban yang benar.', 'integer' => 'Nomor soal tidak valid.', 'min' => 'Nomor soal tidak valid.', 'size' => 'Identitas versi soal tidak valid.', 'regex' => 'Identitas versi soal tidak valid.'];
    }
}
