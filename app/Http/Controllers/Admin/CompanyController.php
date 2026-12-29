<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use App\Services\AuditLogger;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function __construct(protected AuditLogger $audit, protected FileUploadService $files) {}

    public function index(Request $request): View
    {
        $query = Company::query()->withCount(['products' => fn ($q) => $q->withoutTrashed()]);
        if ($search = trim((string) $request->query('search'))) {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like));
        }
        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->query('status') === 'active');
        }

        return view('admin.companies.index', ['companies' => $query->ordered()->paginate(25)->withQueryString()]);
    }

    public function create(): View
    {
        return view('admin.companies.form', ['company' => new Company(['display_order' => (Company::max('display_order') ?? 0) + 1])]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $company = new Company($request->safe()->only(['name', 'code', 'description']));
        $company->display_order = (int) $request->input('display_order', 0);
        $company->slug = $this->uniqueSlug($request->input('name'));
        $company->is_active = $request->boolean('is_active', true);
        if ($request->hasFile('logo')) {
            $company->logo = $this->files->storePublicImage($request->file('logo'), 'companies');
        }
        $company->save();
        $this->audit->log('company_created', 'companies', $company->id, null, $company->only(['name', 'code']));

        return redirect()->route('admin.companies.index')->with('success', "{$company->name} added.");
    }

    public function show(Company $company): RedirectResponse
    {
        return redirect()->route('admin.products.index', ['company' => $company->id]);
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.form', compact('company'));
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $original = $company->getAttributes();
        $company->fill($request->safe()->only(['name', 'code', 'description']));
        $company->display_order = (int) $request->input('display_order', 0);
        $company->is_active = $request->boolean('is_active');
        if ($company->isDirty('name')) {
            $company->slug = $this->uniqueSlug($company->name, $company->id);
        }
        if ($request->boolean('remove_logo') || $request->hasFile('logo')) {
            $this->files->delete($company->logo);
            $company->logo = $request->hasFile('logo') ? $this->files->storePublicImage($request->file('logo'), 'companies') : null;
        }
        $company->save();
        $this->audit->logChanges('company_updated', 'companies', $company, $original);

        return redirect()->route('admin.companies.index')->with('success', "{$company->name} updated.");
    }

    public function toggleStatus(Company $company): RedirectResponse
    {
        $company->is_active = ! $company->is_active;
        $company->save();
        $this->audit->log('company_status', 'companies', $company->id, null, ['is_active' => $company->is_active]);

        return back()->with('success', "{$company->name} is now ".($company->is_active ? 'active.' : 'inactive. Its products are hidden from retailers.'));
    }

    public function destroy(Company $company): RedirectResponse
    {
        if ($company->hasHistory()) {
            return back()->with('error', "{$company->name} has products or order history and cannot be deleted. Deactivate it instead.");
        }
        $this->files->delete($company->logo);
        $company->forceDelete();
        $this->audit->log('company_deleted', 'companies', $company->id, ['name' => $company->name]);

        return redirect()->route('admin.companies.index')->with('success', 'Company deleted.');
    }

    protected function uniqueSlug(string $name, ?int $ignore = null): string
    {
        $base = Str::slug($name) ?: 'company';
        $slug = $base;
        $i = 2;
        while (Company::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
