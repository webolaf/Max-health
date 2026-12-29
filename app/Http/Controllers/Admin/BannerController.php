<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BannerRequest;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(protected AuditLogger $audit, protected FileUploadService $files) {}

    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::orderBy('display_order')->latest()->paginate(20)]);
    }

    public function create(): View
    {
        return $this->form(new Banner(['link_type' => 'none', 'display_order' => (Banner::max('display_order') ?? 0) + 1]));
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $banner = new Banner($request->safe()->only(['title', 'description', 'link_type', 'starts_at', 'ends_at']));
        $this->fillCommon($request, $banner);
        $banner->desktop_image = $this->files->storePublicImage($request->file('desktop_image'), 'banners');
        if ($request->hasFile('mobile_image')) {
            $banner->mobile_image = $this->files->storePublicImage($request->file('mobile_image'), 'banners');
        }
        $banner->save();
        $this->audit->log('banner_created', 'banners', $banner->id, null, ['title' => $banner->title]);

        return redirect()->route('admin.banners.index')->with('success', 'Banner added.');
    }

    public function edit(Banner $banner): View
    {
        return $this->form($banner);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $original = $banner->getAttributes();
        $banner->fill($request->safe()->only(['title', 'description', 'link_type', 'starts_at', 'ends_at']));
        $this->fillCommon($request, $banner);
        foreach (['desktop_image', 'mobile_image'] as $field) {
            if ($request->hasFile($field)) {
                $this->files->delete($banner->{$field});
                $banner->{$field} = $this->files->storePublicImage($request->file($field), 'banners');
            }
        }
        if ($request->boolean('remove_mobile_image') && ! $request->hasFile('mobile_image')) {
            $this->files->delete($banner->mobile_image);
            $banner->mobile_image = null;
        }
        $banner->save();
        $this->audit->logChanges('banner_updated', 'banners', $banner, $original);

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated.');
    }

    public function toggleStatus(Banner $banner): RedirectResponse
    {
        $banner->is_active = ! $banner->is_active;
        $banner->save();

        return back()->with('success', 'Banner '.($banner->is_active ? 'enabled.' : 'disabled.'));
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->files->delete($banner->desktop_image);
        $this->files->delete($banner->mobile_image);
        $banner->delete();
        $this->audit->log('banner_deleted', 'banners', $banner->id, ['title' => $banner->title]);

        return redirect()->route('admin.banners.index')->with('success', 'Banner deleted.');
    }

    protected function fillCommon(BannerRequest $request, Banner $banner): void
    {
        $banner->link_id = in_array($banner->link_type, ['company', 'product', 'category'], true) ? (int) $request->input('link_id') : null;
        $banner->display_order = (int) $request->input('display_order', 0);
        $banner->is_active = $request->boolean('is_active');
    }

    protected function form(Banner $banner): View
    {
        return view('admin.banners.form', [
            'banner' => $banner,
            'companies' => Company::active()->ordered()->get(['id', 'name']),
            'categories' => Category::active()->ordered()->get(['id', 'name']),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'pack_size']),
        ]);
    }
}
