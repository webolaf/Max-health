<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CompanyRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
    }

    public function rules(): array
    {
        $id = $this->route('company')?->id;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($id)],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-]+$/', Rule::unique('companies', 'code')->ignore($id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
            'logo' => $this->imageRule(),
            'remove_logo' => ['boolean'],
        ];
    }
}
