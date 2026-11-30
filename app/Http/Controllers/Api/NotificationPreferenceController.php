<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationPreferenceController extends Controller
{
    private const CATEGORIES = [
        'general',
        'actualites',
        'horaires',
        'resultats',
        'documents',
        'cours',
        'recours',
        'personnel',
    ];

    /**
     * Consulter les préférences de notifications.
     */
    public function index(Request $request)
    {
        $preferences = $request->user()
            ->notificationPreferences()
            ->get()
            ->keyBy('category');

        $data = collect(self::CATEGORIES)->map(function ($category) use ($preferences) {
            return [
                'category' => $category,
                'push_enabled' => $preferences->has($category)
                    ? $preferences[$category]->push_enabled
                    : true,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Modifier une préférence.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'in:' . implode(',', self::CATEGORIES)],
            'push_enabled' => ['required', 'boolean'],
        ]);

        $preference = $request->user()
            ->notificationPreferences()
            ->updateOrCreate(
                ['category' => $validated['category']],
                ['push_enabled' => $validated['push_enabled']]
            );

        return response()->json([
            'success' => true,
            'message' => 'Préférence mise à jour.',
            'data' => $preference,
        ]);
    }
}
