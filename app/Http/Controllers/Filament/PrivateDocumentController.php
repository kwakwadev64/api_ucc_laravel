<?php

namespace App\Http\Controllers\Filament;

use App\Services\PrivateDocuments;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateDocumentController
{
    public function __invoke(string $path): StreamedResponse
    {
        return PrivateDocuments::response($path, preview: true);
    }
}
