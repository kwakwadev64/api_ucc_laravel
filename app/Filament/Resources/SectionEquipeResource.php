<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SectionEquipeResource\Pages;
use App\Models\SectionEquipe;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SectionEquipeResource extends Resource
{
    protected static ?string $model = SectionEquipe::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-group';
    protected static ?string $navigationLabel = 'Sections Équipe';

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
     * Autorisations générales de la ressource.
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

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('section_id')
                    ->label('Type de section')
                    ->options([
                        'faculte' => 'Faculté',
                        'gouvernement' => 'Gouvernement',
                        'cp_cpa' => 'CP / CPA',
                        'developpeurs' => 'Développeurs',
                    ])
                    ->required(),

                Forms\Components\TextInput::make('titre')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('annee')
                    ->required()
                    ->placeholder('Ex: 2025-2026'),

                Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),

                Forms\Components\Select::make('membres')
                    ->label('Membres de la section')
                    ->relationship('membres', 'nom')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('section_id')
                    ->label('Section')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('membres.nom')
                    ->label('Membres')
                    ->badge()
                    ->limitList(3)
                    ->searchable(),

                Tables\Columns\TextColumn::make('titre')
                    ->searchable(),

                Tables\Columns\TextColumn::make('annee')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('section_id')
                    ->options([
                        'faculte' => 'Faculté',
                        'gouvernement' => 'Gouvernement',
                        'cp_cpa' => 'CP / CPA',
                        'developpeurs' => 'Développeurs',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn () => static::isSuperAdmin()),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn () => static::isSuperAdmin()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSectionEquipes::route('/'),
            'create' => Pages\CreateSectionEquipe::route('/create'),
            'edit' => Pages\EditSectionEquipe::route('/{record}/edit'),
        ];
    }
}
