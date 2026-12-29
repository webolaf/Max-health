<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CategoryRequest extends AdminRequest
{
    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($id)],
            'icon' => ['nullable', 'string', 'max:60', 'regex:/^bi-[a-z0-9\-]+$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
            'image' => $this->imageRule(),
            'remove_image' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['icon.regex' => 'Use a Bootstrap icon class such as bi-capsule.'];
    }
}
