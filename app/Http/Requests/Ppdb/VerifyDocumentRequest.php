<?php

namespace App\Http\Requests\Ppdb;

class VerifyDocumentRequest extends AdminPpdbRequest
{
    public function rules(): array
    {
        return ['version' => ['required', 'string', 'size:64'], 'note' => [$this->routeIs('admin.ppdb.reject-document') ? 'required' : 'nullable', 'string', 'max:500']];
    }
}
