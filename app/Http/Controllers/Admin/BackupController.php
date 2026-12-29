<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(protected BackupService $backups) {}

    public function index(): View
    {
        return view('admin.backups.index', ['backups' => $this->backups->list(), 'retention' => config('mhc.backup.retention_days')]);
    }

    public function store(): RedirectResponse
    {
        try {
            $name = $this->backups->create('manual');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Backup failed. Check the application log for details.');
        }

        return back()->with('success', "Backup {$name} created.");
    }

    public function download(string $file, AuditLogger $audit): BinaryFileResponse
    {
        $path = $this->backups->path($file);
        abort_unless($path, 404);
        $audit->log('backup_downloaded', 'backups', null, null, ['file' => $file]);

        return response()->download($path, $file, ['Content-Type' => 'application/gzip', 'Cache-Control' => 'private, no-store']);
    }

    public function destroy(string $file): RedirectResponse
    {
        abort_unless($this->backups->delete($file), 404);

        return back()->with('success', 'Backup deleted.');
    }
}
