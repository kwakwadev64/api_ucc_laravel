<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Controllers\Filament\PrivateDocumentController;
use App\Http\Middleware\EnsureFilamentTwoFactor;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('fc-b8239c_5239-06f1_1ac4-5244_f9c9-e765')
            ->loginRouteSlug('11-13a6ea_f62c-fc32_4315-5a38_322c-d793')
            ->brandName('FSI Hub')
            ->favicon(asset('favicon.png'))
            ->login(Login::class)
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn () => view('filament.components.logout-confirmation'),
            )
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(
                in: app_path('Filament/Resources'),
                for: 'App\\Filament\\Resources'
            )
            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\\Filament\\Pages'
            )
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\\Filament\\Widgets'
            )
            ->widgets([
                \App\Filament\Widgets\DashboardOverview::class,
                \App\Filament\Widgets\StudentGrowthChart::class,
                \App\Filament\Widgets\StudentsByFacultyChart::class,
                \App\Filament\Widgets\StudentsByPromotionChart::class,
                \App\Filament\Widgets\StudentStatusChart::class,
                \App\Filament\Widgets\AdministrativeRequestsChart::class,
                \App\Filament\Widgets\RecoursTrendChart::class,
                \App\Filament\Widgets\PromotionRequestsChart::class,
                \App\Filament\Widgets\PromotionRequestTrendChart::class,
                \App\Filament\Widgets\CoursePublicationChart::class,
                \App\Filament\Widgets\TutorialActivityChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureFilamentTwoFactor::class,
            ], isPersistent: true)
            ->authenticatedRoutes(function (): void {
                Route::get('/documents/{path}', PrivateDocumentController::class)
                    ->where('path', '.+')
                    ->name('documents.show');
            });
    }
}
