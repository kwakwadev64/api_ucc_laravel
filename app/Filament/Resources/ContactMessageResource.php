<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages;
use App\Models\Mail;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContactMessageResource extends Resource
{
    protected static ?string $model = Mail::class;

    // Configuration de l'affichage dans le menu latéral
    protected static ?string $navigationIcon = 'heroicon-o-envelope';
    protected static ?string $navigationLabel = 'Messages Reçus';
    protected static ?string $modelLabel = 'Message de contact';
    protected static ?string $pluralModelLabel = 'Messages de contact';
    protected static ?string $navigationGroup = 'Gestion du Site';

    /**
     * Vérifie que l'utilisateur est un super administrateur actif.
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
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return static::isSuperAdmin();
    }

    /**
     * Badge affichant le nombre de messages non lus.
     */
    public static function getNavigationBadge(): ?string
    {
        if (!static::isSuperAdmin()) {
            return null;
        }

        return static::getModel()::where('lu', false)->count() ?: null;
    }

    protected static ?string $navigationBadgeColor = 'danger';

    /**
     * Configuration de la vue de lecture du message.
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Détails du Message')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nom complet')
                            ->disabled(),

                        Forms\Components\TextInput::make('email')
                            ->label('Adresse Email')
                            ->email()
                            ->disabled(),

                        Forms\Components\TextInput::make('subject')
                            ->label('Sujet du message')
                            ->disabled()
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('message')
                            ->label('Contenu du message')
                            ->disabled()
                            ->rows(6)
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('lu')
                            ->label('Marqué comme lu')
                            ->disabled(),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * Configuration de la liste des messages.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nom')
                    ->label('Expéditeur')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),

                Tables\Columns\TextColumn::make('sujet')
                    ->label('Sujet')
                    ->limit(30)
                    ->searchable(),

                Tables\Columns\IconColumn::make('est_lu')
                    ->label('Statut')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Reçu le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('Non lus')
                    ->query(
                        fn (Builder $query) => $query->where('est_lu', false)
                    ),
            ])
            ->actions([
                // Lire un message
                Tables\Actions\ViewAction::make()
                    ->label('Lire')
                    ->visible(fn () => static::isSuperAdmin()),

                // Marquer un message comme lu
                Tables\Actions\Action::make('marquerCommeLu')
                    ->label('Marquer comme lu')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Mail $record) =>
                        static::isSuperAdmin() && !$record->lu
                    )
                    ->action(function (Mail $record) {

                        // Vérification côté serveur
                        abort_unless(static::isSuperAdmin(), 403);

                        $record->update([
                            'lu' => true,
                        ]);

                        Notification::make()
                            ->title('Message marqué comme lu')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => static::isSuperAdmin()),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContactMessages::route('/'),
            'view' => Pages\ViewContactMessage::route('/{record}'),
        ];
    }
}
