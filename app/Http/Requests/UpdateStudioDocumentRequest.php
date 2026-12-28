<?php

namespace App\Http\Requests;

use App\Models\StudioDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudioDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxItems = StudioDocument::MAX_ITEMS[$this->route('format')] ?? 0;

        return [
            'headline' => ['sometimes', 'nullable', 'string', 'max:70'],
            'story' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'theme' => ['sometimes', 'string', Rule::in(StudioDocument::THEMES)],
            'items' => ['sometimes', 'array', "max:{$maxItems}"],
            'items.*.id' => ['nullable', 'string', 'max:40'],
            'items.*.title' => ['nullable', 'string', 'max:80'],
            'items.*.context' => ['nullable', 'string', 'max:200'],
            'items.*.result' => ['nullable', 'string', 'max:20'],
            'items.*.resultLabel' => ['nullable', 'string', 'max:40'],
        ];
    }
}
