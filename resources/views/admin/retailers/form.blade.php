@extends('layouts.admin')
@php $editing = $retailer->exists; @endphp
@section('title', $editing ? 'Edit Retailer' : 'Create Retailer')
@section('content')
<x-page-header :title="$editing ? 'Edit '.$retailer->store_name : 'Create Retailer Account'"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Retailers' => route('admin.retailers.index'), ($editing ? 'Edit' : 'Create') => null]" />

<form method="POST" action="{{ $editing ? route('admin.retailers.update', $retailer) : route('admin.retailers.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-header">Medical store details</div>
                <div class="card-body row">
                    <div class="col-md-8"><x-input name="store_name" label="Medical store name" :value="$retailer->store_name" required maxlength="255" /></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Retailer ID</label><input class="form-control" value="{{ $nextCode }}" disabled><div class="form-text">{{ $editing ? 'Cannot be changed.' : 'Generated automatically on save.' }}</div></div>
                    <div class="col-md-6"><x-input name="owner_name" label="Owner name" :value="$retailer->owner_name" required /></div>
                    <div class="col-md-6"><x-input name="contact_person" label="Contact person" :value="$retailer->contact_person" /></div>
                    <div class="col-md-4"><x-input name="mobile" label="Mobile number" :value="$retailer->mobile" required inputmode="numeric" maxlength="10" /></div>
                    <div class="col-md-4"><x-input name="alternate_mobile" label="Alternate mobile" :value="$retailer->alternate_mobile" inputmode="numeric" maxlength="10" /></div>
                    <div class="col-md-4"><x-input name="email" type="email" label="Email address" :value="$retailer->email" /></div>
                    <div class="col-12"><x-input name="address" type="textarea" label="Full address" :value="$retailer->address" required rows="2" /></div>
                    <div class="col-md-3"><x-input name="city" label="City / Area" :value="$retailer->city" required /></div>
                    <div class="col-md-3"><x-input name="district" label="District" :value="$retailer->district" /></div>
                    <div class="col-md-3"><x-input name="state" label="State" :value="$retailer->state" required /></div>
                    <div class="col-md-3"><x-input name="pincode" label="PIN code" :value="$retailer->pincode" required inputmode="numeric" maxlength="6" /></div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header">Licences &amp; tax registration</div>
                <div class="card-body row">
                    <div class="col-md-4"><x-input name="gst_number" label="GST number" :value="$retailer->gst_number" maxlength="15" class="text-uppercase" /></div>
                    <div class="col-md-4"><x-input name="drug_license_1" label="Drug licence number 1" :value="$retailer->drug_license_1" /></div>
                    <div class="col-md-4"><x-input name="drug_license_2" label="Drug licence number 2" :value="$retailer->drug_license_2" /></div>
                    <div class="col-md-4"><x-input name="drug_license_expiry" type="date" label="Drug licence expiry date" :value="optional($retailer->drug_license_expiry)->format('Y-m-d')" /></div>
                    <div class="col-md-4">
                        <x-input name="drug_license_document" type="file" label="Drug licence document" accept=".pdf,.jpg,.jpeg,.png" help="PDF, JPG or PNG, max 5 MB. Stored privately." />
                        @if ($retailer->drug_license_document)<a href="{{ route('admin.retailers.document', [$retailer, 'drug-license']) }}" target="_blank" class="small"><i class="bi bi-paperclip"></i> Current document</a>@endif
                    </div>
                    <div class="col-md-4">
                        <x-input name="gst_certificate" type="file" label="GST certificate" accept=".pdf,.jpg,.jpeg,.png" help="PDF, JPG or PNG, max 5 MB." />
                        @if ($retailer->gst_certificate)<a href="{{ route('admin.retailers.document', [$retailer, 'gst-certificate']) }}" target="_blank" class="small"><i class="bi bi-paperclip"></i> Current certificate</a>@endif
                    </div>
                    @if ($editing)
                        <div class="col-12"><div class="alert alert-info small mb-0"><i class="bi bi-info-circle me-1"></i>Changing licence numbers, expiry or document clears the verification. Verify again from the retailer profile.</div></div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-header">Login credentials</div>
                <div class="card-body">
                    <x-input name="username" label="Username" :value="$editing ? $retailer->user->username : ''" required autocomplete="off" autocapitalize="none" help="Lowercase letters, numbers, dot, dash, underscore." />
                    @if ($editing)
                        <p class="small text-muted mb-0"><i class="bi bi-lock me-1"></i>Passwords are never shown. Use <strong>Reset password</strong> on the retailer profile to issue a new temporary password.</p>
                    @else
                        <x-password-input name="temporary_password" label="Temporary password" autocomplete="new-password" :generate="true"
                            help="The retailer must change this at first login. Share it securely." />
                    @endif
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header">Account</div>
                <div class="card-body">
                    <x-switch name="is_active" label="Account active" :checked="$editing ? $retailer->user->is_active : true" help="Inactive retailers cannot sign in or place orders." />
                    <x-input name="admin_remarks" type="textarea" label="Internal admin remarks" :value="$retailer->admin_remarks" help="Never shown to the retailer." />
                </div>
            </div>
            <div class="d-grid gap-2">
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $editing ? 'Save changes' : 'Create retailer' }}</button>
                <a href="{{ $editing ? route('admin.retailers.show', $retailer) : route('admin.retailers.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection
