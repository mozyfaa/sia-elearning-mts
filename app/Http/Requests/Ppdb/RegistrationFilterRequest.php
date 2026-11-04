<?php

namespace App\Http\Requests\Ppdb;

use App\Enums\PpdbRegistrationStatus;
use Illuminate\Validation\Rule;

class RegistrationFilterRequest extends AdminPpdbRequest
{
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:150'], 'year_id' => ['nullable', 'integer', 'exists:academic_years,id'], 'wave_id' => ['nullable', 'integer', 'exists:ppdb_waves,id'], 'track_id' => ['nullable', 'integer', 'exists:ppdb_tracks,id'], 'status' => ['nullable', Rule::enum(PpdbRegistrationStatus::class)], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
