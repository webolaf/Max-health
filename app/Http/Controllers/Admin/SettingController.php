<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\FileUploadService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    public function __construct(protected SettingsService $settings, protected AuditLogger $audit, protected FileUploadService $files) {}

    public function edit(): View
    {
        return view('admin.settings.edit', ['values' => $this->settings->all(), 'tab' => request('tab', 'company')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $image = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:'.config('mhc.uploads.image_max_kb')];
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_short_name' => ['required', 'string', 'max:100'],
            'business_type' => ['required', 'string', 'max:255'],
            'company_address' => ['required', 'string', 'max:500'],
            'company_mobile_1' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'company_mobile_2' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'company_email' => ['required', 'email:rfc', 'max:255'],
            'company_gstin' => ['required', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z][A-Z\d]Z[A-Z\d]$/'],
            'company_pan' => ['required', 'regex:/^[A-Z]{5}\d{4}[A-Z]$/'],
            'company_state' => ['required', 'string', 'max:100'],
            'company_state_code' => ['required', 'digits:2'],
            'company_country' => ['required', 'string', 'max:100'],
            'drug_license_1' => ['nullable', 'string', 'max:100'],
            'drug_license_2' => ['nullable', 'string', 'max:100'],
            'drug_license_expiry' => ['required', 'date'],
            'license_reminder_days' => ['required', 'integer', 'min:1', 'max:365'],
            'financial_year_start_month' => ['required', 'integer', 'min:1', 'max:12'],
            'order_prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\/\-]+$/'],
            'pdf_footer' => ['nullable', 'string', 'max:500'],
            'order_terms' => ['nullable', 'string', 'max:2000'],
            'show_prices' => ['boolean'],
            'support_phone' => ['nullable', 'string', 'max:20'],
            'support_whatsapp' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'support_email' => ['nullable', 'email:rfc', 'max:255'],
            'support_hours' => ['nullable', 'string', 'max:255'],
            'maintenance_mode' => ['boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
            'require_admin_2fa' => ['boolean'],
            'email_notifications' => ['boolean'],
            'admin_notification_email' => ['nullable', 'email:rfc', 'max:255'],
            'company_logo' => $image,
            'company_favicon' => $image,
            'authorised_signature' => $image,
            'company_stamp' => $image,
        ], [
            'company_gstin.regex' => 'Enter a valid 15-character GSTIN.',
            'company_pan.regex' => 'Enter a valid 10-character PAN.',
            'order_prefix.regex' => 'Use uppercase letters, numbers, "/" and "-" only.',
        ]);

        $old = $this->settings->all();
        $values = collect($data)->except(['company_logo', 'company_favicon', 'authorised_signature', 'company_stamp'])->all();
        foreach (['show_prices', 'maintenance_mode', 'require_admin_2fa', 'email_notifications'] as $flag) {
            $values[$flag] = $request->boolean($flag) ? '1' : '0';
        }

        // Public branding images
        foreach (['company_logo' => 'branding', 'company_favicon' => 'branding'] as $key => $folder) {
            if ($request->hasFile($key)) {
                $this->files->delete($old[$key] ?? null);
                $values[$key] = $this->files->storePublicImage($request->file($key), $folder);
            } elseif ($request->boolean('remove_'.$key)) {
                $this->files->delete($old[$key] ?? null);
                $values[$key] = null;
            }
        }
        // Signature and stamp are kept private and only embedded into PDFs.
        foreach (['authorised_signature', 'company_stamp'] as $key) {
            if ($request->hasFile($key)) {
                $this->files->delete($old[$key] ?? null, 'local');
                $values[$key] = $this->files->storePrivateImage($request->file($key), 'branding');
            } elseif ($request->boolean('remove_'.$key)) {
                $this->files->delete($old[$key] ?? null, 'local');
                $values[$key] = null;
            }
        }

        $this->settings->set($values);
        $changed = collect($values)->filter(fn ($v, $k) => (string) ($old[$k] ?? '') !== (string) $v);
        if ($changed->isNotEmpty()) {
            $this->audit->log('settings_updated', 'settings', null, collect($old)->only($changed->keys())->all(), $changed->all());
        }

        return redirect()->route('admin.settings.edit', ['tab' => $request->input('tab', 'company')])->with('success', 'Settings saved.');
    }

    /** Preview of private signature / stamp images for the admin only. */
    public function image(string $key): StreamedResponse
    {
        $path = $this->settings->get($key);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }
}
