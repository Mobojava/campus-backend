<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StudentImport\StudentImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class StudentImportDownloadController extends Controller
{
    public function sample(): BinaryFileResponse
    {
        $this->ensureActiveAdmin();

        $path = app(StudentImportService::class)->createSampleWorkbook();

        return response()->download($path, 'student-import-sample.xlsx')->deleteFileAfterSend(true);
    }

    public function download(Request $request, string $type, string $file): Response
    {
        $this->ensureActiveAdmin();

        abort_unless(in_array($type, ['credentials', 'rejected', 'errors'], true), 404);
        abort_unless(preg_match('/^[0-9a-fA-F-]{36}-(?:'.$type.')\.csv$/', $file) === 1, 404);

        $path = 'student-imports/output/'.$file;
        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        $downloadName = match ($type) {
            'credentials' => 'student-import-credentials.csv',
            'rejected' => 'student-import-rejected-rows.csv',
            default => 'student-import-errors.csv',
        };

        if ($type === 'credentials') {
            $content = (string) $disk->get($path);
            $disk->delete($path);

            return response($content, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$downloadName.'"',
            ]);
        }

        return response()->download($disk->path($path), $downloadName);
    }

    private function ensureActiveAdmin(): void
    {
        $user = request()->user();

        abort_unless(
            $user instanceof User
            && $user->role === 'admin'
            && $user->status === 'active'
            && $user->can('users.create'),
            403,
        );
    }
}
