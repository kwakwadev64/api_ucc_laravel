<?php

namespace App\Filament\Resources\PromotionRequestResource\Pages;

use App\Filament\Resources\PromotionRequestResource;
use App\Models\User;
use Filament\Resources\Pages\ManageRecords;

class ManagePromotionRequests extends ManageRecords
{
    protected static string $resource = PromotionRequestResource::class;

    /**
     * Autorise uniquement les super administrateurs actifs.
     */
    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->role === 'super_admin'
            && $user->is_active === true;
    }

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }
}
