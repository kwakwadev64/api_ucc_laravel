<?php

namespace App\Console\Commands;

use App\Services\PrivateDocuments;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PrivatizeDocuments extends Command implements Isolatable
{
    protected $signature = 'documents:privatize';

    protected $description = 'Déplacer les documents et justificatifs du disque public vers le disque privé';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(PrivateDocuments::DISK);
        $moved = 0;
        $errors = 0;

        foreach (PrivateDocuments::DIRECTORIES as $directory) {
            foreach ($public->allFiles($directory) as $path) {
                try {
                    $this->moveDocument($public->path($path), $private->path($path));
                    $moved++;
                } catch (Throwable $exception) {
                    $this->error($path.' — '.$exception->getMessage());
                    $errors++;
                }
            }
        }

        $this->info("Documents retirés du disque public : {$moved}.");

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function moveDocument(string $source, string $target): void
    {
        if (! is_file($source) || is_link($source) || is_link($target)) {
            throw new RuntimeException('Le fichier ou sa destination est invalide.');
        }

        if (file_exists($target)) {
            $checksum = hash_file('sha256', $source);

            if (! $checksum || ! is_file($target) || $checksum !== hash_file('sha256', $target)) {
                throw new RuntimeException('Un fichier différent existe déjà sur le disque privé.');
            }

            if (! unlink($source)) {
                throw new RuntimeException('La copie publique n’a pas pu être retirée.');
            }

            return;
        }

        File::ensureDirectoryExists(dirname($target), 0700);

        if (! rename($source, $target)) {
            throw new RuntimeException('Le fichier n’a pas pu être déplacé.');
        }
    }
}
