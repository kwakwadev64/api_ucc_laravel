<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AppealReasonCatalog;
use Illuminate\Http\JsonResponse;

class AppealReasonController extends Controller
{
    /**
     * Liste les motifs actuellement disponibles pour introduire un recours.
     */
    public function index(AppealReasonCatalog $catalog): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $catalog->active(),
        ]);
    }
}
