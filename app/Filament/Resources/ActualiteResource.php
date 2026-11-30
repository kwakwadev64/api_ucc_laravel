<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActualiteResource\Pages;
use App\Models\Actualite;
use App\Models\User;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Placeholder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ActualiteResource extends Resource
{
    protected static ?string $model = Actualite::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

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

    /**
     * Construire l'URL d'une miniature.
     * Compatible avec Cloudinary et le stockage local.
     */
    private static function getThumbnailUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Formulaire de création et de modification.
     */
    public static function form(Form $form): Form
    {
        return $form->schema([

            TextInput::make('titre')
                ->label('Titre de l\'actualité')
                ->required(),

            Textarea::make('description')
                ->label('Description')
                ->required()
                ->maxLength(3000),

            TextInput::make('location')
                ->label('Lieu / Campus'),

            Select::make('filter_type')
                ->label('Filtre cible')
                ->options([
                    'Générale' => 'Générale',
                    'Faculté' => 'Faculté',
                ])
                ->required(),

            TextInput::make('rating')
                ->label('Note / Importance')
                ->numeric()
                ->default(5.0),

            Toggle::make('is_published')
                ->label('Publié')
                ->default(true),

            FileUpload::make('image_url')
                ->label('Photo ou vidéo')
                ->acceptedFileTypes([
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                    'image/jpg',
                    'video/mp4',
                ])
                ->maxSize(51200)
                ->disk('public')
                ->directory('actualites')
                ->required()
                ->preserveFilenames()
                ->helperText(
                    'Formats acceptés : JPG, PNG, WEBP et MP4. Taille maximale : 50 Mo.'
                ),

            Placeholder::make('thumbnail_preview')
                ->label('Miniature actuelle')
                ->content(function (?Actualite $record) {

                    if (!$record || !$record->thumbnail_url) {
                        return 'Aucune miniature disponible. Elle sera générée après traitement du média.';
                    }

                    return self::getThumbnailUrl(
                        $record->thumbnail_url
                    );
                })
                ->visible(fn (?Actualite $record) =>
                    $record !== null
                ),

        ]);
    }

    /**
     * Liste des actualités.
     */
    public static function table(Table $table): Table
    {
        return $table->columns([

            // Miniature Cloudinary ou locale
            ImageColumn::make('thumbnail_url')
                ->label('Miniature')
                ->getStateUsing(fn (Actualite $record) =>
                    self::getThumbnailUrl(
                        $record->thumbnail_url
                        ?? (
                            $record->media_type === 'image'
                                ? $record->image_url
                                : null
                        )
                    )
                )
                ->defaultImageUrl(asset('images/no-thumbnail.png'))
                ->height(70)
                ->width(110)
                ->extraImgAttributes([
                    'style' => 'object-fit: cover; border-radius: 8px;',
                ]),

            TextColumn::make('media_type')
                ->label('Type')
                ->badge()
                ->formatStateUsing(fn ($state) =>
                    match ($state) {
                        'video' => 'Vidéo',
                        'image' => 'Image',
                        default => 'Non défini',
                    }
                )
                ->color(fn ($state) =>
                    match ($state) {
                        'video' => 'info',
                        'image' => 'success',
                        default => 'gray',
                    }
                ),

            TextColumn::make('titre')
                ->label('Titre')
                ->searchable(),

            TextColumn::make('description')
                ->label('Description')
                ->limit(70),

            TextColumn::make('location')
                ->label('Lieu'),

            TextColumn::make('filter_type')
                ->label('Filtre'),

            IconColumn::make('is_published')
                ->boolean()
                ->label('En ligne'),

            // Accès au média original
            TextColumn::make('image_url')
                ->label('Média original')
                ->formatStateUsing(fn ($state) =>
                    $state ? basename($state) : 'Aucun média'
                )
                ->url(fn ($record) =>
                    self::getThumbnailUrl($record->image_url)
                )
                ->openUrlInNewTab()
                ->color('primary')
                ->icon('heroicon-o-arrow-top-right-on-square'),

        ])
        ->filters([])
        ->actions([
            Tables\Actions\EditAction::make()
                ->visible(fn () => static::isSuperAdmin()),

            Tables\Actions\DeleteAction::make()
                ->visible(fn () => static::isSuperAdmin()),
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
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActualites::route('/'),
            'create' => Pages\CreateActualite::route('/create'),
            'edit' => Pages\EditActualite::route('/{record}/edit'),
        ];
    }
}
