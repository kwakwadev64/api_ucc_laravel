<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    /**
     * Enregistrer ou actualiser le token Expo d'un appareil.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'expo_push_token' => [
                'required',
                'string',
                'max:255',
                'regex:/^(ExponentPushToken|ExpoPushToken)\[[A-Za-z0-9_-]+\]$/',
            ],
            'platform' => 'required|in:android,ios',
            'device_name' => 'nullable|string|max:255',
        ]);

        // Un token Expo doit être associé à un seul compte.
        // S'il existe déjà, on actualise ses informations.
        $device = DeviceToken::updateOrCreate(
            ['expo_push_token' => $validated['expo_push_token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name'] ?? null,
                'last_used_at' => now(),
                'is_active' => true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Appareil enregistré avec succès.',
            'data' => $device,
        ]);
    }

    /**
     * Supprimer l'enregistrement d'un appareil appartenant à l'utilisateur.
     */
    public function destroy(Request $request, $id)
    {
        $device = $request->user()
            ->deviceTokens()
            ->findOrFail($id);

        $device->delete();

        return response()->json([
            'success' => true,
            'message' => 'Appareil supprimé avec succès.',
        ]);
    }
}
