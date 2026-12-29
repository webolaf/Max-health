<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Retailer;
use App\Services\AnnouncementService;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(protected AnnouncementService $announcements, protected AuditLogger $audit) {}

    public function index(Request $request): View
    {
        // Sent and cancelled announcements, newest first. Scheduled ones are listed separately above.
        $query = Announcement::with('sender')->where(fn ($q) => $q->whereNotNull('sent_at')->orWhereNotNull('cancelled_at'))
            ->orderByRaw('coalesce(sent_at, cancelled_at) desc')->latest('id');
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('message', 'like', "%{$search}%"));
        }
        if ($request->query('type') === 'manual') {
            $query->where('audience', '!=', 'system');
        } elseif ($request->query('type') === 'automatic') {
            $query->where('audience', 'system');
        }
        $announcements = $query->paginate(20)->withQueryString();
        $read = $announcements->getCollection()->mapWithKeys(fn ($a) => [$a->id => $a->deliveries()->whereNotNull('read_at')->count()]);

        return view('admin.announcements.index', [
            'announcements' => $announcements,
            'read' => $read,
            'scheduled' => Announcement::scheduled()->with('sender')->orderBy('scheduled_for')->get(),
            'schedulerRunning' => $this->announcements->schedulerRunning(),
        ]);
    }

    public function create(Request $request): View
    {
        $copy = $request->query('copy') ? Announcement::find($request->query('copy')) : null;

        return view('admin.announcements.create', $this->formData() + ['copy' => $copy, 'announcement' => null]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $announcement = $this->fill(new Announcement, $data);
        if (! $this->announcements->recipientsFor($announcement)->exists()) {
            return back()->withInput()->with('error', 'No active retailers match the chosen audience. Nothing was sent.');
        }

        if ($data['send_mode'] === 'later') {
            $at = Carbon::parse($data['scheduled_for']);
            $this->announcements->schedule($announcement, $at, $request->user());
            $this->audit->log('announcement_scheduled', 'announcements', $announcement->id, null, [
                'title' => $announcement->title, 'audience' => $announcement->audienceLabel(), 'scheduled_for' => $at->toDateTimeString(),
            ]);

            return redirect()->route('admin.announcements.show', $announcement)->with('success', 'Announcement scheduled for '.fmt_datetime($at).'.');
        }

        $count = $this->announcements->send($announcement, $request->user());
        $this->audit->log('announcement_sent', 'announcements', $announcement->id, null, [
            'title' => $announcement->title, 'audience' => $announcement->audienceLabel(), 'recipients' => $count,
        ]);

        return redirect()->route('admin.announcements.show', $announcement)->with('success', "Announcement sent to {$count} retailer(s).");
    }

    public function show(Announcement $announcement): View
    {
        $deliveries = $announcement->deliveries()
            ->join('users', 'users.id', '=', 'notifications.notifiable_id')
            ->join('retailers', 'retailers.user_id', '=', 'users.id')
            ->orderByRaw('notifications.read_at is null desc')->orderBy('retailers.store_name')
            ->select('retailers.id as retailer_id', 'retailers.store_name', 'retailers.retailer_code', 'retailers.city', 'notifications.read_at')
            ->paginate(50);

        return view('admin.announcements.show', [
            'announcement' => $announcement->load('sender'),
            'deliveries' => $deliveries,
            'readCount' => $announcement->deliveries()->whereNotNull('read_at')->count(),
            'matching' => $announcement->isScheduled() ? $this->announcements->recipientsFor($announcement)->count() : null,
            'schedulerRunning' => $this->announcements->schedulerRunning(),
        ]);
    }

    public function edit(Announcement $announcement): View|RedirectResponse
    {
        if (! $announcement->isScheduled()) {
            return redirect()->route('admin.announcements.show', $announcement)->with('error', 'Only scheduled announcements can be edited.');
        }

        return view('admin.announcements.create', $this->formData() + ['copy' => null, 'announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validated();

        // Locked so the scheduler cannot send the old text while this edit is being saved.
        $result = DB::transaction(function () use ($announcement, $data, $request) {
            $locked = Announcement::whereKey($announcement->id)->lockForUpdate()->first();
            if (! $locked?->isScheduled()) {
                return 'gone';
            }
            $old = $locked->only(['title', 'message', 'audience', 'audience_detail', 'scheduled_for']);
            $this->fill($locked, $data);
            if (! $this->announcements->recipientsFor($locked)->exists()) {
                return 'empty';
            }
            if ($data['send_mode'] === 'later') {
                $this->announcements->schedule($locked, Carbon::parse($data['scheduled_for']), $request->user());
            } else {
                $locked->user_id = $request->user()->id;
                $locked->save();
            }
            $this->audit->log('announcement_updated', 'announcements', $locked->id, $old, $locked->only(['title', 'message', 'audience', 'audience_detail', 'scheduled_for']));

            return 'saved';
        });

        if ($result === 'gone') {
            return redirect()->route('admin.announcements.show', $announcement)->with('error', 'This announcement has already been sent or cancelled, so it was not changed.');
        }
        if ($result === 'empty') {
            return back()->withInput()->with('error', 'No active retailers match the chosen audience. Nothing was changed.');
        }
        if ($data['send_mode'] === 'now') {
            return $this->sendNow($announcement->fresh());
        }

        return redirect()->route('admin.announcements.show', $announcement)
            ->with('success', 'Scheduled announcement updated. It will be sent on '.fmt_datetime($announcement->fresh()->scheduled_for).'.');
    }

    public function sendNow(Announcement $announcement): RedirectResponse
    {
        $count = $announcement->isScheduled() ? $this->announcements->deliver($announcement) : null;
        if ($count === null) {
            return redirect()->route('admin.announcements.show', $announcement)->with('error', 'This announcement has already been sent or cancelled.');
        }
        $this->audit->log('announcement_sent', 'announcements', $announcement->id, null, [
            'title' => $announcement->title, 'audience' => $announcement->audienceLabel(), 'recipients' => $count, 'early' => true,
        ]);

        return redirect()->route('admin.announcements.show', $announcement)->with('success', "Announcement sent to {$count} retailer(s).");
    }

    public function cancel(Announcement $announcement): RedirectResponse
    {
        $cancelled = Announcement::whereKey($announcement->id)->whereNull('sent_at')->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
        if (! $cancelled) {
            return redirect()->route('admin.announcements.show', $announcement)->with('error', 'This announcement has already been sent or cancelled.');
        }
        $this->audit->log('announcement_cancelled', 'announcements', $announcement->id, null, ['title' => $announcement->title]);

        return redirect()->route('admin.announcements.index')->with('success', 'Scheduled announcement cancelled. It will not be sent.');
    }

    /** Lists the form needs: active retailers, their towns, and link targets. */
    protected function formData(): array
    {
        $retailers = Retailer::whereHas('user', fn ($q) => $q->where('is_active', true))->orderBy('store_name')->get(['id', 'store_name', 'retailer_code', 'city']);

        return [
            'retailers' => $retailers,
            'cities' => $retailers->pluck('city')->filter()->unique()->sort()->values(),
            'companies' => Company::active()->ordered()->get(['id', 'name']),
            'categories' => Category::active()->ordered()->get(['id', 'name']),
            'products' => Product::visibleToRetailers()->orderBy('name')->get(['products.id', 'products.name', 'products.pack_size']),
            'schedulerRunning' => $this->announcements->schedulerRunning(),
        ];
    }

    protected function fill(Announcement $announcement, array $data): Announcement
    {
        $cities = $data['audience'] === 'city' ? array_values(array_unique($data['cities'])) : null;
        $ids = $data['audience'] === 'selected' ? array_values(array_unique(array_map('intval', $data['retailer_ids']))) : null;
        $linkId = in_array($data['link'], ['product', 'company', 'category'], true) ? (int) $data['link_id'] : null;

        return $announcement->fill([
            'title' => $data['title'],
            'message' => $data['message'],
            'icon' => $data['icon'],
            'link' => $data['link'],
            'link_id' => $linkId,
            'url' => $this->url($data['link'], $linkId),
            'audience' => $data['audience'],
            'audience_detail' => $cities ? implode(', ', $cities) : null,
            'audience_targets' => $cities ?? $ids,
        ]);
    }

    /** Builds the link from internal named routes only, so announcements can never point off-site. */
    protected function url(string $link, ?int $id): ?string
    {
        return match ($link) {
            'offers' => route('retailer.offers', [], false),
            'quick_order' => route('retailer.quick-order', [], false),
            'products' => route('retailer.products.index', [], false),
            'product' => route('retailer.products.show', $id, false),
            'company' => route('retailer.products.index', ['company' => $id], false),
            'category' => route('retailer.products.index', ['category' => $id], false),
            'profile' => route('retailer.profile', [], false),
            default => null,
        };
    }
}
