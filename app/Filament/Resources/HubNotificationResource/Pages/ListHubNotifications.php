<?php

namespace App\Filament\Resources\HubNotificationResource\Pages;

use App\Filament\Pages\SendHubNotification;
use App\Filament\Resources\HubNotificationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHubNotifications extends ListRecords
{
    protected static string $resource = HubNotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('send')
                ->label('Nouvelle notification')
                ->icon('heroicon-o-paper-airplane')
                ->url(SendHubNotification::getUrl())
                ->visible(fn () => HubNotificationResource::isSuperAdmin()),
        ];
    }
}
