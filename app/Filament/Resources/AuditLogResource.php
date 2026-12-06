<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages\ListAuditLogs;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Administration';

    protected static ?string $modelLabel = 'événement d’audit';

    protected static ?string $pluralModelLabel = 'Journal d’audit';

    protected static ?string $slug = 'journal-audit';

    public static function canViewAny(): bool
    {
        $panel = Filament::getCurrentPanel();
        $user = $panel?->auth()->user();

        return $user instanceof User && $user->canAccessPanel($panel);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('actor:id,first_name,last_name');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->paginationPageOptions([25, 50, 100])
            ->columns([
                TextColumn::make('created_at')->label('Date et heure')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('source')->label('Origine')->badge()
                    ->formatStateUsing(fn (string $state) => AuditLog::SOURCES[$state] ?? $state),
                TextColumn::make('event')->label('Événement')
                    ->formatStateUsing(fn (string $state) => AuditLog::EVENTS[$state] ?? $state),
                TextColumn::make('actor_id')->label('Utilisateur')
                    ->placeholder('Sans compte associé')
                    ->formatStateUsing(fn ($state, AuditLog $record) => $record->actor
                        ? $record->actor->getFilamentName().' (#'.$state.')'
                        : '#'.$state)
                    ->description(fn (AuditLog $record) => $record->actor_role)
                    ->searchable(query: fn (Builder $query, string $search) => $query
                        ->whereHas('actor', fn (Builder $query) => $query
                            ->whereLike('first_name', '%'.$search.'%')
                            ->orWhereLike('last_name', '%'.$search.'%')
                            ->orWhereLike('email', '%'.$search.'%'))),
                TextColumn::make('operation')->label('Opération / route')
                    ->state(fn (AuditLog $record) => $record->operation ?? $record->route)
                    ->searchable(['operation', 'route'])
                    ->limit(52),
                TextColumn::make('outcome')->label('Résultat')->badge()
                    ->formatStateUsing(fn (string $state) => AuditLog::OUTCOMES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'failed' => 'danger',
                        'incomplete' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('http_status')->label('HTTP')->toggleable(),
                TextColumn::make('subject_type')->label('Objet')
                    ->formatStateUsing(fn (string $state, AuditLog $record) => trim($state.' #'.$record->subject_id, ' #'))
                    ->searchable(['subject_type', 'subject_id'])->toggleable(),
                TextColumn::make('request_id')->label('ID de requête')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip_address')->label('Adresse IP')->searchable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source')->label('Origine')->options(AuditLog::SOURCES),
                SelectFilter::make('event')->label('Événement')->options(AuditLog::EVENTS)->searchable(),
                SelectFilter::make('outcome')->label('Résultat')->options(AuditLog::OUTCOMES),
                Filter::make('period')->label('Période')
                    ->form([
                        DatePicker::make('from')->label('Du'),
                        DatePicker::make('until')->label('Au'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '>=', $date.' 00:00:00'))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '<=', $date.' 23:59:59')))
                    ->indicateUsing(fn (array $data): array => array_filter([
                        'from' => empty($data['from']) ? null : 'Du '.$data['from'],
                        'until' => empty($data['until']) ? null : 'Au '.$data['until'],
                    ])),
                Filter::make('actor')->label('Utilisateur')
                    ->form([TextInput::make('id')->label('Identifiant utilisateur')->integer()->minValue(1)])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['id'] ?? null, fn (Builder $query, $id) => $query->where('actor_id', $id)))
                    ->indicateUsing(fn (array $data): ?string => empty($data['id']) ? null : 'Utilisateur #'.$data['id']),
                Filter::make('http_status')->label('Code HTTP')
                    ->form([TextInput::make('code')->label('Code HTTP')->integer()->minValue(100)->maxValue(599)])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['code'] ?? null, fn (Builder $query, $code) => $query->where('http_status', $code)))
                    ->indicateUsing(fn (array $data): ?string => empty($data['code']) ? null : 'HTTP '.$data['code']),
            ])
            ->actions([
                Action::make('details')
                    ->label('Détails')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Détails de l’événement')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer')
                    ->infolist([
                        TextEntry::make('route')->label('Route')->placeholder('—'),
                        TextEntry::make('operation')->label('Opération')->placeholder('—'),
                        TextEntry::make('subject_type')->label('Type d’objet')->placeholder('—'),
                        TextEntry::make('subject_id')->label('ID de l’objet')->placeholder('—'),
                        TextEntry::make('http_method')->label('Méthode HTTP')->placeholder('—'),
                        TextEntry::make('ip_address')->label('Adresse IP')->placeholder('—'),
                        TextEntry::make('request_id')->label('ID de requête')->copyable()->placeholder('—'),
                        TextEntry::make('details.fields')->label('Champs modifiés')->bulleted()->placeholder('—'),
                        TextEntry::make('details.actions')->label('Actions Filament')->bulleted()->placeholder('—'),
                        TextEntry::make('details.affected_rows')->label('Lignes affectées')->placeholder('—'),
                        TextEntry::make('details.model')->label('Modèle affecté')->placeholder('—'),
                        TextEntry::make('details.attempt')->label('Tentative du traitement')->placeholder('—'),
                        TextEntry::make('details.exit_code')->label('Code de sortie')->placeholder('—'),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditLogs::route('/')];
    }
}
