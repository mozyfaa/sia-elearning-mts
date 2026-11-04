<?php

namespace App\Http\Requests\Ppdb;

class RegistrationRequest extends BiodataRequest
{
    public function authorize(): bool
    {
        return ! $this->user();
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), ['ppdb_track_id' => ['required', 'integer', 'exists:ppdb_tracks,id'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => ['required', 'string', 'min:8', 'confirmed']]);
    }
}
