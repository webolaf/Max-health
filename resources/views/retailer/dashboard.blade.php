@extends('layouts.retailer')
@section('title', 'Home')
@section('content')
@php $canOrderRestricted = $retailer->hasValidLicense(); @endphp
<div class="container-xl">
    <div class="card welcome-card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-muted small">Welcome back</div>
                <h1 class="h4 fw-bold mb-0">{{ $retailer->store_name }}</h1>
                <div class="small text-muted">Retailer ID: <strong class="text-white">{{ $retailer->retailer_code }}</strong></div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('retailer.quick-order') }}" class="btn btn-light btn-sm fw-semibold"><i class="bi bi-lightning-charge me-1"></i>Quick order</a>
                <a href="{{ route('retailer.cart.index') }}" class="btn btn-outline-light btn-sm"><i class="bi bi-cart3 me-1"></i>Cart ({{ $cartSummary['product_types'] }})</a>
            </div>
        </div>
    </div>

    @if (in_array($licenseStatus, ['missing', 'expired', 'unverified']))
        <div class="alert alert-warning d-flex gap-2"><i class="bi bi-shield-exclamation fs-5"></i>
            <div>Your drug licence is <strong>{{ $licenseStatus }}</strong>. Medicines that require a licence cannot be ordered until Max Health Care verifies a valid licence. General items remain available. <a href="{{ route('retailer.support') }}">Contact support</a></div></div>
    @elseif ($licenseStatus === 'expiring')
        <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Your drug licence expires on {{ fmt_date($retailer->drug_license_expiry) }}. Please share the renewed licence with Max Health Care.</div>
    @endif

    <form action="{{ route('retailer.products.index') }}" method="get" class="position-relative search-xl mb-3" role="search">
        <div class="input-group">
            <input type="search" name="q" id="dashSearch" class="form-control" placeholder="Search by product, generic name, company or code…" data-live-search="{{ route('retailer.products.search') }}" autocomplete="off" aria-label="Search products">
            <button class="btn btn-primary"><i class="bi bi-search"></i><span class="d-none d-sm-inline ms-1">Search</span></button>
        </div>
    </form>

    @if ($banners->isNotEmpty())
        <div id="bannerCarousel" class="carousel slide mb-3" data-bs-ride="carousel" data-bs-interval="5000">
            @if ($banners->count() > 1)
                <div class="carousel-indicators">@foreach ($banners as $b)<button type="button" data-bs-target="#bannerCarousel" data-bs-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" aria-label="Banner {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif></button>@endforeach</div>
            @endif
            <div class="carousel-inner rounded-3">
                @foreach ($banners as $b)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                        @php $url = $b->destinationUrl(); @endphp
                        @if ($url)<a href="{{ $url }}">@endif
                        <picture>
                            @if ($b->mobile_image)<source media="(max-width: 575.98px)" srcset="{{ asset('storage/'.$b->mobile_image) }}">@endif
                            <img src="{{ asset('storage/'.$b->desktop_image) }}" class="banner-img" alt="{{ $b->title }}">
                        </picture>
                        @if ($url)</a>@endif
                    </div>
                @endforeach
            </div>
            @if ($banners->count() > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#bannerCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Previous</span></button>
                <button class="carousel-control-next" type="button" data-bs-target="#bannerCarousel" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Next</span></button>
            @endif
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="section-title"><h2>Companies</h2><a href="{{ route('retailer.companies') }}" class="small">View all</a></div>
            <div class="row g-2">
                @forelse ($companies->take(12) as $c)
                    <div class="col-4 col-md-3 col-xl-2"><a href="{{ route('retailer.products.index', ['company' => $c->id]) }}" class="card company-tile">
                        @if ($c->logoUrl())<img src="{{ $c->logoUrl() }}" alt="" class="logo">@else<span class="logo-initials">{{ $c->initials() }}</span>@endif
                        <span class="text-truncate-2">{{ $c->name }}</span></a></div>
                @empty
                    <div class="col-12"><x-empty-state icon="bi-building" message="No companies available." /></div>
                @endforelse
            </div>

            <div class="section-title"><h2>Categories</h2><a href="{{ route('retailer.categories') }}" class="small">View all</a></div>
            <div class="row g-2">
                @foreach ($categories->take(12) as $c)
                    <div class="col-6 col-md-4 col-xl-3"><a href="{{ route('retailer.products.index', ['category' => $c->id]) }}" class="card category-tile">
                        <span class="icon">@if ($c->imageUrl())<img src="{{ $c->imageUrl() }}" alt="" style="width:26px;height:26px;object-fit:contain">@else<i class="bi {{ $c->icon ?: 'bi-capsule' }}"></i>@endif</span><span class="text-truncate">{{ $c->name }}</span></a></div>
                @endforeach
            </div>

            @foreach (['frequent' => ['Frequently Ordered', null], 'featured' => ['Featured Products', ['filter' => 'featured']], 'newArrivals' => ['New Arrivals', ['filter' => 'new']]] as $var => [$label, $params])
                @if ($$var->isNotEmpty())
                    <div class="section-title"><h2>{{ $label }}</h2>@if ($params)<a href="{{ route('retailer.products.index', $params) }}" class="small">View all</a>@endif</div>
                    <div class="card overflow-hidden">
                        @foreach ($$var as $p)@include('retailer.products._row', ['p' => $p, 'cartQty' => []])@endforeach
                    </div>
                @endif
            @endforeach

            @if ($schemes->isNotEmpty())
                <div class="section-title"><h2>Special Schemes</h2><a href="{{ route('retailer.offers') }}" class="small">All offers</a></div>
                <div class="row g-2">
                    @foreach ($schemes as $s)
                        <div class="col-md-6"><div class="card h-100"><div class="card-body d-flex gap-3 align-items-center">
                            <span class="stat-icon tone-success"><i class="bi bi-gift"></i></span>
                            <div class="min-w-0"><div class="fw-semibold">{{ $s->title }} <x-scheme-chip :scheme="$s" /></div>
                                <div class="small text-muted text-truncate">{{ $s->product?->name ?? 'All '.$s->company?->name.' products' }}@if ($s->ends_at) · till {{ fmt_date($s->ends_at) }}@endif</div></div>
                        </div></div></div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="sticky-summary">
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between"><span><i class="bi bi-cart3 me-1"></i>Cart summary</span><a href="{{ route('retailer.cart.index') }}" class="small fw-normal">Open cart</a></div>
                    <div class="card-body small">
                        <div class="d-flex justify-content-between"><span>Products</span><strong data-cart-types>{{ $cartSummary['product_types'] }}</strong></div>
                        <div class="d-flex justify-content-between"><span>Quantities</span><strong class="text-end" data-cart-units>{{ collect($cartSummary['by_unit'])->map(fn ($q, $u) => $q.' '.ucfirst($u).($q == 1 ? '' : 's'))->implode(', ') ?: '—' }}</strong></div>
                        <a href="{{ route('retailer.checkout') }}" class="btn btn-primary w-100 mt-3 {{ $cartSummary['product_types'] ? '' : 'disabled' }}">Review order</a>
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between">Recent orders <a href="{{ route('retailer.orders.index') }}" class="small fw-normal">All</a></div>
                    <ul class="list-group list-group-flush">
                        @forelse ($recentOrders as $o)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="min-w-0"><a href="{{ route('retailer.orders.show', $o) }}" class="small fw-semibold d-block text-truncate">{{ $o->order_number }}</a><span class="small text-muted">{{ fmt_date($o->order_date) }} · {{ $o->total_items }} items</span></span>
                                <x-status-badge :status="$o->status" />
                            </li>
                        @empty
                            <li class="list-group-item small text-muted">You haven't placed an order yet.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="card"><div class="card-body small">
                    <div class="fw-semibold mb-1"><i class="bi bi-headset me-1 text-primary"></i>Need help?</div>
                    <div>Call <a href="tel:{{ $settings->get('support_phone') }}">{{ $settings->get('support_phone') }}</a>@if ($settings->get('support_whatsapp')) · WhatsApp {{ $settings->get('support_whatsapp') }}@endif</div>
                    <div class="text-muted">{{ $settings->get('support_hours') }}</div>
                    <a href="{{ route('retailer.support') }}" class="d-inline-block mt-2">Contact support</a>
                </div></div>
            </div>
        </div>
    </div>
</div>
@endsection
