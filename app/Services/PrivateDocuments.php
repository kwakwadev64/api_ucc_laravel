<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateDocuments
{
    public const DISK = 'documents';

    public const DIRECTORIES = ['courses', 'archives', 'schedules', 'academic-calendars', 'proofs'];

    public static function contains(string $path): bool
    {
        $parts = explode('/', $path);

        return count($parts) >= 2
            && in_array($parts[0], self::DIRECTORIES, true)
            && ! str_contains($path, '\\')
            && ! preg_match('/[\x00-\x1f\x7f]/', $path)
            && ! array_intersect($parts, ['', '.', '..']);
    }

    public static function panelUrl(string $path): string
    {
        return route('filament.admin.documents.show', ['path' => $path]);
    }

    public static function locate(?string $path, string $directory, ?string $legacySubdirectory = null): ?string
    {
        if (!$path) {
            return null;
        }

        $candidates = [$path];
        if (!str_contains($path, '/')) {
            $candidates = [$directory.'/'.$path];
            if ($legacySubdirectory !== null) {
                $candidates[] = $directory.'/'.$legacySubdirectory.'/'.$path;
            }
        }

        $disk = Storage::disk(self::DISK);
        $matches = array_values(array_filter($candidates, fn (string $candidate): bool =>
            str_starts_with($candidate, $directory.'/')
            && self::contains($candidate)
            && $disk->fileExists($candidate)
            && is_readable($disk->path($candidate))
        ));

        return count($matches) === 1 ? $matches[0] : null;
    }

    public static function response(?string $path, bool $preview = false): StreamedResponse
    {
        $disk = Storage::disk(self::DISK);
        abort_unless($path && self::contains($path) && $disk->fileExists($path), 404, 'Fichier introuvable.');

        $type = $disk->mimeType($path) ?: 'application/octet-stream';
        $inline = $preview && in_array($type, [
            'application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp',
        ], true);

        return $disk->response($path, headers: [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], disposition: $inline ? 'inline' : 'attachment');
    }
}
