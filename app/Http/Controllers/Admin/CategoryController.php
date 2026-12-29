<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\AuditLogger;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(protected AuditLogger $audit, protected FileUploadService $files) {}

    public function index(Request $request): View
    {
        $query = Category::query()->withCount(['products' => fn ($q) => $q->withoutTrashed()]);
        if ($search = trim((string) $request->query('search'))) {
            $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%');
        }
        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->query('status') === 'active');
        }

        return view('admin.categories.index', ['categories' => $query->ordered()->paginate(40)->withQueryString()]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['display_order' => (Category::max('display_order') ?? 0) + 1, 'icon' => 'bi-capsule'])]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = new Category($request->safe()->only(['name', 'icon', 'description']));
        $category->display_order = (int) $request->input('display_order', 0);
        $category->slug = $this->uniqueSlug($category->name);
        $category->is_active = $request->boolean('is_active', true);
        if ($request->hasFile('image')) {
            $category->image = $this->files->storePublicImage($request->file('image'), 'categories');
        }
        $category->save();
        $this->audit->log('category_created', 'categories', $category->id, null, ['name' => $category->name]);

        return redirect()->route('admin.categories.index')->with('success', "{$category->name} added.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $original = $category->getAttributes();
        $category->fill($request->safe()->only(['name', 'icon', 'description']));
        $category->display_order = (int) $request->input('display_order', 0);
        $category->is_active = $request->boolean('is_active');
        if ($category->isDirty('name')) {
            $category->slug = $this->uniqueSlug($category->name, $category->id);
        }
        if ($request->boolean('remove_image') || $request->hasFile('image')) {
            $this->files->delete($category->image);
            $category->image = $request->hasFile('image') ? $this->files->storePublicImage($request->file('image'), 'categories') : null;
        }
        $category->save();
        $this->audit->logChanges('category_updated', 'categories', $category, $original);

        return redirect()->route('admin.categories.index')->with('success', "{$category->name} updated.");
    }

    public function toggleStatus(Category $category): RedirectResponse
    {
        $category->is_active = ! $category->is_active;
        $category->save();
        $this->audit->log('category_status', 'categories', $category->id, null, ['is_active' => $category->is_active]);

        return back()->with('success', "{$category->name} is now ".($category->is_active ? 'active.' : 'inactive.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->hasHistory()) {
            return back()->with('error', "{$category->name} has products or order history and cannot be deleted. Deactivate it instead.");
        }
        $this->files->delete($category->image);
        $category->forceDelete();
        $this->audit->log('category_deleted', 'categories', $category->id, ['name' => $category->name]);

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    protected function uniqueSlug(string $name, ?int $ignore = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (Category::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
