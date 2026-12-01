<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HubNotificationResource\Pages;
use App\Models\HubNotification;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HubNotificationResource extends Resource
{
    protected static ?string $model = HubNotification::class;

    protected static ?string $navigationIcon = 'heroicon-o-bell';

    protected static ?string $navigationLabel = 'Notifications envoyées';

    protected static ?string $modelLabel = 'Notification';

    protected static ?string $pluralModelLabel = 'Notifications';

    public const CATEGORIES = [
        'general' => 'Général',
        'actualites' => 'Actualités',
        'horaires' => 'Horaires',
        'resultats' => 'Résultats',
        'documents' => 'Documents',
        'cours' => 'Cours',
        'recours' => 'Recours',
        'personnel' => 'Personnel',
    ];

    /*
    |--------------------------------------------------------------------------
    | AUTORISATIONS
    |--------------------------------------------------------------------------
    */

    public static function isSuperAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->role === 'super_admin'
            && $user->is_active === true;
    }

    public static function canViewAny(): bool
    {
        return static::isSuperAdmin();
    }

    public static function canView(Model $record): bool
    {
        return static::isSuperAdmin();
    }

    // La création passe uniquement par la page personnalisée.
    public static function canCreate(): bool
    {
        return false;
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

    /*
    |--------------------------------------------------------------------------
    | FORMULAIRE (modification)
    |--------------------------------------------------------------------------
    */

    public static function form(Form $form): Form
    {
        return $form->schema([

            Forms\Components\TextInput::make('title')
                ->label('Titre')
                ->required()
                ->maxLength(120),

            Forms\Components\Textarea::make('body')
                ->label('Description')
                ->rows(4)
                ->maxLength(500),

            Forms\Components\Select::make('category')
                ->label('Catégorie')
                ->options(self::CATEGORIES)
                ->required()
                ->in(array_keys(self::CATEGORIES)),

            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Expire le')
                ->seconds(false),

            // Informatif : les destinataires sont déjà créés à l'envoi.
            Forms\Components\TextInput::make('audience_type')
                ->label('Destinataires')
                ->disabled()
                ->dehydrated(false),

        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TABLEAU
    |--------------------------------------------------------------------------
    */

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('creator:id,first_name,last_name')
            ->withCount([
                'recipients',
                'recipients as read_count' => fn (Builder $query) => $query->whereNotNull('read_at'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([

                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('category')
                    ->label('Catégorie')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => self::CATEGORIES[$state] ?? $state),

                Tables\Columns\TextColumn::make('recipients_count')
                    ->label('Destinataires')
                    ->sortable(),

                Tables\Columns\TextColumn::make('read_count')
                    ->label('Lues')
                    ->sortable(),

                Tables\Columns\TextColumn::make('creator.last_name')
                    ->label('Envoyée par')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Expire le')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Envoyée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Catégorie')
                    ->options(self::CATEGORIES),
            ])
            ->actions([

                Tables\Actions\EditAction::make()
                    ->visible(fn (Model $record) => static::canEdit($record)),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Model $record) => static::canDelete($record))
                    ->modalDescription('Cette notification disparaîtra aussi chez tous ses destinataires.'),

            ])
            ->bulkActions([

                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => static::canDeleteAny()),
                ]),

            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHubNotifications::route('/'),
            'edit' => Pages\EditHubNotification::route('/{record}/edit'),
        ];
    }
}
