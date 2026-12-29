<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\ProductScheme;
use App\Models\Retailer;
use App\Models\User;
use App\Notifications\AnnouncementNotification;
use App\Notifications\AppNotification;
use App\Notifications\LicenseExpiryNotification;
use App\Notifications\ModificationResponseNotification;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderModifiedNotification;
use App\Notifications\OrderStatusNotification;
use App\Notifications\ScheduledAnnouncementSentNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * OPTIONAL in-app notification history for the admin and the retailers (local evaluation only):
 *   php artisan db:seed --class=DemoNotificationsSeeder
 * Built from the demo data with the application's own notification classes, so titles, messages
 * and links match real ones. Written straight to the database (nothing is e-mailed), backdated,
 * older items marked read. Safe to re-run: an identical notification is never added twice.
 */
class DemoNotificationsSeeder extends Seeder
{
    protected int $created = 0;

    protected int $readUpdated = 0;

    protected int $audited = 0;

    /** User agent on demo audit entries, so they can always be told apart from real activity. */
    public const DEMO_AGENT = 'Demo data (DemoNotificationsSeeder)';

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoNotificationsSeeder cannot run in production.');

            return;
        }

        $admins = User::admins()->get();
        if ($admins->isEmpty()) {
            $this->command?->warn('No admin account: create one with php artisan app:create-super-admin first.');

            return;
        }

        foreach ($admins as $admin) {
            // New order received: one per order, unread while the order still needs the admin.
            foreach (Order::orderBy('order_date')->get() as $order) {
                $needsAction = $order->status === 'pending' || $order->order_date->gt(now()->subDays(2));
                $this->add($admin, new NewOrderNotification($order), $order->order_date, $needsAction ? null : $order->order_date->copy()->addMinutes(40 + $order->id % 90));
            }

            // Retailer accepted / declined modified quantities.
            $responses = OrderStatusLog::where('from_status', 'awaiting_retailer_confirmation')
                ->whereIn('to_status', ['confirmed', 'cancelled'])->with('order')->orderBy('created_at')->get();
            foreach ($responses as $log) {
                if ($log->order) {
                    $this->add($admin, new ModificationResponseNotification($log->order, $log->to_status === 'confirmed'), $log->created_at, $log->created_at->copy()->addHour());
                }
            }

            // Earlier drug-licence reminders leading up to today's alerts (expiring / expired retailers).
            $retailers = Retailer::whereNotNull('drug_license_expiry')
                ->whereBetween('drug_license_expiry', [now()->subDays(30)->toDateString(), now()->addDays(60)->toDateString()])->get();
            foreach ($retailers as $r) {
                foreach ([44, 28, 7, 0, -10] as $daysLeft) {
                    $sentOn = $r->drug_license_expiry->copy()->subDays($daysLeft)->setTime(7, 0);
                    if ($sentOn->isFuture() || $sentOn->isToday()) {
                        continue;
                    }
                    $this->add($admin, new LicenseExpiryNotification(
                        "Retailer {$r->retailer_code} ({$r->store_name})", fmt_date($r->drug_license_expiry), $daysLeft,
                        route('admin.retailers.show', $r, false)
                    ), $sentOn, $sentOn->copy()->addHours(3));
                }
            }
        }

        $this->seedRetailers($admins->pluck('id')->all());
        $this->seedScheduledSentAlerts($admins);
        $this->seedScheduled($admins->first());
        $this->seedAnnouncementAudit($admins->first());

        $this->command?->info("Demo notifications: {$this->created} created, {$this->readUpdated} announcement read states updated, {$this->audited} audit entries added.");
    }

    /**
     * Retailer side: order updates made by the admin, modification requests, and the scheme /
     * new-product announcements that go to every active retailer.
     *
     * @param  array<int>  $adminIds
     */
    protected function seedRetailers(array $adminIds): void
    {
        $users = User::where('role', User::ROLE_RETAILER)->whereHas('retailer')->with('retailer')->get()->keyBy('id');

        foreach (Order::with(['statusLogs' => fn ($q) => $q->orderBy('created_at')->orderBy('id')])->orderBy('order_date')->get() as $order) {
            $user = $users->first(fn ($u) => $u->retailer->id === $order->retailer_id);
            if (! $user || $this->hasAnyFor($user, route('retailer.orders.show', $order, false))) {
                continue;   // orders placed through the app already have their real notifications
            }
            foreach ($order->statusLogs as $log) {
                if (! in_array($log->user_id, $adminIds, true) || $log->to_status === 'pending') {
                    continue;   // only the admin's actions notify the retailer
                }
                $at = $log->created_at;
                $open = $at->gt(now()->subDays(3)) || $log->to_status === 'awaiting_retailer_confirmation' && $order->status === 'awaiting_retailer_confirmation';
                if ($log->to_status === 'awaiting_retailer_confirmation') {
                    $notification = new OrderModifiedNotification($order);
                } else {
                    // The order as it was at that moment: that status, with that step's remarks.
                    $snapshot = (clone $order)->forceFill(['status' => $log->to_status, 'admin_remarks' => $log->remarks]);
                    $notification = new OrderStatusNotification($snapshot);
                }
                $this->add($user, $notification, $at, $open ? null : $at->copy()->addHours(2 + $order->id % 5));
            }
        }

        // Announcements: automatic ones (new scheme / new product, audience "system") and general ones
        // written by the admin on the Announcements page. Each is an Announcement record, and every
        // delivery carries its id so the admin sees who has read it. Active retailers only.
        // Entries: [title, message, url, icon, sent at, written by admin?]
        $announcements = [];
        foreach (ProductScheme::with(['product', 'company'])->whereNotNull('starts_at')->where('starts_at', '<=', now()->toDateString())->orderBy('starts_at')->get() as $scheme) {
            $target = $scheme->product?->name ?? $scheme->company?->name;
            $announcements[] = ['New scheme: '.$scheme->title,
                "{$scheme->label()} scheme on {$target}".($scheme->ends_at ? ' until '.fmt_date($scheme->ends_at) : '').'.',
                route('retailer.offers', [], false), 'bi-gift', $scheme->starts_at->copy()->setTime(10, 0), false];
        }
        foreach (['DEMO-026' => 35, 'DEMO-031' => 24, 'DEMO-036' => 13, 'DEMO-041' => 4] as $sku => $daysAgo) {
            if ($product = Product::with('company')->where('sku', $sku)->first()) {
                $announcements[] = ['New product available',
                    "{$product->name} ({$product->pack_size}) by {$product->company->name} is now available to order.",
                    route('retailer.products.show', $product, false), 'bi-stars', now()->subDays($daysAgo)->setTime(11, 0), false];
            }
        }
        // General announcements from Max Health Care. Dates in the text are worked out from today.
        $christmas = Carbon::create(now()->year, 12, 25);
        if ($christmas->lt(now()->startOfDay())) {
            $christmas->addYear();
        }
        $newYear = Carbon::create($christmas->year + 1, 1, 1);
        $sunday = now()->next(Carbon::SUNDAY);
        $general = [
            [52, 'Welcome to the Max Health Care ordering portal', 'Browse the full catalogue, place orders any time and track every order from dispatch to delivery.', route('retailer.dashboard', [], false), 'bi-megaphone'],
            [42, 'GST rates updated', 'GST on products now follows the 0%, 5% and 18% slabs. The rate for each item is shown on its product page.', route('retailer.products.index', [], false), 'bi-receipt'],
            [33, 'Quick Order is here', 'Search by product, generic name or code and add items to your cart in seconds. Ideal for your weekly stock order.', route('retailer.quick-order', [], false), 'bi-lightning-charge'],
            [26, 'New delivery days for Jhargram and Bankura', 'Orders from Jhargram and Bankura are now delivered every Tuesday and Friday.', null, 'bi-truck'],
            [18, 'Keep your drug licence up to date', 'Licence-only medicines can be ordered only while your drug licence is verified and valid. Please share your renewed licence with us before it expires.', route('retailer.profile', [], false), 'bi-shield-check'],
            [11, 'Order cut-off time', 'Orders placed before 2 PM are processed the same day. Later orders are processed on the next working day.', null, 'bi-clock'],
            [1, 'Prices now shown on the portal', 'Wholesale rates and MRP are now shown on products, in your cart and at checkout. No payment is taken online.', route('retailer.products.index', [], false), 'bi-tag'],
            [1, 'Holiday schedule', 'We will be closed on '.$christmas->format('j F').' (Christmas) and '.$newYear->format('j F').' (New Year\'s Day). Orders placed on these days will be processed on the next working day.', null, 'bi-calendar-event'],
            [0, 'Planned maintenance', 'The portal will be unavailable on '.$sunday->format('l, j F').' from 11 PM to 1 AM for maintenance. Please place urgent orders before then.', null, 'bi-tools'],
        ];
        foreach ($general as $i => [$daysAgo, $title, $message, $url, $icon]) {
            $at = $daysAgo === 0 ? now()->subHours(3)->startOfMinute() : now()->subDays($daysAgo)->setTime(9 + $i % 3, 30);
            $announcements[] = [$title, $message, $url, $icon, $at, true];
        }
        foreach ($this->selectedRetailerAnnouncements($users) as $entry) {
            $announcements[] = $entry;
        }
        foreach ($this->townAnnouncements($users) as $entry) {
            $announcements[] = $entry;
        }

        // Earlier versions of this seeder sent the same announcements without a record behind them:
        // remove those copies (matched by title) so each appears once, linked to its record.
        $titles = array_unique(array_column($announcements, 0));
        DB::table('notifications')->where('type', AnnouncementNotification::class)->whereNull('data->announcement_id')
            ->whereIn('data->title', $titles)->delete();

        $active = $users->filter(fn ($u) => $u->is_active);
        foreach ($announcements as $entry) {
            [$title, $message, $url, $icon, $at, $byAdmin] = $entry;
            $targets = $entry[6] ?? null;   // retailer ids, for announcements to selected retailers
            $towns = $entry[7] ?? null;     // town names, for announcements to retailers in selected towns
            $at = $at->isFuture() ? now()->subHour() : $at;
            // Dated text changes from day to day: general ones are matched by title, automatic ones by title + link.
            $record = Announcement::where('title', $title)->when(! $byAdmin, fn ($q) => $q->where('url', $url))->first()
                ?? new Announcement([
                    'title' => $title,
                    'audience' => $towns ? 'city' : ($targets ? 'selected' : ($byAdmin ? 'all' : 'system')),
                    'audience_targets' => $towns ?? $targets,
                    'audience_detail' => $towns ? implode(', ', $towns) : null,
                ]);
            $isNew = ! $record->exists;
            if ($record->sent_at) {
                $at = $record->sent_at;   // already sent: keep it exactly as it went out (time and wording)
                $message = $record->message;
            } else {
                $record->forceFill([
                    'message' => $message, 'url' => $url, 'icon' => $icon,
                    'user_id' => $byAdmin ? $adminIds[0] : null, 'sent_at' => $at, 'created_at' => $at, 'updated_at' => $at,
                ])->save();
            }

            $notification = new AnnouncementNotification($title, $message, $url, $icon, $record->id);
            // Selected retailers: only those it was sent to (fixed once sent), never anyone added later.
            // Towns: the retailers there when it was first sent; later runs only refresh read states.
            $recipients = match ($record->audience) {
                'selected' => $active->filter(fn ($u) => in_array($u->retailer->id, array_map('intval', (array) $record->audience_targets), true)),
                'city' => $active->filter(fn ($u) => in_array($u->retailer->city, (array) $record->audience_targets, true)),
                default => $active,
            };
            foreach ($recipients as $user) {
                $delivery = $record->deliveries()->where('notifiable_id', $user->id)->where('notifiable_type', $user->getMorphClass())->first(['id', 'read_at', 'created_at']);
                $readAt = $this->announcementReadAt($user, $record->id, $at);
                if (! $delivery && $record->audience === 'city' && ! $isNew) {
                    continue;
                }
                if (! $delivery) {
                    $this->add($user, $notification, $at, $readAt);
                } elseif ($this->isSeededReadState($delivery, $user, $record->id) && $delivery->read_at !== $readAt?->toDateTimeString()) {
                    // Rows this seeder wrote earlier get the current read pattern; a real read (opened in the app) is kept.
                    DB::table('notifications')->where('id', $delivery->id)->update(['read_at' => $readAt]);
                    $this->readUpdated++;
                }
            }
            DB::table('announcements')->where('id', $record->id)->update(['recipients' => $record->deliveries()->count()]);
        }
    }

    /**
     * Admin side of scheduled announcements: some of the sent ones were scheduled ahead and went out
     * through the scheduler, so each administrator got a "Scheduled announcement sent" notification.
     * One was due for a town with no active retailer, so it was "not delivered".
     *
     * @param  \Illuminate\Support\Collection<int, User>  $admins
     */
    protected function seedScheduledSentAlerts(\Illuminate\Support\Collection $admins): void
    {
        // [title, scheduled how many hours before it went out]
        $scheduledAhead = [
            'New delivery days for Jhargram and Bankura' => 20,
            'Order cut-off time' => 42,
            'Morning delivery trial' => 6,
            'New delivery van for Tamluk and Haldia' => 26,
            'Holiday schedule' => 64,
            'Planned maintenance' => 15,
        ];
        foreach ($scheduledAhead as $title => $hoursAhead) {
            $a = Announcement::where('title', $title)->whereNotNull('sent_at')->where('audience', '!=', 'system')->first();
            if ($a && ! $a->scheduled_for) {
                $a->forceFill(['scheduled_for' => $a->sent_at, 'created_at' => $a->sent_at->copy()->subHours($hoursAhead)])->saveQuietly();
            }
        }

        // Due for Digha, whose only retailer account is inactive: went out to nobody.
        $title = 'Beach-season stock for Digha';
        if (! Announcement::where('title', $title)->exists()) {
            $at = now()->subDays(8)->setTime(10, 0);
            $a = new Announcement(['title' => $title, 'message' => 'Sunscreen, ORS drinks and prickly heat powder are in stock for the holiday rush in Digha. Order early for the weekend crowd.',
                'icon' => 'bi-stars', 'link' => 'none', 'audience' => 'city', 'audience_detail' => 'Digha', 'audience_targets' => ['Digha']]);
            $a->forceFill(['user_id' => $admins->first()->id, 'scheduled_for' => $at, 'sent_at' => $at, 'recipients' => 0,
                'created_at' => $at->copy()->subDays(2), 'updated_at' => $at])->save();
            $this->created++;
        }

        $sent = Announcement::whereNotNull('sent_at')->whereNotNull('scheduled_for')->where('scheduled_for', '<=', DB::raw('sent_at'))
            ->where('sent_at', '<=', now())->orderBy('sent_at')->get();
        foreach ($admins as $admin) {
            foreach ($sent as $a) {
                $at = $a->sent_at->copy()->addSeconds(20);
                $unattended = $a->recipients === 0 || $at->gt(now()->subDays(2));   // recent or failed ones still unread
                $this->add($admin, new ScheduledAnnouncementSentNotification($a), $at,
                    $unattended ? null : $at->copy()->addMinutes(45 + ($a->id * 37) % 240));
            }
        }
    }

    /**
     * Past announcements to retailers in selected towns: local delivery changes, a collection
     * counter, a sales visit, seasonal stock. Entries as [title, message, url, icon, sent at,
     * by admin, null, towns]. Towns without an active retailer are left out.
     */
    protected function townAnnouncements(\Illuminate\Support\Collection $users): array
    {
        $activeTowns = $users->filter(fn ($u) => $u->is_active)->map(fn ($u) => $u->retailer->city)->unique()->all();
        $at = fn (int $days, int $hour, int $minute = 0) => now()->subDays($days)->setTime($hour, $minute);
        $offers = route('retailer.offers', [], false);

        $entries = [
            ['Same-day delivery for Kharagpur and Midnapore', 'Orders placed before 12 noon are now delivered the same day in Kharagpur and Midnapore. Later orders arrive the next morning.',
                null, 'bi-truck', $at(45, 10, 30), true, null, ['Kharagpur', 'Midnapore']],
            ['Deliveries via a different route this week', 'Because of repair work on the main bridge road, deliveries to Ghatal and Tamluk will take a longer route this week and may arrive a few hours later than usual.',
                null, 'bi-truck', $at(30, 8, 45), true, null, ['Ghatal', 'Tamluk']],
            ['Winter stock for western towns', 'Winter has set in early in your area. Cough syrups, paracetamol and ORS are well stocked, with schemes on several of them.',
                $offers, 'bi-gift', $at(22, 11), true, null, ['Bankura', 'Purulia', 'Jhargram']],
            ['Saturday delivery added for Haldia and Contai', 'Orders from Haldia and Contai are now also delivered on Saturdays. Orders placed by Friday 2 PM qualify.',
                null, 'bi-calendar-event', $at(16, 15), true, null, ['Haldia', 'Contai']],
            ['Sales visit every second Thursday', 'Our sales representative will now visit stores in Bankura and Purulia every second Thursday to take orders, help with returns and share new schemes.',
                null, 'bi-megaphone', $at(10, 12, 15), true, null, ['Bankura', 'Purulia']],
            ['Collection counter open at the Kharagpur warehouse', 'You can now collect urgent orders from our Kharagpur warehouse counter between 10 AM and 6 PM. Mention your order number at the counter.',
                null, 'bi-shop', $at(4, 10), true, null, ['Kharagpur']],
            ['Year-end orders for Tamluk, Haldia and Contai', 'Please place your year-end orders by '.now()->addDays(7)->format('j F').' so they reach you before the New Year holiday.',
                route('retailer.quick-order', [], false), 'bi-clock', $at(1, 15, 30), true, null, ['Tamluk', 'Haldia', 'Contai']],
        ];

        $result = [];
        foreach ($entries as $e) {
            $e[7] = array_values(array_intersect($e[7], $activeTowns));
            if ($e[7]) {
                $result[] = $e;
            }
        }

        return $result;
    }

    /**
     * Past announcements sent to selected retailers, each chosen from the demo data for a reason:
     * regular customers, an unverified licence, earlier buyers of a product, stores near the
     * warehouse, licences due for renewal, one delivery route. Active retailers only.
     *
     * @return array<int, array> entries as [title, message, url, icon, sent at, by admin, retailer ids]
     */
    protected function selectedRetailerAnnouncements(\Illuminate\Support\Collection $users): array
    {
        $active = $users->filter(fn ($u) => $u->is_active)->map(fn ($u) => $u->retailer)->keyBy('id');
        $byCode = fn (array $codes) => $active->whereIn('retailer_code', $codes)->keys()->all();
        $at = fn (int $days, int $hour, int $minute = 0) => now()->subDays($days)->setTime($hour, $minute);
        $entries = [];

        // Most regular customers: by number of orders.
        $regulars = Order::whereIn('retailer_id', $active->keys())->whereNotIn('status', ['cancelled', 'rejected'])
            ->selectRaw('retailer_id, count(*) as n')->groupBy('retailer_id')->orderByDesc('n')->orderBy('retailer_id')->limit(3)->pluck('retailer_id')->all();
        $entries[] = ['Thank you for ordering with us', 'You are one of our most regular customers. Thank you! This month\'s schemes are already live: see the Offers page for extra free quantities.',
            route('retailer.offers', [], false), 'bi-gift', $at(38, 11), true, $regulars];

        // Stores whose licence is not yet verified.
        $unverified = $active->filter(fn ($r) => ! $r->license_verified)->keys()->all();
        $entries[] = ['Licence verification pending', 'We have not been able to verify your drug licence yet, so licence-only medicines cannot be ordered. Please share a clear copy of your drug licence with us.',
            route('retailer.profile', [], false), 'bi-shield-check', $at(20, 12), true, $unverified];

        // Stores near the Kharagpur warehouse, invited to a trial.
        $entries[] = ['Morning delivery trial', 'From Monday we are trying a morning delivery slot (before 11 AM) for a few stores near our Kharagpur warehouse. Orders placed by 7 PM the day before qualify.',
            null, 'bi-truck', $at(14, 17, 30), true, $byCode(['MHC-RET-0001', 'MHC-RET-0003', 'MHC-RET-0002'])];

        // Earlier buyers of a product that is running low.
        if ($product = Product::where('sku', 'DEMO-023')->first()) {
            $buyers = \App\Models\OrderItem::where('product_id', $product->id)->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.retailer_id', $active->keys())->distinct()->pluck('orders.retailer_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $entries[] = ['Limited stock: '.$product->name, "{$product->name} ({$product->pack_size}), which you have ordered before, is running low. Order soon if you need it this month.",
                route('retailer.products.show', $product, false), 'bi-clock', $at(9, 10, 15), true, $buyers];
        }

        // Licences expired or expiring within 30 days.
        $renewal = $active->filter(fn ($r) => $r->drug_license_expiry && $r->drug_license_expiry->lte(now()->addDays(30)))->keys()->all();
        $entries[] = ['Please renew your drug licence', 'Your drug licence has expired or expires within 30 days. Once it lapses, licence-only medicines are removed from your orders. Please send us your renewed licence.',
            route('retailer.profile', [], false), 'bi-shield-check', $at(6, 11, 45), true, $renewal];

        // One delivery route.
        $entries[] = ['New delivery van for Tamluk and Haldia', 'From this week your orders are delivered by our new Tamluk–Haldia route van. Delivery days stay the same.',
            null, 'bi-truck', $at(2, 16), true, $byCode(['MHC-RET-0004', 'MHC-RET-0005'])];

        return array_values(array_filter($entries, fn ($e) => ! empty($e[6])));
    }

    /**
     * Announcements waiting to go out: the scheduler sends each at its time unless it is edited or
     * cancelled first. Different audiences (everyone, towns, chosen retailers) and links. All times
     * are worked out from today so they are always in the future. Plus one cancelled example.
     */
    protected function seedScheduled(User $admin): void
    {
        $category = fn (string $name) => Category::where('name', $name)->value('id');
        $product = fn (string $sku) => Product::where('sku', $sku)->value('id');
        $codes = fn (array $list) => Retailer::whereIn('retailer_code', $list)->whereHas('user', fn ($q) => $q->where('is_active', true))->pluck('id')->all();
        $at = fn (int $days, int $hour, int $minute = 0) => now()->addDays($days)->setTime($hour, $minute);

        $planned = [];   // [title, message, icon, send at, audience, targets, link, link id]
        if (now()->month === 12) {
            $newYear = Carbon::create(now()->year + 1, 1, 1, 9, 0);
            $planned[] = ['Happy New Year from Max Health Care', 'Thank you for ordering with us this year. Wishing you and your team a healthy and prosperous '.$newYear->year.'.', 'bi-megaphone', $newYear, 'all', null, 'none', null];
        }
        $planned[] = ['Stock-taking day', 'Our warehouse is closed for stock-taking on '.now()->addDays(6)->format('l, j F').'. Orders placed that day will be dispatched the next working day.', 'bi-calendar-event', $at(4, 10), 'city', ['Kharagpur', 'Midnapore'], 'none', null];

        if ($scheme = ProductScheme::where('title', 'Protein Powder Launch Offer')->where('starts_at', '>', now())->first()) {
            $planned[] = ['Protein Powder launch offer starts today', 'Introductory scheme on Protein Powder Chocolate 500 g from today'.($scheme->ends_at ? ' until '.fmt_date($scheme->ends_at) : '').'. See the Offers page for details.', 'bi-gift', $scheme->starts_at->copy()->setTime(9, 30), 'all', null, 'offers', null];
        }
        $planned[] = ['Cough and cold syrups back in stock', 'Fresh stock of cough syrups and paediatric suspensions has arrived for the winter. Order early for your weekly needs.', 'bi-truck', $at(3, 9, 30), 'city', ['Bankura', 'Purulia', 'Jhargram'], 'category', $category('Syrup')];
        $planned[] = ['New delivery day for Haldia, Contai and Digha', 'From next week, orders from Haldia, Contai and Digha will be delivered every Wednesday and Saturday.', 'bi-truck', $at(3, 17), 'city', ['Haldia', 'Contai', 'Digha'], 'none', null];
        if ($ids = $codes(['MHC-RET-0004', 'MHC-RET-0008', 'MHC-RET-0010'])) {
            $planned[] = ['Time to restock?', 'We have not received an order from you in a while. Use Quick Order to place your weekly stock order in a couple of minutes.', 'bi-clock', $at(5, 11), 'selected', $ids, 'quick_order', null];
        }
        $expiring = Retailer::whereHas('user', fn ($q) => $q->where('is_active', true))->whereNotNull('drug_license_expiry')
            ->whereBetween('drug_license_expiry', [now()->subDays(30)->toDateString(), now()->addDays(60)->toDateString()])->pluck('id')->all();
        if ($expiring) {
            $planned[] = ['Drug licence renewal reminder', 'Our records show your drug licence has expired or is due for renewal soon. Licence-only medicines cannot be ordered without a valid licence. Please share your renewed licence with us.', 'bi-shield-check', $at(1, 11), 'selected', $expiring, 'profile', null];
        }
        $planned[] = ['ORS rates revised', 'Rates for ORS powder sachets are revised from '.now()->addDays(10)->format('j F').'. Orders placed before then are billed at the current rate.', 'bi-tag', $at(7, 10), 'all', null, 'category', $category('ORS Powder')];
        $republic = Carbon::create(now()->month === 12 ? now()->year + 1 : now()->year, 1, 26);
        if ($republic->copy()->subDays(2)->isFuture()) {
            $planned[] = ['Closed on Republic Day', 'We will be closed on '.$republic->format('l, j F').' for Republic Day. Orders placed that day will be processed on the next working day.', 'bi-calendar-event', $republic->copy()->subDays(2)->setTime(10, 0), 'all', null, 'none', null];
        }
        $planned[] = ['Summer care range now available', 'Sunscreen, prickly heat powder, ORS drinks and body sprays are now in stock for the summer season.', 'bi-stars', $at(75, 9, 30), 'all', null, 'product', $product('DEMO-034')];

        foreach ($planned as [$title, $message, $icon, $when, $audience, $targets, $link, $linkId]) {
            if (Announcement::where('title', $title)->exists() || ($link !== 'none' && in_array($link, ['category', 'product'], true) && ! $linkId)) {
                continue;
            }
            $url = match ($link) {
                'offers' => route('retailer.offers', [], false),
                'quick_order' => route('retailer.quick-order', [], false),
                'profile' => route('retailer.profile', [], false),
                'product' => route('retailer.products.show', $linkId, false),
                'category' => route('retailer.products.index', ['category' => $linkId], false),
                default => null,
            };
            $a = new Announcement(['title' => $title, 'message' => $message, 'icon' => $icon, 'url' => $url, 'link' => $link, 'link_id' => $linkId,
                'audience' => $audience, 'audience_detail' => $audience === 'city' ? implode(', ', $targets) : null, 'audience_targets' => $targets]);
            $a->forceFill(['user_id' => $admin->id, 'scheduled_for' => $when, 'created_at' => now()->subHours(2), 'updated_at' => now()->subHours(2)])->save();
            $this->created++;
        }

        // Cancelled before they went out, each for a reason an admin would have. Some were due in the
        // past, some were still ahead when cancelled. Times: [due, cancelled, created], relative to now.
        $trialStores = Retailer::whereIn('retailer_code', ['MHC-RET-0001', 'MHC-RET-0002', 'MHC-RET-0003'])->pluck('id')->all();
        $cancelled = [
            // Rates were held, so the notice was withdrawn.
            ['Antibiotic rates revised', 'Rates for antibiotic tablets and capsules are revised from next week. Orders placed before then are billed at the current rate.',
                'bi-tag', 'category', Category::where('name', 'Tablets')->value('id'), 'all', null, [now()->subDays(25)->setTime(10, 0), now()->subDays(26)->setTime(17, 20), now()->subDays(28)->setTime(12, 5)]],
            // Audit postponed; it became the "Stock-taking day" now scheduled.
            ['Warehouse closed for audit', 'Our Kharagpur warehouse is closed for an audit tomorrow. Orders placed that day will be dispatched the day after.',
                'bi-calendar-event', 'none', null, 'city', ['Kharagpur', 'Midnapore'], [now()->subDays(12)->setTime(9, 0), now()->subDays(13)->setTime(16, 40), now()->subDays(15)->setTime(11, 30)]],
            // Scheduled twice by mistake: "Holiday schedule" had already gone out.
            ['Christmas and New Year holidays', 'We are closed on 25 December and 1 January. Orders placed on these days will be processed on the next working day.',
                'bi-calendar-event', 'none', null, 'all', null, [now()->subDay()->setTime(18, 0), now()->subDay()->setTime(10, 50), now()->subDays(3)->setTime(15, 10)]],
            // Replaced by the launch-offer announcement scheduled for the day the scheme starts.
            ['Pre-book Protein Powder', 'Pre-book Protein Powder Chocolate 500 g now and get it in the first lot when it arrives.',
                'bi-stars', 'product', Product::where('sku', 'DEMO-038')->value('id'), 'all', null, [now()->addDays(3)->setTime(10, 0), now()->subDay()->setTime(12, 30), now()->subDays(4)->setTime(14, 0)]],
            // The morning delivery trial ended, so the extension notice was dropped.
            ['Morning delivery trial extended', 'Good news: the morning delivery slot continues for your store until the end of January.',
                'bi-truck', 'none', null, 'selected', $trialStores, [now()->addDays(5)->setTime(9, 0), now()->subHours(2)->startOfMinute(), now()->subDays(2)->setTime(18, 15)]],
            // Roads reopened before it went out.
            ['Delivery delay due to road repairs', 'Deliveries to Ghatal may be delayed by a day this week because of road repairs.',
                'bi-truck', 'none', null, 'city', ['Ghatal'], [$at(1, 8), now()->subHour()->startOfMinute(), now()->subDay()->startOfMinute()]],
        ];
        foreach ($cancelled as [$title, $message, $icon, $link, $linkId, $audience, $targets, [$due, $cancelledAt, $createdAt]]) {
            if (Announcement::where('title', $title)->exists() || ($audience === 'selected' && ! $targets) || (in_array($link, ['category', 'product'], true) && ! $linkId)) {
                continue;
            }
            $url = match ($link) {
                'product' => route('retailer.products.show', $linkId, false),
                'category' => route('retailer.products.index', ['category' => $linkId], false),
                default => null,
            };
            $a = new Announcement(['title' => $title, 'message' => $message, 'icon' => $icon, 'url' => $url, 'link' => $link, 'link_id' => $linkId,
                'audience' => $audience, 'audience_detail' => $audience === 'city' ? implode(', ', $targets) : null, 'audience_targets' => $targets]);
            $a->forceFill(['user_id' => $admin->id, 'scheduled_for' => $due, 'cancelled_at' => $cancelledAt, 'created_at' => $createdAt, 'updated_at' => $cancelledAt])->save();
            $this->created++;
        }
    }

    /**
     * Audit trail for the demo announcements, in the same form the application writes: sent by an
     * admin; scheduled, then sent by the scheduler (System); still scheduled, some edited; scheduled,
     * then cancelled. Marked with DEMO_AGENT. Automatic (new product / scheme) ones are not audited.
     */
    protected function seedAnnouncementAudit(User $admin): void
    {
        $summary = fn (Announcement $a) => ['title' => $a->title, 'audience' => $a->audienceLabel()];
        $tracked = fn (Announcement $a) => ['title' => $a->title, 'message' => $a->message, 'audience' => $a->audience, 'audience_detail' => $a->audience_detail, 'scheduled_for' => $a->scheduled_for?->toJSON()];

        foreach (Announcement::where('audience', '!=', 'system')->orderBy('created_at')->get() as $a) {
            $by = $a->user_id ?? $admin->id;
            if ($a->scheduled_for) {
                $this->audit($by, 'announcement_scheduled', $a, null, $summary($a) + ['scheduled_for' => $a->scheduled_for->toDateTimeString()], $a->created_at);
            }
            if ($a->sent_at) {
                $scheduled = $a->scheduled_for !== null;
                $this->audit($scheduled ? null : $by, 'announcement_sent', $a, null,
                    $summary($a) + ['recipients' => $a->recipients] + ($scheduled ? ['trigger' => 'scheduled'] : []), $a->sent_at);
            }
            if ($a->cancelled_at) {
                $this->audit($by, 'announcement_cancelled', $a, null, ['title' => $a->title], $a->cancelled_at);
            }
        }

        // Edits made to announcements still waiting: [title, what it was before, hours after scheduling]
        $edits = [
            ['Stock-taking day', ['audience_detail' => 'Kharagpur'], 1],
            ['Happy New Year from Max Health Care', ['scheduled_for' => fn ($a) => $a->scheduled_for->copy()->setTime(0, 0)->toJSON()], 1.5],
            ['ORS rates revised', ['title' => 'ORS price revision'], 0.5],
        ];
        foreach ($edits as [$title, $before, $hours]) {
            $a = Announcement::scheduled()->where('title', $title)->first();
            if (! $a) {
                continue;
            }
            $new = $tracked($a);
            $old = array_merge($new, array_map(fn ($v) => is_callable($v) ? $v($a) : $v, $before));
            $this->audit($a->user_id ?? $admin->id, 'announcement_updated', $a, $old, $new, $a->created_at->copy()->addMinutes((int) ($hours * 60)));
        }
    }

    protected function audit(?int $userId, string $action, Announcement $a, ?array $old, ?array $new, Carbon $at): void
    {
        if ($at->isFuture() || AuditLog::where('module', 'announcements')->where('action', $action)->where('record_id', $a->id)->where('created_at', $at)->exists()) {
            return;
        }
        (new AuditLog)->forceFill([
            'user_id' => $userId, 'action' => $action, 'module' => 'announcements', 'record_id' => $a->id,
            'old_values' => $old, 'new_values' => $new, 'ip_address' => '127.0.0.1', 'user_agent' => self::DEMO_AGENT, 'created_at' => $at,
        ])->save();
        $this->audited++;
    }

    /**
     * When a retailer read an announcement, or null if not (yet). Each retailer has a reading habit:
     * quick readers open nearly everything within hours, rare readers under half and days late.
     * Deterministic per retailer and announcement; reads at night move to the next morning.
     */
    protected function announcementReadAt(User $user, int $announcementId, Carbon $sentAt): ?Carbon
    {
        // [chance of reading, earliest, latest (hours after sending)]
        $habits = [
            'quick' => [0.96, 0.3, 8],
            'regular' => [0.8, 2, 36],
            'rare' => [0.45, 12, 120],
        ];
        $habit = match ($user->retailer?->retailer_code) {
            'MHC-RET-0001', 'MHC-RET-0002', 'MHC-RET-0005', 'MHC-RET-0007' => 'quick',
            'MHC-RET-0004', 'MHC-RET-0008', 'MHC-RET-0010' => 'rare',
            default => 'regular',
        };
        [$chance, $min, $max] = $habits[$habit];
        $roll = fn (string $salt) => (crc32("{$user->id}-{$announcementId}-{$salt}") % 10000) / 10000;

        if ($roll('read') >= $chance) {
            return null;
        }
        // Skewed towards the early end: most people read soon after it arrives, a few much later.
        $readAt = $sentAt->copy()->addMinutes((int) round(60 * ($min + ($max - $min) * $roll('delay') ** 2)));
        if ($readAt->hour >= 22 || $readAt->hour < 7) {
            $readAt = ($readAt->hour >= 22 ? $readAt->copy()->addDay() : $readAt->copy())->setTime(8, 0)->addMinutes((int) (150 * $roll('morning')));
        }

        return $readAt->isPast() ? $readAt->startOfMinute() : null;
    }

    /** Unread, or read at a time this seeder would have set (now or in an earlier version): safe to rewrite. */
    protected function isSeededReadState(object $delivery, User $user, int $announcementId): bool
    {
        if ($delivery->read_at === null) {
            return true;
        }
        $created = Carbon::parse($delivery->created_at);
        $seeded = [
            $created->copy()->addHours(5 + $user->id % 20)->toDateTimeString(),   // earlier version
            $this->announcementReadAt($user, $announcementId, $created)?->toDateTimeString(),
        ];

        return in_array(Carbon::parse($delivery->read_at)->toDateTimeString(), $seeded, true);
    }

    protected function hasAnyFor(User $user, string $url): bool
    {
        return DB::table('notifications')->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id)
            ->where('data', 'like', '%'.str_replace('/', '\\\\/', $url).'"%')->exists();
    }

    protected function add(User $user, AppNotification $notification, Carbon $at, ?Carbon $readAt): void
    {
        $data = json_encode($notification->toArray($user));
        $exists = DB::table('notifications')->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id)
            ->where('type', get_class($notification))->where('data', $data)->exists();
        if ($exists) {
            return;
        }
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => get_class($notification),
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => $data,
            'read_at' => $readAt && $readAt->isPast() ? $readAt : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
        $this->created++;
    }
}
