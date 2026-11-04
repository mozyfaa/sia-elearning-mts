<?php

namespace App\Http\Requests\Ppdb;

use App\Enums\PpdbDocumentType;
use Illuminate\Validation\Rule;

class DocumentRequest extends BiodataRequest
{
    public function rules(): array
    {
        $photo = $this->input('type') === PpdbDocumentType::PHOTO->value;

        return ['type' => ['required', Rule::enum(PpdbDocumentType::class)], 'file' => ['required', $photo ? 'image' : 'file', 'mimes:'.($photo ? 'jpg,jpeg,png' : 'jpg,jpeg,png,pdf'), 'extensions:'.($photo ? 'jpg,jpeg,png' : 'jpg,jpeg,png,pdf'), 'max:2048']];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), ['file.required' => 'Pilih berkas yang akan diunggah.', 'file.max' => 'Ukuran berkas maksimal 2 MB.', 'file.mimes' => 'Dokumen harus JPG, PNG atau PDF. Pasfoto tidak boleh PDF.', 'file.extensions' => 'Ekstensi berkas tidak diperbolehkan.', 'file.image' => 'Pasfoto harus berupa gambar JPG atau PNG.', 'file.uploaded' => 'Berkas gagal diunggah. Maksimal 2 MB.']);
    }
}
