<?php

namespace App\Http\Requests\Admin;

use App\Enums\SppPaymentMethod;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SppOperationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() && in_array($this->user()->role, [UserRole::ADMIN, UserRole::SUPERADMIN], true);
    }

    public function rules(): array
    {
        if ($this->routeIs('admin.spp-payments.store')) {
            return [
                'student_id' => ['required', 'integer', 'exists:students,id'],
                'bill_ids' => ['required', 'array', 'min:1'],
                'bill_ids.*' => ['required', 'integer', 'distinct', 'exists:spp_bills,id'],
                'method' => ['required', Rule::enum(SppPaymentMethod::class)],
                'paid_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
                'note' => ['nullable', 'string', 'max:500'],
                'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:2048', function ($attribute, $file, $fail) {
                    if (! in_array((new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()), ['image/jpeg', 'image/png', 'application/pdf'], true)) {
                        $fail('Isi bukti pembayaran harus JPG, PNG atau PDF.');
                    }
                }],
            ];
        }

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'student_id' => [$this->routeIs('admin.spp-bills.store-manual') ? 'required' : 'nullable', 'integer', 'exists:students,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'month' => [$this->routeIs('admin.spp-bills.store-manual') ? 'required' : 'nullable', 'integer', 'between:1,12'],
            'year' => [$this->routeIs('admin.spp-bills.store-manual') ? 'required' : 'nullable', 'integer', 'between:1000,9999'],
            'amount' => ['nullable', 'integer', 'between:0,4294967295'],
        ];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'integer' => ':attribute harus berupa bilangan bulat.', 'exists' => ':attribute tidak ditemukan.', 'distinct' => 'Tagihan tidak boleh dipilih dua kali.', 'enum' => 'Metode pembayaran tidak valid.', 'date_format' => 'Tanggal pembayaran tidak valid.', 'mimes' => 'Bukti harus JPG, PNG atau PDF.', 'extensions' => 'Ekstensi bukti tidak valid.', 'max' => ':attribute melebihi batas :max.', 'between' => ':attribute di luar rentang yang diizinkan.'];
    }
}
