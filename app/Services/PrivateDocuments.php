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
