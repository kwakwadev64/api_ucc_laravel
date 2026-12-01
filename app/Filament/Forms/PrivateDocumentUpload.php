<?php

namespace App\Filament\Forms;

use App\Services\PrivateDocuments;
use Filament\Forms\Components\FileUpload;

class PrivateDocumentUpload extends FileUpload
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->disk(PrivateDocuments::DISK)
            ->visibility('private')
            ->getUploadedFileUsing(static function (FileUpload $component, string $file): ?array {
                $disk = $component->getDisk();

                if (! PrivateDocuments::contains($file) || ! $disk->fileExists($file)) {
                    return null;
                }

                return [
                    'name' => basename($file),
                    'size' => $disk->size($file),
                    'type' => $disk->mimeType($file),
                    'url' => PrivateDocuments::panelUrl($file),
                ];
            });
    }
}
