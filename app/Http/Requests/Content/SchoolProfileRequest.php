<?php

namespace App\Http\Requests\Content;

class SchoolProfileRequest extends ContentRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'], 'official_name' => ['required', 'string', 'max:200'],
            'npsn' => ['required', 'string', 'max:20'], 'school_status' => ['required', 'string', 'max:50'],
            'founded_date' => ['nullable', 'date', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'], 'address' => $this->textRules(),
            'email' => ['required', 'email', 'max:150'], 'phone' => ['required', 'string', 'max:30'],
            'service_hours' => ['required', 'string', 'max:150'],
            'social_links' => ['nullable', 'array:facebook,instagram,youtube'], 'social_links.*' => ['nullable', 'url:http,https', 'max:2048'],
            'welcome_message' => $this->textRules(), 'headmaster_name' => ['required', 'string', 'max:150'],
            'history' => $this->textRules(), 'vision' => $this->textRules(), 'mission' => $this->textRules(),
            'accreditation' => ['required', 'string', 'max:10'], 'accreditation_sk' => ['nullable', 'string', 'max:100'],
            'treasurer_name' => ['required', 'string', 'max:150'], 'ppdb_requirements' => $this->textRules(), 'ppdb_flow' => $this->textRules(),
            'logo' => $this->imageRules(), 'headmaster_photo' => $this->imageRules(), 'org_structure_image' => $this->imageRules(),
        ];
    }
}
