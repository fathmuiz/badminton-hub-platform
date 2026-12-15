<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\BackupLog;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    use SharesGorViewData;

    public function index(): View
    {
        $data = $this->baseViewData();
        $data['backups'] = BackupLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (BackupLog $log): array => $log->toFrontendArray())
            ->all();

        return view('pages.admin.backup', $data);
    }

    public function export(Request $request, BackupService $backupService): StreamedResponse
    {
        $backup = $backupService->createBackup($request->user());

        return Storage::disk('local')->download($backup->file_path, $backup->filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function restore(Request $request, BackupService $backupService): RedirectResponse
    {
        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'max:512000'],
            'confirmation' => ['required', 'in:RESTORE'],
        ], [
            'confirmation.required' => 'Ketik RESTORE sebagai konfirmasi pemulihan database.',
            'confirmation.in' => 'Konfirmasi harus diisi dengan kata RESTORE.',
        ]);

        $restoredSafetyBackup = $backupService->restoreBackup(
            file: $validated['backup_file'],
            actor: $request->user(),
        );

        return redirect()
            ->route('admin.backup')
            ->with('success_message', "Database berhasil dipulihkan. Safety backup tersimpan sebagai {$restoredSafetyBackup->filename}.");
    }

    public function download(BackupLog $backup): StreamedResponse
    {
        if (! $backup->file_path || ! Storage::disk('local')->exists($backup->file_path)) {
            abort(404, 'File backup tidak ditemukan di penyimpanan.');
        }

        return Storage::disk('local')->download($backup->file_path, $backup->filename);
    }
}
