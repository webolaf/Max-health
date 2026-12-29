@extends('layouts.admin')
@section('title', 'Settings')
@section('content')
@php
    $v = $values;
    $tabs = ['company' => ['Company', 'bi-building'], 'license' => ['Drug Licence', 'bi-shield-check'], 'orders' => ['Orders & Numbering', 'bi-receipt'],
        'documents' => ['PDF & Branding', 'bi-file-earmark-pdf'], 'support' => ['Support', 'bi-headset'], 'system' => ['System & Security', 'bi-gear']];
    $months = collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Illuminate\Support\Carbon::create(2000, $m, 1)->format('F')]);
@endphp
<x-page-header title="Application Settings" :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Settings' => null]" />
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" novalidate>
    @csrf @method('PUT')
    <input type="hidden" name="tab" value="{{ $tab }}" id="tabInput">
    <div class="row g-3">
        <div class="col-lg-3">
            <div class="list-group" role="tablist">
                @foreach ($tabs as $key => [$label, $icon])
                    <button type="button" class="list-group-item list-group-item-action {{ $tab === $key ? 'active' : '' }}" data-bs-toggle="list" data-bs-target="#tab-{{ $key }}" role="tab"><i class="bi {{ $icon }} me-2"></i>{{ $label }}</button>
                @endforeach
            </div>
            <button class="btn btn-primary w-100 mt-3"><i class="bi bi-check2 me-1"></i>Save all settings</button>
        </div>
        <div class="col-lg-9">
            <div class="tab-content">
                <div class="tab-pane fade {{ $tab === 'company' ? 'show active' : '' }}" id="tab-company" role="tabpanel">
                    <div class="card"><div class="card-header">Company information</div><div class="card-body row">
                        <div class="col-md-8"><x-input name="company_name" label="Company name" :value="$v['company_name']" required /></div>
                        <div class="col-md-4"><x-input name="company_short_name" label="Short name" :value="$v['company_short_name']" required /></div>
                        <div class="col-12"><x-input name="business_type" label="Business type" :value="$v['business_type']" required /></div>
                        <div class="col-12"><x-input name="company_address" type="textarea" label="Address" :value="$v['company_address']" required rows="2" /></div>
                        <div class="col-md-4"><x-input name="company_mobile_1" label="Mobile number 1" :value="$v['company_mobile_1']" required /></div>
                        <div class="col-md-4"><x-input name="company_mobile_2" label="Mobile number 2" :value="$v['company_mobile_2']" /></div>
                        <div class="col-md-4"><x-input name="company_email" type="email" label="Email" :value="$v['company_email']" required /></div>
                        <div class="col-md-4"><x-input name="company_gstin" label="GSTIN" :value="$v['company_gstin']" required class="text-uppercase" /></div>
                        <div class="col-md-4"><x-input name="company_pan" label="PAN" :value="$v['company_pan']" required class="text-uppercase" /></div>
                        <div class="col-md-4"><x-input name="company_country" label="Country" :value="$v['company_country']" required /></div>
                        <div class="col-md-4"><x-input name="company_state" label="State" :value="$v['company_state']" required /></div>
                        <div class="col-md-4"><x-input name="company_state_code" label="State code" :value="$v['company_state_code']" required maxlength="2" /></div>
                    </div></div>
                </div>
                <div class="tab-pane fade {{ $tab === 'license' ? 'show active' : '' }}" id="tab-license" role="tabpanel">
                    <div class="card"><div class="card-header">Company drug licence</div><div class="card-body row">
                        <div class="col-md-6"><x-input name="drug_license_1" label="Drug licence number 1" :value="$v['drug_license_1']" help="Enter exactly as printed on your licence." /></div>
                        <div class="col-md-6"><x-input name="drug_license_2" label="Drug licence number 2" :value="$v['drug_license_2']" /></div>
                        <div class="col-md-6"><x-input name="drug_license_expiry" type="date" label="Licence expiry date" :value="$v['drug_license_expiry']" required /></div>
                        <div class="col-md-6"><x-input name="license_reminder_days" type="number" label="Reminder (days before expiry)" :value="$v['license_reminder_days']" min="1" max="365" required help="Also used for retailer licence alerts." /></div>
                    </div></div>
                </div>
                <div class="tab-pane fade {{ $tab === 'orders' ? 'show active' : '' }}" id="tab-orders" role="tabpanel">
                    <div class="card"><div class="card-header">Orders &amp; order numbering</div><div class="card-body row">
                        <div class="col-md-4"><x-select name="financial_year_start_month" label="Financial year starts in" :options="$months" :value="$v['financial_year_start_month']" required /></div>
                        <div class="col-md-4"><x-input name="order_prefix" label="Retailer order prefix" :value="$v['order_prefix']" required help="e.g. MHC/ORD → MHC/ORD/{{ financial_year() }}/000001" /></div>
                        <div class="col-12 mt-2"><x-switch name="show_prices" label="Show product prices to retailers" :checked="$settings->bool('show_prices')"
                            help="When on, retailers see wholesale rates and informational totals. No payment is ever requested." /></div>
                    </div></div>
                </div>
                <div class="tab-pane fade {{ $tab === 'documents' ? 'show active' : '' }}" id="tab-documents" role="tabpanel">
                    <div class="card"><div class="card-header">PDF &amp; branding</div><div class="card-body row g-3">
                        <div class="col-12"><x-input name="pdf_footer" label="PDF footer text" :value="$v['pdf_footer']" help="Shown at the end of order PDFs, e.g. Thank you for your business." /></div>
                        <div class="col-12"><x-input name="order_terms" type="textarea" rows="6" label="Order PDF terms &amp; conditions" :value="$v['order_terms']" maxlength="2000" help="One term per line. They are numbered on the PDF. Leave empty to leave the section out." /></div>
                        @foreach (['company_logo' => ['Company logo', $settings->logoUrl()], 'company_favicon' => ['Favicon', $settings->faviconUrl()],
                                   'authorised_signature' => ['Authorised signature', $v['authorised_signature'] ? route('admin.settings.image', 'authorised_signature') : null],
                                   'company_stamp' => ['Company stamp', $v['company_stamp'] ? route('admin.settings.image', 'company_stamp') : null]] as $key => [$label, $url])
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="fw-semibold small mb-2">{{ $label }}</div>
                                    <img id="prev_{{ $key }}" src="{{ $url }}" alt="{{ $label }}" class="mb-2 bg-white border rounded p-1 {{ $url ? '' : 'd-none' }}" style="max-height:70px;max-width:100%">
                                    <input type="file" name="{{ $key }}" class="form-control form-control-sm @error($key) is-invalid @enderror" accept="image/png,image/jpeg" data-preview="prev_{{ $key }}" aria-label="{{ $label }}">
                                    @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    @if ($v[$key])<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_{{ $key }}" value="1" id="rm_{{ $key }}"><label class="form-check-label small" for="rm_{{ $key }}">Remove</label></div>@endif
                                    @if (in_array($key, ['authorised_signature', 'company_stamp']))<div class="form-text">Stored privately. Printed on order PDFs.</div>@endif
                                </div>
                            </div>
                        @endforeach
                    </div></div>
                </div>
                <div class="tab-pane fade {{ $tab === 'support' ? 'show active' : '' }}" id="tab-support" role="tabpanel">
                    <div class="card"><div class="card-header">Retailer support contact</div><div class="card-body row">
                        <div class="col-md-4"><x-input name="support_phone" label="Support phone" :value="$v['support_phone']" /></div>
                        <div class="col-md-4"><x-input name="support_whatsapp" label="WhatsApp number" :value="$v['support_whatsapp']" /></div>
                        <div class="col-md-4"><x-input name="support_email" type="email" label="Support email" :value="$v['support_email']" /></div>
                        <div class="col-12"><x-input name="support_hours" label="Support hours" :value="$v['support_hours']" /></div>
                    </div></div>
                </div>
                <div class="tab-pane fade {{ $tab === 'system' ? 'show active' : '' }}" id="tab-system" role="tabpanel">
                    <div class="card mb-3"><div class="card-header">Maintenance</div><div class="card-body">
                        <x-switch name="maintenance_mode" label="Retailer portal maintenance mode" :checked="$settings->bool('maintenance_mode')" help="Retailers see the message below. The admin panel keeps working." />
                        <x-input name="maintenance_message" type="textarea" label="Maintenance message" :value="$v['maintenance_message']" rows="2" />
                    </div></div>
                    <div class="card mb-3"><div class="card-header">Security</div><div class="card-body">
                        <x-switch name="require_admin_2fa" label="Require two-factor authentication for Super Admin accounts" :checked="$settings->bool('require_admin_2fa')" help="Strongly recommended." />
                    </div></div>
                    <div class="card"><div class="card-header">Notifications</div><div class="card-body">
                        <p class="small text-muted">In-app notifications are always on. E-mail copies are optional and need working mail settings in <code>.env</code>.</p>
                        <x-switch name="email_notifications" label="Also send notifications by e-mail" :checked="$settings->bool('email_notifications')" />
                        <x-input name="admin_notification_email" type="email" label="Admin notification e-mail" :value="$v['admin_notification_email']" />
                    </div></div>
                </div>
            </div>
        </div>
    </div>
</form>
@push('scripts')
<script src="{{ asset('js/settings.js') }}"></script>
@endpush
@endsection
