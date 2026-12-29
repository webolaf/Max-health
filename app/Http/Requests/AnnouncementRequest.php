<?php

namespace App\Http\Requests;

use App\Models\Announcement;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends AdminRequest
{
    public function rules(): array
    {
        $linkTable = ['company' => 'companies', 'product' => 'products', 'category' => 'categories'][$this->input('link')] ?? null;

        return [
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
            'icon' => ['required', Rule::in(array_keys(Announcement::ICONS))],
            'link' => ['required', Rule::in(array_keys(Announcement::LINKS))],
            'link_id' => $linkTable ? ['required', 'integer', Rule::exists($linkTable, 'id')] : ['nullable'],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
            'cities' => ['required_if:audience,city', 'array'],
            'cities.*' => ['string', 'max:100'],
            'retailer_ids' => ['required_if:audience,selected', 'array'],
            'retailer_ids.*' => ['integer', Rule::exists('retailers', 'id')->whereNull('deleted_at')],
            'send_mode' => ['required', Rule::in(['now', 'later'])],
            'scheduled_for' => ['exclude_unless:send_mode,later', 'required', 'date', 'after:now',
                'before_or_equal:'.now()->addDays(Announcement::MAX_SCHEDULE_DAYS)->toDateTimeString()],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('send_mode')) {
            $this->merge(['send_mode' => 'now']);
        }
    }

    public function messages(): array
    {
        return [
            'link_id.required' => 'Choose the page this announcement should open.',
            'cities.required_if' => 'Choose at least one town.',
            'retailer_ids.required_if' => 'Choose at least one retailer.',
            'scheduled_for.required' => 'Choose the date and time to send it.',
            'scheduled_for.after' => 'Choose a time in the future.',
            'scheduled_for.before_or_equal' => 'Announcements can be scheduled up to '.Announcement::MAX_SCHEDULE_DAYS.' days ahead.',
        ];
    }
}
