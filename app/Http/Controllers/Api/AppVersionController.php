<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppVersionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $platform = $request->query('platform') === 'ios' ? 'ios' : 'android';

        return response()
            ->json([
                'min_version'    => config('app_version.min_version'),
                'latest_version' => config('app_version.latest_version'),
                'store_url'      => config("app_version.{$platform}_url") ?: null,
            ])
            ->header('Cache-Control', 'no-store');
    }
}
