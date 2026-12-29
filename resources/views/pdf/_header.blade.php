<table class="head">
    <tr>
        <td style="width:45%">@if ($logo)<img src="{{ $logo }}" class="logo" alt="logo">@endif</td>
        <td class="co">
            <div class="name">{{ $s->get('company_name') }}</div>
            <div>{{ $s->get('business_type') }}</div>
            <div>{{ $s->get('company_address') }}</div>
            <div>Mob.: {{ $s->mobiles() }} | {{ $s->get('company_email') }}</div>
            <div>GSTIN: {{ $s->get('company_gstin') }} | PAN: {{ $s->get('company_pan') }}</div>
            @if ($s->get('drug_license_1') || $s->get('drug_license_2'))<div>D.L. No.: {{ collect([$s->get('drug_license_1'), $s->get('drug_license_2')])->filter()->implode(', ') }}</div>@endif
        </td>
    </tr>
</table>
<div class="rule"></div>
