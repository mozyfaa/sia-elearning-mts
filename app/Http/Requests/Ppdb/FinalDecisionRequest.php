<?php

namespace App\Http\Requests\Ppdb;

class FinalDecisionRequest extends AdminPpdbRequest
{
    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'size:64'],
            'classroom_id' => [$this->routeIs('admin.ppdb.accept') ? 'required' : 'prohibited', 'integer', 'exists:classrooms,id'],
            'admin_note' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), ['version' => 'versi pendaftaran', 'classroom_id' => 'kelas tujuan', 'admin_note' => 'catatan keputusan']);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), ['classroom_id.prohibited' => 'Kelas tujuan tidak dapat diisi saat menolak pendaftar.']);
    }
}
