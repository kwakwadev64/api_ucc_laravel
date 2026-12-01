<?php

namespace App\Filament\Resources;

use App\Services\PrivateDocuments;
use App\Filament\Resources\PromotionRequestResource\Pages;
use App\Models\PromotionRequest;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PromotionRequestResource extends Resource
{
    protected static ?string $model = PromotionRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'Demandes de Promotion';

    /**
     * Vérifie que l'utilisateur connecté est un super administrateur actif.
     */
    public static function isSuperAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->role === 'super_admin'
            && $user->is_active === true;
    }

    /**
     * Autorisations d'accès à la ressource.
     */
    public static function canViewAny(): bool
    {
        return static::isSuperAdmin();
    }

    public static function canView(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isSuperAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return static::isSuperAdmin();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.first_name')
                    ->label('Étudiant')
                    ->formatStateUsing(
                        fn ($record) => $record->user?->first_name . ' ' . $record->user?->last_name
                    )
                    ->searchable(['first_name', 'last_name']),

                Tables\Columns\TextColumn::make('currentPromotion.name')
                    ->label('Promotion Actuelle'),

                Tables\Columns\TextColumn::make('targetPromotion.name')
                    ->label('Promotion Demandée'),

                Tables\Columns\ImageColumn::make('proof_file')
                    ->label('Preuve (Relevé)')
                    ->getStateUsing(fn (PromotionRequest $record) => $record->proof_file
                        ? PrivateDocuments::panelUrl($record->proof_file)
                        : null)
                    ->url(fn ($state) => $state)
                    ->openUrlInNewTab(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Statut')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'danger' => 'rejected',
                    ]),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date de demande')
                    ->dateTime(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'En attente',
                        'approved' => 'Approuvée',
                        'rejected' => 'Rejetée',
                    ]),
            ])
            ->actions([
                // Accepter une demande
                Tables\Actions\Action::make('approve')
                    ->label('Accepter')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(fn (PromotionRequest $record) =>
                        static::isSuperAdmin()
                        && $record->status === 'pending'
                    )
                    ->action(function (PromotionRequest $record) {

                        // Vérification supplémentaire côté serveur
                        abort_unless(static::isSuperAdmin(), 403);

                        // Vérifier que l'étudiant et la promotion existent
                        $user = $record->user;
                        $targetPromotion = $record->targetPromotion;

                        if (!$user || !$targetPromotion) {
                            Notification::make()
                                ->title('Impossible de traiter la demande')
                                ->body('L’étudiant ou la promotion demandée est introuvable.')
                                ->danger()
                                ->send();

                            return;
                        }

                        // Effectuer les modifications dans une transaction
                        DB::transaction(function () use ($record, $user, $targetPromotion) {

                            // Mettre à jour la promotion et la faculté de l'étudiant
                            $user->update([
                                'promotion_id' => $targetPromotion->id,
                                'faculty_id' => $targetPromotion->faculty_id,
                            ]);

                            // Mettre à jour le statut de la demande
                            $record->update([
                                'status' => 'approved',
                            ]);
                        });

                        Notification::make()
                            ->title('Demande acceptée')
                            ->body('L’étudiant a été promu avec succès.')
                            ->success()
                            ->send();
                    }),

                // Rejeter une demande
                Tables\Actions\Action::make('reject')
                    ->label('Rejeter')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->form([
                        Forms\Components\Textarea::make('admin_comment')
                            ->label('Motif du rejet')
                            ->required(),
                    ])
                    ->visible(fn (PromotionRequest $record) =>
                        static::isSuperAdmin()
                        && $record->status === 'pending'
                    )
                    ->action(function (PromotionRequest $record, array $data) {

                        // Vérification côté serveur
                        abort_unless(static::isSuperAdmin(), 403);

                        $record->update([
                            'status' => 'rejected',
                            'admin_comment' => $data['admin_comment'],
                        ]);

                        Notification::make()
                            ->title('Demande rejetée')
                            ->body('La demande a été rejetée.')
                            ->danger()
                            ->send();
                    }),

                // Consulter une demande
                Tables\Actions\ViewAction::make()
                    ->visible(fn () => static::isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePromotionRequests::route('/'),
        ];
    }
}
