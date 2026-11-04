<?php

namespace App\Http\Requests\Ppdb;

class PreviewDocumentRequest extends AdminPpdbRequest
{
    public function rules(): array
    {
        return ['download' => ['sometimes', 'boolean'], 'path' => ['prohibited'], 'file_path' => ['prohibited']];
    }
}
