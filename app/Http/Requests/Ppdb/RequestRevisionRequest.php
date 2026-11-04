<?php

namespace App\Http\Requests\Ppdb;

class RequestRevisionRequest extends AdminPpdbRequest
{
    public function rules(): array
    {
        return ['admin_note' => ['nullable', 'string', 'max:4000']];
    }
}
