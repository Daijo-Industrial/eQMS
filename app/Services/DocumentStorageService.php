<?php

namespace App\Services;

use App\Contracts\MalwareScanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentStorageService
{
    public function __construct(
        protected MalwareScanner $malwareScanner
    ) {}

    public function diskName(): string
    {
        return (string) config('filesystems.controlled_disk', 'local');
    }

    /**
     * Validate, scan, hash, and store a controlled document on the private disk.
     *
     * @param  array<int, string>  $allowedMimes
     * @return array{path: string, file_name: string, file_size: int, mime_type: string, sha256: string}
     */
    public function storeControlledFile(UploadedFile $file, string $directory, array $allowedMimes = []): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new RuntimeException('Uploaded file could not be read.');
        }

        // Magic-byte MIME inspection (never trust browser-provided MIME or filename)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($realPath) ?: 'application/octet-stream';

        if (! empty($allowedMimes) && ! in_array($detectedMime, $allowedMimes, true)) {
            throw new RuntimeException("Disallowed file content type detected: {$detectedMime}");
        }

        if (! $this->malwareScanner->scan($realPath)) {
            throw new RuntimeException('Uploaded file failed malware scan.');
        }

        $sha256 = hash_file('sha256', $realPath);
        $disk = $this->diskName();
        $path = $file->store($directory, $disk);

        if (! $path) {
            throw new RuntimeException('Failed to store controlled document.');
        }

        return [
            'path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => (int) $file->getSize(),
            'mime_type' => $detectedMime,
            'sha256' => $sha256,
        ];
    }

    public function resolveDiskForPath(string $path): ?string
    {
        $primary = $this->diskName();
        if (Storage::disk($primary)->exists($path)) {
            return $primary;
        }
        if (Storage::disk('public')->exists($path)) {
            return 'public';
        }
        if (Storage::disk('local')->exists($path)) {
            return 'local';
        }

        return null;
    }

    public function download(string $path, string $filename): StreamedResponse
    {
        $disk = $this->resolveDiskForPath($path);
        if (! $disk) {
            abort(404, 'Controlled document not found.');
        }

        return Storage::disk($disk)->download($path, $filename);
    }

    public function inlinePreview(string $path, string $filename): BinaryFileResponse|StreamedResponse
    {
        $disk = $this->resolveDiskForPath($path);
        if (! $disk) {
            abort(404, 'Controlled document not found.');
        }

        $mimeType = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';

        if ($disk === 's3') {
            return Storage::disk($disk)->response($path, $filename, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]);
        }

        return response()->file(Storage::disk($disk)->path($path), [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
