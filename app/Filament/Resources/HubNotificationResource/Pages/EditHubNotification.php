<?php

namespace App\Filament\Resources\HubNotificationResource\Pages;

use App\Filament\Resources\HubNotificationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditHubNotification extends EditRecord
{
    protected static string $resource = HubNotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn () => HubNotificationResource::canDelete($this->record)),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Liste blanche : seuls ces champs peuvent changer.
        return array_intersect_key($data, array_flip([
            'title',
            'body',
            'category',
            'expires_at',
        ]));
    }
}
