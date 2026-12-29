<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\Retailer;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** All figures are calculated live from the database. */
class DashboardController extends Controller
{
    public function index(): View
    {
        $retailerCounts = Retailer::query()->join('users', 'users.id', '=', 'retailers.user_id')
            ->selectRaw('COUNT(*) as total, SUM(users.is_active = 1) as active')->first();
        $statusCounts = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $availability = Product::selectRaw('availability, COUNT(*) as total')->groupBy('availability')->pluck('total', 'availability');

        $cards = [
            ['Total Retailers', (int) $retailerCounts->total, 'bi-shop', 'primary', route('admin.retailers.index')],
            ['Active Retailers', (int) $retailerCounts->active, 'bi-person-check', 'success', route('admin.retailers.index', ['status' => 'active'])],
            ['Inactive Retailers', (int) $retailerCounts->total - (int) $retailerCounts->active, 'bi-person-x', 'secondary', route('admin.retailers.index', ['status' => 'inactive'])],
            ['Total Companies', Company::count(), 'bi-building', 'primary', route('admin.companies.index')],
            ['Total Categories', Category::count(), 'bi-grid', 'primary', route('admin.categories.index')],
            ['Total Products', Product::count(), 'bi-capsule', 'primary', route('admin.products.index')],
            ['Available Products', (int) ($availability['in_stock'] ?? 0), 'bi-check2-circle', 'success', route('admin.stock.index', ['availability' => 'in_stock'])],
            ['Out-of-Stock Products', (int) ($availability['out_of_stock'] ?? 0), 'bi-box-seam', 'danger', route('admin.stock.index', ['availability' => 'out_of_stock'])],
            ["Today's Orders", Order::whereDate('order_date', today())->count(), 'bi-calendar-check', 'primary', route('admin.orders.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()])],
            ['Total Orders', (int) $statusCounts->sum(), 'bi-receipt', 'primary', route('admin.orders.index')],
        ];
        foreach (['pending' => 'bi-hourglass-split', 'confirmed' => 'bi-check2-square', 'processing' => 'bi-gear', 'dispatched' => 'bi-truck', 'completed' => 'bi-bag-check', 'cancelled' => 'bi-x-octagon'] as $status => $icon) {
            $cards[] = [Order::STATUSES[$status].' Orders', (int) ($statusCounts[$status] ?? 0), $icon, Order::STATUS_COLORS[$status], route('admin.orders.index', ['status' => $status])];
        }

        $reminder = (int) setting('license_reminder_days', 60);

        return view('admin.dashboard', [
            'cards' => $cards,
            'awaiting' => (int) ($statusCounts['awaiting_retailer_confirmation'] ?? 0),
            'charts' => $this->charts($statusCounts),
            'recentOrders' => Order::latest('order_date')->limit(8)->get(),
            'topRetailers' => Order::whereNotIn('status', ['rejected', 'cancelled'])
                ->selectRaw('retailer_id, retailer_code, store_name, COUNT(*) as orders_count, MAX(order_date) as last_order')
                ->groupBy('retailer_id', 'retailer_code', 'store_name')->orderByDesc('orders_count')->limit(6)->get(),
            'recentProducts' => Product::with('company')->latest()->limit(6)->get(),
            'outOfStock' => Product::with('company')->where('availability', '!=', 'in_stock')->where('is_active', true)->latest('updated_at')->limit(6)->get(),
            'licenseAlerts' => Retailer::with('user')->whereNotNull('drug_license_expiry')
                ->where('drug_license_expiry', '<=', now()->addDays($reminder)->toDateString())
                ->orderBy('drug_license_expiry')->limit(8)->get(),
            'companyLicense' => $this->companyLicense($reminder),
        ]);
    }

    protected function charts($statusCounts): array
    {
        $valid = ['rejected', 'cancelled'];

        $dailyRaw = Order::where('order_date', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('DATE(order_date) as d, COUNT(*) as total')->groupByRaw('DATE(order_date)')->pluck('total', 'd');
        $daily = collect(range(29, 0))->mapWithKeys(fn ($i) => [now()->subDays($i)->format('d M') => (int) ($dailyRaw[now()->subDays($i)->toDateString()] ?? 0)]);

        $monthlyRaw = Order::where('order_date', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("DATE_FORMAT(order_date, '%Y-%m') as m, COUNT(*) as total")->groupByRaw("DATE_FORMAT(order_date, '%Y-%m')")->pluck('total', 'm');
        $monthly = collect(range(11, 0))->mapWithKeys(fn ($i) => [now()->subMonths($i)->format('M Y') => (int) ($monthlyRaw[now()->subMonths($i)->format('Y-m')] ?? 0)]);

        $items = fn () => DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->whereNotIn('orders.status', $valid);

        return [
            'daily' => ['labels' => $daily->keys(), 'data' => $daily->values()],
            'monthly' => ['labels' => $monthly->keys(), 'data' => $monthly->values()],
            'company' => $this->pair($items()->selectRaw('order_items.company_name as label, COUNT(DISTINCT orders.id) as total')->groupBy('order_items.company_name')->orderByDesc('total')->limit(10)->get()),
            'retailer' => $this->pair(Order::whereNotIn('status', $valid)->selectRaw('store_name as label, COUNT(*) as total')->groupBy('store_name')->orderByDesc('total')->limit(10)->get()),
            'products' => $this->pair($items()->selectRaw('order_items.product_name as label, SUM(order_items.requested_qty) as total')->groupBy('order_items.product_name')->orderByDesc('total')->limit(10)->get()),
            'status' => ['labels' => collect(Order::STATUSES)->values(), 'data' => collect(Order::STATUSES)->keys()->map(fn ($s) => (int) ($statusCounts[$s] ?? 0))],
        ];
    }

    protected function pair($rows): array
    {
        return ['labels' => $rows->pluck('label'), 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)];
    }

    protected function companyLicense(int $reminder): ?array
    {
        $expiry = setting('drug_license_expiry');
        if (! $expiry) {
            return null;
        }
        $date = \Illuminate\Support\Carbon::parse($expiry);
        $days = (int) now()->startOfDay()->diffInDays($date, false);

        return $days <= $reminder ? ['date' => $date, 'days' => $days] : null;
    }
}
