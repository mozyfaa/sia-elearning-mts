<?php

namespace App\Http\Requests\Content;

class GalleryRequest extends ContentRequest
{
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:150'], 'sort_order' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'image' => $this->imageRules(! $this->route('gallery'))];
    }
}
