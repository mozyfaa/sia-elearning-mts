<?php

namespace App\Http\Requests\Content;

use App\Enums\AnnouncementCategory;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends ContentRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', Rule::unique('announcements', 'slug')->ignore($this->route('announcement'))],
            'excerpt' => ['required', 'string', 'max:500'], 'content' => ['required', 'string'],
            'category' => ['required', Rule::enum(AnnouncementCategory::class)],
            'is_important' => ['sometimes', 'boolean'], 'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date', 'after:1970-01-01', 'before:2038-01-19 03:14:07'], 'image' => $this->imageRules(),
        ];
    }
}
