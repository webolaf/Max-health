<?php

namespace App\Services;

use App\Models\LoginLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Retailer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Ordering reports only. No revenue, payment, profit/loss or accounting figures.
 * Every report returns: title, description, columns, rows, filters (which filter inputs apply).
 */
class ReportService
{
    public const REPORTS = [
        'daily' => ['Daily Order Report', 'Orders and quantities per day.', 'bi-calendar-day'],
        'monthly' => ['Monthly Order Report', 'Orders and quantities per month.', 'bi-calendar-month'],
        'yearly' => ['Yearly Order Report', 'Orders and quantities per financial year.', 'bi-calendar3'],
        'date-range' => ['Date Range Order Report', 'Every order in the selected period.', 'bi-calendar-range'],
        'retailer-wise' => ['Retailer-wise Order Report', 'Orders and quantities by retailer.', 'bi-shop'],
        'company-wise' => ['Company-wise Order Report', 'Ordered quantities by pharmaceutical company.', 'bi-building'],
        'category-wise' => ['Category-wise Order Report', 'Ordered quantities by product category.', 'bi-grid'],
        'product-wise' => ['Product-wise Order Report', 'Ordered quantities by product.', 'bi-capsule'],
        'status' => ['Order Status Report', 'Number of orders in each status.', 'bi-flag'],
        'most-ordered' => ['Most Ordered Products', 'Top 50 products by number of orders.', 'bi-trophy'],
        'top-retailers' => ['Top Retailers by Order Volume', 'Top 50 retailers by number of orders.', 'bi-award'],
        'out-of-stock' => ['Out-of-Stock Products', 'Products currently not available to order.', 'bi-box-seam'],
        'retailer-activity' => ['Retailer Activity Report', 'Logins and orders per retailer.', 'bi-activity'],
        'license-expiry' => ['Drug Licence Expiry Report', 'Retailer licences expired or expiring soon.', 'bi-shield-exclamation'],
    ];

    protected const EXCLUDED = ['rejected', 'cancelled'];

    public function exists(string $type): bool
    {
        return array_key_exists($type, self::REPORTS);
    }

    /** Normalised filters with sensible defaults (current month). */
    public function filters(array $input): array
    {
        $from = $this->date($input['from'] ?? null) ?? now()->startOfMonth();
        $to = $this->date($input['to'] ?? null) ?? now();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from->copy()->startOfDay(),
            'to' => $to->copy()->endOfDay(),
            'status' => array_key_exists($input['status'] ?? '', Order::STATUSES) ? $input['status'] : null,
            'retailer' => isset($input['retailer']) && $input['retailer'] !== '' ? (int) $input['retailer'] : null,
            'company' => isset($input['company']) && $input['company'] !== '' ? (int) $input['company'] : null,
            'category' => isset($input['category']) && $input['category'] !== '' ? (int) $input['category'] : null,
        ];
    }

    public function run(string $type, array $f): array
    {
        [$title, $description] = self::REPORTS[$type];
        $report = match ($type) {
            'daily' => $this->periodic($f, "DATE(orders.order_date)", 'Date', fn ($v) => fmt_date($v)),
            'monthly' => $this->periodic($f, "DATE_FORMAT(orders.order_date, '%Y-%m')", 'Month', fn ($v) => Carbon::createFromFormat('Y-m', $v)->format('M Y')),
            'yearly' => $this->yearly($f),
            'date-range' => $this->dateRange($f),
            'retailer-wise' => $this->grouped($f, ['orders.retailer_code', 'orders.store_name', 'orders.city'], ['Retailer ID', 'Medical Store', 'City']),
            'company-wise' => $this->grouped($f, ['order_items.company_name'], ['Company']),
            'category-wise' => $this->grouped($f, ['order_items.category_name'], ['Category']),
            'product-wise' => $this->grouped($f, ['order_items.sku', 'order_items.product_name', 'order_items.company_name', 'order_items.pack_size', 'order_items.order_unit'], ['SKU', 'Product', 'Company', 'Pack', 'Unit']),
            'status' => $this->status($f),
            'most-ordered' => $this->grouped($f, ['order_items.sku', 'order_items.product_name', 'order_items.company_name', 'order_items.order_unit'], ['SKU', 'Product', 'Company', 'Unit'], 'orders_count', 50),
            'top-retailers' => $this->grouped($f, ['orders.retailer_code', 'orders.store_name', 'orders.city'], ['Retailer ID', 'Medical Store', 'City'], 'orders_count', 50),
            'out-of-stock' => $this->outOfStock($f),
            'retailer-activity' => $this->activity($f),
            'license-expiry' => $this->licenseExpiry(),
        };

        return $report + ['type' => $type, 'title' => $title, 'description' => $description];
    }

    /** Order-item level query with the common filters applied. */
    protected function itemQuery(array $f)
    {
        $q = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.order_date', [$f['from'], $f['to']]);

        return $this->applyFilters($q, $f);
    }

    protected function applyFilters($q, array $f)
    {
        $f['status'] ? $q->where('orders.status', $f['status']) : $q->whereNotIn('orders.status', self::EXCLUDED);
        if ($f['retailer']) {
            $q->where('orders.retailer_id', $f['retailer']);
        }
        if ($f['company']) {
            $q->where('order_items.company_id', $f['company']);
        }
        if ($f['category']) {
            $q->where('order_items.category_id', $f['category']);
        }

        return $q;
    }

    protected function periodic(array $f, string $expr, string $label, callable $format): array
    {
        $rows = $this->itemQuery($f)
            ->selectRaw("{$expr} as period, COUNT(DISTINCT orders.id) as orders_count, COUNT(DISTINCT orders.retailer_id) as retailers,
                COUNT(order_items.id) as line_count, SUM(order_items.requested_qty) as requested, SUM(COALESCE(order_items.confirmed_qty, 0)) as confirmed")
            ->groupByRaw($expr)->orderByRaw($expr)->get()
            ->map(fn ($r) => [$format($r->period), (int) $r->orders_count, (int) $r->retailers, (int) $r->line_count, (int) $r->requested, (int) $r->confirmed])->all();

        return [
            'columns' => [$label, 'Orders', 'Retailers', 'Order Lines', 'Requested Qty', 'Confirmed Qty'],
            'rows' => $rows,
            'totals' => $this->totals($rows, [1, 3, 4, 5]),
            'filters' => ['date', 'status', 'retailer', 'company', 'category'],
            'chart' => ['labels' => array_column($rows, 0), 'data' => array_column($rows, 1), 'label' => 'Orders'],
        ];
    }

    protected function yearly(array $f): array
    {
        $startMonth = (int) setting('financial_year_start_month', 4);
        $f['from'] = now()->subYears(5)->startOfYear();
        $f['to'] = now()->endOfDay();
        $expr = "CASE WHEN MONTH(orders.order_date) >= {$startMonth} THEN YEAR(orders.order_date) ELSE YEAR(orders.order_date) - 1 END";
        $report = $this->periodic($f, $expr, 'Financial Year', fn ($y) => $y.'-'.substr((string) ($y + 1), -2));
        $report['filters'] = ['status', 'retailer', 'company', 'category'];
        $report['note'] = 'Covers the last five financial years.';

        return $report;
    }

    protected function dateRange(array $f): array
    {
        $q = Order::query()->whereBetween('order_date', [$f['from'], $f['to']])->withSum('items as requested', 'requested_qty');
        $f['status'] ? $q->where('status', $f['status']) : null;
        if ($f['retailer']) {
            $q->where('retailer_id', $f['retailer']);
        }
        if ($f['company'] || $f['category']) {
            $q->whereHas('items', fn ($i) => $i->when($f['company'], fn ($x) => $x->where('company_id', $f['company']))
                ->when($f['category'], fn ($x) => $x->where('category_id', $f['category'])));
        }
        $rows = $q->orderBy('order_date')->limit(5000)->get()->map(fn ($o) => [
            $o->order_number, fmt_datetime($o->order_date), $o->retailer_code, $o->store_name, $o->city, $o->total_items, (int) $o->requested, $o->statusLabel(),
        ])->all();

        return [
            'columns' => ['Order No.', 'Date', 'Retailer ID', 'Medical Store', 'City', 'Product Types', 'Requested Qty', 'Status'],
            'rows' => $rows,
            'totals' => $this->totals($rows, [5, 6]),
            'filters' => ['date', 'status', 'retailer', 'company', 'category'],
            'note' => 'All statuses are included unless a status is selected.',
        ];
    }

    protected function grouped(array $f, array $groupColumns, array $labels, string $orderBy = 'requested', ?int $limit = null): array
    {
        $q = $this->itemQuery($f)->select($groupColumns)
            ->selectRaw('COUNT(DISTINCT orders.id) as orders_count, SUM(order_items.requested_qty) as requested, SUM(COALESCE(order_items.confirmed_qty, 0)) as confirmed, SUM(order_items.free_qty) as free_qty')
            ->groupBy($groupColumns)->orderByDesc($orderBy);
        if ($limit) {
            $q->limit($limit);
        }
        $rows = $q->get()->map(function ($r) use ($groupColumns) {
            $row = [];
            foreach ($groupColumns as $col) {
                $key = str_contains($col, '.') ? substr($col, strpos($col, '.') + 1) : $col;
                $row[] = $key === 'order_unit' ? ucfirst((string) $r->{$key}) : ($r->{$key} ?? '—');
            }

            return array_merge($row, [(int) $r->orders_count, (int) $r->requested, (int) $r->confirmed, (int) $r->free_qty]);
        })->all();
        $n = count($groupColumns);

        return [
            'columns' => array_merge($labels, ['Orders', 'Requested Qty', 'Confirmed Qty', 'Free Qty']),
            'rows' => $rows,
            'totals' => $limit ? null : $this->totals($rows, [$n + 1, $n + 2, $n + 3]),
            'filters' => ['date', 'status', 'retailer', 'company', 'category'],
            'chart' => ['labels' => array_slice(array_column($rows, $n === 1 ? 0 : 1), 0, 15), 'data' => array_slice(array_column($rows, $orderBy === 'orders_count' ? $n : $n + 1), 0, 15), 'label' => $orderBy === 'orders_count' ? 'Orders' : 'Requested Qty'],
        ];
    }

    protected function status(array $f): array
    {
        $q = Order::query()->whereBetween('order_date', [$f['from'], $f['to']]);
        if ($f['retailer']) {
            $q->where('retailer_id', $f['retailer']);
        }
        $counts = $q->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $rows = collect(Order::STATUSES)->map(fn ($label, $key) => [$label, (int) ($counts[$key] ?? 0)])->values()->all();

        return [
            'columns' => ['Status', 'Orders'],
            'rows' => $rows,
            'totals' => $this->totals($rows, [1]),
            'filters' => ['date', 'retailer'],
            'chart' => ['labels' => array_column($rows, 0), 'data' => array_column($rows, 1), 'label' => 'Orders', 'type' => 'doughnut'],
        ];
    }

    protected function outOfStock(array $f): array
    {
        $q = Product::query()->with(['company', 'category'])->where('availability', '!=', 'in_stock');
        if ($f['company']) {
            $q->where('company_id', $f['company']);
        }
        if ($f['category']) {
            $q->where('category_id', $f['category']);
        }
        $rows = $q->orderBy('name')->get()->map(fn ($p) => [
            $p->sku, $p->name, $p->company->name, $p->category->name, $p->pack_size, $p->availabilityLabel(),
            $p->track_quantity ? (int) $p->available_quantity : '—', $p->is_active ? 'Active' : 'Inactive', fmt_datetime($p->updated_at),
        ])->all();

        return ['columns' => ['SKU', 'Product', 'Company', 'Category', 'Pack', 'Availability', 'Available Qty', 'Status', 'Last Updated'], 'rows' => $rows, 'filters' => ['company', 'category']];
    }

    protected function activity(array $f): array
    {
        $logins = LoginLog::where('portal', 'retailer')->where('event', 'success')->whereBetween('created_at', [$f['from'], $f['to']])
            ->selectRaw('user_id, COUNT(*) as total, MAX(created_at) as last_at')->groupBy('user_id')->get()->keyBy('user_id');
        $orders = Order::whereBetween('order_date', [$f['from'], $f['to']])->whereNotIn('status', self::EXCLUDED)
            ->selectRaw('retailer_id, COUNT(*) as total, MAX(order_date) as last_at')->groupBy('retailer_id')->get()->keyBy('retailer_id');
        $q = Retailer::with('user');
        if ($f['retailer']) {
            $q->whereKey($f['retailer']);
        }
        $rows = $q->orderBy('store_name')->get()->map(fn ($r) => [
            $r->retailer_code, $r->store_name, $r->city, $r->user->is_active ? 'Active' : 'Inactive',
            (int) ($logins[$r->user_id]->total ?? 0), fmt_datetime($r->user->last_login_at),
            (int) ($orders[$r->id]->total ?? 0), fmt_datetime($orders[$r->id]->last_at ?? null),
        ])->sortByDesc(fn ($row) => $row[6])->values()->all();

        return ['columns' => ['Retailer ID', 'Medical Store', 'City', 'Account', 'Logins (period)', 'Last Login', 'Orders (period)', 'Last Order'], 'rows' => $rows, 'filters' => ['date', 'retailer']];
    }

    protected function licenseExpiry(): array
    {
        $days = (int) setting('license_reminder_days', 60);
        $rows = Retailer::with('user')
            ->where(fn ($q) => $q->whereNull('drug_license_expiry')->orWhere('drug_license_expiry', '<=', now()->addDays($days)->toDateString())->orWhere('license_verified', false))
            ->orderByRaw('drug_license_expiry IS NULL DESC')->orderBy('drug_license_expiry')->get()
            ->map(fn ($r) => [
                $r->retailer_code, $r->store_name, $r->mobile, $r->drug_license_1 ?: '—', fmt_date($r->drug_license_expiry),
                $r->drug_license_expiry ? (int) now()->startOfDay()->diffInDays($r->drug_license_expiry, false) : '—',
                $r->license_verified ? 'Yes' : 'No', ucfirst($r->licenseStatus()), $r->user->is_active ? 'Active' : 'Inactive',
            ])->all();

        return [
            'columns' => ['Retailer ID', 'Medical Store', 'Mobile', 'Drug Licence', 'Expiry', 'Days Left', 'Verified', 'Licence Status', 'Account'],
            'rows' => $rows, 'filters' => [],
            'note' => "Licences expired, expiring within {$days} days, missing, or not yet verified. Company licence expiry: ".fmt_date(setting('drug_license_expiry')).'.',
        ];
    }

    protected function totals(array $rows, array $indexes): ?array
    {
        if ($rows === []) {
            return null;
        }
        $width = count($rows[0]);
        $totals = array_fill(0, $width, '');
        $totals[0] = 'Total';
        foreach ($indexes as $i) {
            $totals[$i] = array_sum(array_map(fn ($r) => is_numeric($r[$i]) ? $r[$i] : 0, $rows));
        }

        return $totals;
    }

    protected function date(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
