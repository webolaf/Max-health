<?php

namespace App\Http\Requests;

use App\Models\Banner;
use Illuminate\Validation\Rule;

class BannerRequest extends AdminRequest
{
    public function rules(): array
    {
        $creating = $this->route('banner') === null;
        $linkTable = ['company' => 'companies', 'product' => 'products', 'category' => 'categories'][$this->input('link_type')] ?? null;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'desktop_image' => array_merge($creating ? ['required'] : [], array_slice($this->imageRule(config('mhc.uploads.banner_max_kb')), $creating ? 1 : 0)),
            'mobile_image' => $this->imageRule(config('mhc.uploads.banner_max_kb')),
            'link_type' => ['required', Rule::in(array_keys(Banner::LINK_TYPES))],
            'link_id' => $linkTable ? ['required', 'integer', Rule::exists($linkTable, 'id')] : ['nullable'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['link_id.required' => 'Choose the page this banner should open.'];
    }
}
