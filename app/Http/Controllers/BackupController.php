<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(private BackupService $backups) {}

    public function index(): View
    {
        return view('backups.index', ['backups' => $this->backups->all()]);
    }

    public function store(): RedirectResponse
    {
        try {
            $name = $this->backups->create();
        } catch (RuntimeException $e) {
            report($e);

            return back()->with('error', $e->getMessage());
        }
        ActivityLog::record('backup_created', label: $name);

        return back()->with('success', "Backup {$name} created. Download it and keep a copy outside this computer.");
    }

    public function download(string $name): BinaryFileResponse
    {
        $path = $this->backups->path($name) ?? abort(404);
        ActivityLog::record('backup_downloaded', label: $name);

        return response()->download($path);
    }
}
