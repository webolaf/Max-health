<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\RetailerRequest;
use App\Models\Retailer;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RetailerController extends Controller
{
    public function __construct(protected AuditLogger $audit, protected FileUploadService $files) {}

    public function index(Request $request): View
    {
        $retailers = $this->filtered($request)->withCount('orders')->paginate(20)->withQueryString();

        return view('admin.retailers.index', [
            'retailers' => $retailers,
            'cities' => Retailer::query()->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    public function create(): View
    {
        return view('admin.retailers.form', ['retailer' => new Retailer(['state' => 'West Bengal']), 'nextCode' => $this->nextCode()]);
    }

    public function store(RetailerRequest $request): RedirectResponse
    {
        $retailer = DB::transaction(function () use ($request) {
            $user = new User(['name' => $request->input('owner_name'), 'username' => $request->input('username'), 'email' => $request->input('email')]);
            $user->forceFill([
                'password' => Hash::make($request->input('temporary_password')),
                'role' => User::ROLE_RETAILER,
                'is_active' => $request->boolean('is_active', true),
                'must_change_password' => true,
            ])->save();

            $retailer = new Retailer($request->safe()->only((new Retailer())->getFillable()));
            $retailer->user_id = $user->id;
            $retailer->retailer_code = $this->nextCode(lock: true);
            $this->storeDocuments($request, $retailer);
            $retailer->save();

            return $retailer;
        });

        $this->audit->log('retailer_created', 'retailers', $retailer->id, null, $retailer->only(['retailer_code', 'store_name', 'owner_name', 'mobile', 'city']) + ['username' => $retailer->user->username]);

        return redirect()->route('admin.retailers.show', $retailer)
            ->with('success', "Retailer {$retailer->retailer_code} created. Share the username and temporary password securely; the retailer must change it at first login.");
    }

    public function show(Retailer $retailer): View
    {
        $retailer->load('user', 'verifiedBy');

        return view('admin.retailers.show', [
            'retailer' => $retailer,
            'orders' => $retailer->orders()->latest('order_date')->paginate(10),
            'stats' => $retailer->orders()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'logins' => \App\Models\LoginLog::where('user_id', $retailer->user_id)->latest('created_at')->limit(10)->get(),
        ]);
    }

    public function edit(Retailer $retailer): View
    {
        return view('admin.retailers.form', ['retailer' => $retailer->load('user'), 'nextCode' => $retailer->retailer_code]);
    }

    public function update(RetailerRequest $request, Retailer $retailer): RedirectResponse
    {
        $original = $retailer->getAttributes() + ['username' => $retailer->user->username, 'is_active' => $retailer->user->is_active];

        DB::transaction(function () use ($request, $retailer) {
            $licenceChanged = $retailer->drug_license_1 !== $request->input('drug_license_1')
                || $retailer->drug_license_2 !== $request->input('drug_license_2')
                || optional($retailer->drug_license_expiry)->toDateString() !== $request->input('drug_license_expiry');

            $retailer->fill($request->safe()->only($retailer->getFillable()));
            $this->storeDocuments($request, $retailer);
            if ($licenceChanged || $request->hasFile('drug_license_document')) {
                // Changed licence details must be verified again before restricted products can be ordered.
                $retailer->forceFill(['license_verified' => false, 'license_verified_at' => null, 'license_verified_by' => null]);
            }
            $retailer->save();

            $user = $retailer->user;
            $user->fill(['name' => $request->input('owner_name'), 'username' => $request->input('username'), 'email' => $request->input('email')]);
            $wasActive = $user->is_active;
            $user->is_active = $request->boolean('is_active');
            $user->save();
            if ($wasActive && ! $user->is_active) {
                $this->killSessions($user);
            }
        });

        $new = $retailer->fresh()->getAttributes() + ['username' => $retailer->user->username, 'is_active' => $retailer->user->is_active];
        $changed = array_keys(array_diff_assoc(array_map('strval', array_filter($new, 'is_scalar')), array_map('strval', array_filter($original, 'is_scalar'))));
        $changed = array_diff($changed, ['updated_at']);
        if ($changed) {
            $this->audit->log('retailer_updated', 'retailers', $retailer->id, array_intersect_key($original, array_flip($changed)), array_intersect_key($new, array_flip($changed)));
        }

        return redirect()->route('admin.retailers.show', $retailer)->with('success', 'Retailer details updated.');
    }

    public function toggleStatus(Retailer $retailer): RedirectResponse
    {
        $user = $retailer->user;
        $user->is_active = ! $user->is_active;
        $user->save();
        if (! $user->is_active) {
            $this->killSessions($user);
        }
        $this->audit->log($user->is_active ? 'retailer_activated' : 'retailer_deactivated', 'retailers', $retailer->id, ['is_active' => ! $user->is_active], ['is_active' => $user->is_active]);

        return back()->with('success', "{$retailer->store_name} has been ".($user->is_active ? 'activated.' : 'deactivated and signed out of all sessions.'));
    }

    public function resetPassword(Request $request, Retailer $retailer): RedirectResponse
    {
        $request->validate(['temporary_password' => ['required', 'string', Password::defaults()]]);
        $user = $retailer->user;
        $user->forceFill([
            'password' => Hash::make($request->input('temporary_password')),
            'must_change_password' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
        $this->killSessions($user);
        $this->audit->log('password_reset', 'retailers', $retailer->id, null, ['username' => $user->username]);

        return back()->with('success', 'Temporary password set. The retailer must change it at next login.');
    }

    public function verifyLicense(Request $request, Retailer $retailer): RedirectResponse
    {
        $request->validate(['verified' => ['required', 'boolean']]);
        $verify = $request->boolean('verified');
        if ($verify && (blank($retailer->drug_license_1) || ! $retailer->drug_license_expiry || $retailer->drug_license_expiry->isPast())) {
            return back()->with('error', 'A licence number and a future expiry date are required before verification.');
        }
        $retailer->forceFill([
            'license_verified' => $verify,
            'license_verified_at' => $verify ? now() : null,
            'license_verified_by' => $verify ? $request->user()->id : null,
        ])->save();
        $this->audit->log($verify ? 'license_verified' : 'license_unverified', 'retailers', $retailer->id, null, ['license_verified' => $verify]);

        return back()->with('success', $verify ? 'Drug licence marked as verified.' : 'Drug licence verification removed.');
    }

    /** Sensitive documents are streamed from the private disk only to the admin. */
    public function document(Retailer $retailer, string $type): StreamedResponse
    {
        $path = $type === 'drug-license' ? $retailer->drug_license_document : $retailer->gst_certificate;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $retailer->retailer_code.'-'.$type.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Retailers with order history are archived (soft-deleted), never removed. */
    public function archive(Retailer $retailer): RedirectResponse
    {
        DB::transaction(function () use ($retailer) {
            $retailer->user->forceFill(['is_active' => false])->save();
            $this->killSessions($retailer->user);
            $retailer->delete();
        });
        $this->audit->log('retailer_archived', 'retailers', $retailer->id);

        return redirect()->route('admin.retailers.index')->with('success', "{$retailer->store_name} has been archived. Order history is preserved.");
    }

    public function export(Request $request): BinaryFileResponse
    {
        $rows = $this->filtered($request)->withCount('orders')->get()->map(fn (Retailer $r) => [
            $r->retailer_code, $r->store_name, $r->owner_name, $r->contact_person, $r->mobile, $r->alternate_mobile, $r->email,
            $r->gst_number, $r->drug_license_1, $r->drug_license_2, fmt_date($r->drug_license_expiry), ucfirst($r->licenseStatus()),
            $r->address, $r->city, $r->district, $r->state, $r->pincode, $r->user->username,
            $r->user->is_active ? 'Active' : 'Inactive', $r->orders_count, fmt_date($r->created_at),
        ])->all();

        return Excel::download(new ArrayExport([
            'Retailer ID', 'Medical Store', 'Owner', 'Contact Person', 'Mobile', 'Alt. Mobile', 'Email', 'GSTIN',
            'Drug Licence 1', 'Drug Licence 2', 'Licence Expiry', 'Licence Status', 'Address', 'City', 'District', 'State',
            'PIN', 'Username', 'Status', 'Orders', 'Created',
        ], $rows, 'Retailers'), 'retailers-'.now()->format('Ymd-His').'.xlsx');
    }

    protected function filtered(Request $request)
    {
        $query = Retailer::query()->with('user');
        if ($search = trim((string) $request->query('search'))) {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('store_name', 'like', $like)->orWhere('retailer_code', 'like', $like)
                ->orWhere('owner_name', 'like', $like)->orWhere('mobile', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', $like)));
        }
        if ($city = $request->query('city')) {
            $query->where('city', $city);
        }
        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->whereHas('user', fn ($u) => $u->where('is_active', $request->query('status') === 'active'));
        }
        if ($license = $request->query('license')) {
            $reminder = (int) setting('license_reminder_days', 60);
            match ($license) {
                'unverified' => $query->where('license_verified', false),
                'expired' => $query->where(fn ($q) => $q->whereNull('drug_license_expiry')->orWhere('drug_license_expiry', '<', now()->toDateString())),
                'expiring' => $query->whereBetween('drug_license_expiry', [now()->toDateString(), now()->addDays($reminder)->toDateString()]),
                default => null,
            };
        }
        if ($request->query('archived') === '1') {
            $query->onlyTrashed();
        }

        return $query->orderByDesc('id');
    }

    protected function nextCode(bool $lock = false): string
    {
        $query = Retailer::withTrashed()->orderByDesc('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $last = $query->value('retailer_code');
        $number = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

        return sprintf('MHC-RET-%04d', $number);
    }

    protected function storeDocuments(RetailerRequest $request, Retailer $retailer): void
    {
        foreach (['drug_license_document' => 'documents/licenses', 'gst_certificate' => 'documents/gst'] as $field => $folder) {
            if ($request->hasFile($field)) {
                $this->files->delete($retailer->{$field}, 'local');
                $retailer->{$field} = $this->files->storePrivateDocument($request->file($field), $folder);
            }
        }
    }

    protected function killSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->forceFill(['remember_token' => null])->save();
    }
}
