<?php

namespace App\Filament\Pages;

use App\Filament\Resources\HubNotificationResource;
use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Promotion;
use App\Models\User;
use App\Services\NotificationService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SendHubNotification extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Envoyer une notification';

    protected static ?string $title = 'Envoyer une notification';

    protected static ?string $navigationGroup = 'Notifications';

    protected static ?int $navigationSort = 2;

    // Accessible via le bouton « Nouvelle notification » de la liste.
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.send-hub-notification';

    public ?array $data = [];

    /**
     * Sécurise l'accès à la page : super administrateur actif uniquement.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->role === 'super_admin'
            && $user->is_active === true;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill($this->defaultState());
    }

    protected function defaultState(): array
    {
        return [
            'category' => 'general',
            'audience_type' => 'general',
        ];
    }

    protected static function userLabel(User $user): string
    {
        return trim($user->first_name . ' ' . $user->last_name)
            . ' (' . $user->email . ')';
    }

    /**
     * Formulaire d'envoi.
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('title')
                    ->label('Titre de la notification')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Exemple : Nouvel horaire disponible'),

                Textarea::make('body')
                    ->label('Message')
                    ->required()
                    ->rows(4)
                    ->maxLength(5000)
                    ->placeholder('Saisissez le contenu de votre notification...'),

                Select::make('category')
                    ->label('Catégorie')
                    ->options([
                        'general' => 'Général',
                        'actualites' => 'Actualités et annonces',
                        'horaires' => 'Horaires et calendrier',
                        'resultats' => 'Résultats académiques',
                        'documents' => 'Documents et archives',
                        'cours' => 'Cours et tutoriels',
                        'recours' => 'Recours et démarches',
                        'personnel' => 'Message personnalisé',
                    ])
                    ->required()
                    ->default('general'),

                Select::make('audience_type')
                    ->label('Type de destinataires')
                    ->options([
                        'individual' => 'Utilisateurs sélectionnés',
                        'promotion' => 'Une ou plusieurs promotions',
                        'faculty' => 'Une faculté',
                        'general' => 'Tous les étudiants actifs',
                    ])
                    ->required()
                    ->live(),

                Select::make('user_ids')
                    ->label('Sélectionner les utilisateurs')
                    ->multiple()
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => User::query()
                        ->where('role', 'student')
                        ->where('is_active', true)
                        ->where(function ($query) use ($search) {
                            $query->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orderBy('first_name')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (User $user) => [
                            $user->id => static::userLabel($user),
                        ])
                        ->all())
                    ->getOptionLabelsUsing(fn (array $values): array => User::query()
                        ->whereIn('id', $values)
                        ->get()
                        ->mapWithKeys(fn (User $user) => [
                            $user->id => static::userLabel($user),
                        ])
                        ->all())
                    // Chaque id reçu doit être un étudiant actif existant.
                    ->nestedRecursiveRules([
                        Rule::exists('users', 'id')
                            ->where('role', 'student')
                            ->where('is_active', true),
                    ])
                    ->visible(fn (Get $get) => $get('audience_type') === 'individual')
                    ->required(fn (Get $get) => $get('audience_type') === 'individual'),

                Select::make('promotion_ids')
                    ->label('Sélectionner les promotions')
                    ->multiple()
                    ->searchable()
                    ->options(fn () => Promotion::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->visible(fn (Get $get) => $get('audience_type') === 'promotion')
                    ->required(fn (Get $get) => $get('audience_type') === 'promotion'),

                Select::make('faculty_id')
                    ->label('Sélectionner la faculté')
                    ->searchable()
                    ->options(fn () => Faculty::query()
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->visible(fn (Get $get) => $get('audience_type') === 'faculty')
                    ->required(fn (Get $get) => $get('audience_type') === 'faculty'),

                Select::make('academic_year_id')
                    ->label('Filtrer par année académique (facultatif)')
                    ->options(fn () => AcademicYear::query()
                        ->orderByDesc('start_date')
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->placeholder('Toutes les années'),
            ])
            ->columns(2)
            ->statePath('data');
    }

    /**
     * Envoyer la notification.
     */
    public function send(): void
    {
        abort_unless(static::canAccess(), 403);

        try {
            $data = $this->form->getState();

            // Ne jamais accepter created_by depuis le formulaire.
            $data['created_by'] = auth()->id();

            app(NotificationService::class)->send($data);

            Notification::make()
                ->title('Notification envoyée avec succès')
                ->body('Les destinataires ont été enregistrés. Les notifications push seront traitées par la queue.')
                ->success()
                ->send();

            $this->redirect(HubNotificationResource::getUrl('index'));
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Erreur lors de l’envoi')
                ->body('La notification n’a pas pu être envoyée. Consultez les journaux pour plus de détails.')
                ->danger()
                ->send();
        }
    }
}
