<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RetailerRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            'gst_number' => $this->input('gst_number') ? strtoupper(trim($this->input('gst_number'))) : null,
        ]);
    }

    public function rules(): array
    {
        $retailer = $this->route('retailer');
        $userId = $retailer?->user_id;

        return [
            'store_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'alternate_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'gst_number' => ['nullable', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/'],
            'drug_license_1' => ['nullable', 'string', 'max:60'],
            'drug_license_2' => ['nullable', 'string', 'max:60'],
            'drug_license_expiry' => ['nullable', 'date', 'required_with:drug_license_1'],
            'drug_license_document' => $this->documentRule(),
            'gst_certificate' => $this->documentRule(),
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'digits:6'],
            'username' => ['required', 'string', 'min:4', 'max:60', 'regex:/^[a-z0-9._\-]+$/', Rule::unique('users', 'username')->ignore($userId)],
            'temporary_password' => [$retailer ? 'nullable' : 'required', 'string', Password::defaults()],
            'is_active' => ['boolean'],
            'admin_remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'alternate_mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'gst_number.regex' => 'Enter a valid 15-character GSTIN.',
            'username.regex' => 'Username may contain only lowercase letters, numbers, dots, dashes and underscores.',
        ];
    }
}
