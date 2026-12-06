@php
    [$title, $message, $illustration] = match ($status) {
        400 => ['La demande est incorrecte', 'Vérifiez l’adresse ou les informations saisies, puis recommencez votre démarche.', 'document'],
        401 => ['Identifiez-vous pour continuer', 'Cette page est réservée aux personnes connectées. Accédez à votre espace pour poursuivre.', 'key'],
        403 => ['Cet accès est réservé', 'Votre compte ne dispose pas de l’autorisation requise pour cette page. Si vous pensez qu’il s’agit d’une erreur, contactez votre service.', 'lock'],
        404 => ['Cette page semble introuvable', 'La page que vous recherchez a peut-être été déplacée, supprimée ou n’est plus disponible.', 'folder'],
        405 => ['Cette action est indisponible', 'Rouvrez la page depuis le portail et utilisez le formulaire ou le bouton prévu pour cette action.', 'direction'],
        419 => ['Votre session a expiré', 'Rouvrez la page pour démarrer une nouvelle session avant de saisir à nouveau vos informations.', 'hourglass'],
        422 => ['Certaines informations sont à corriger', 'Revenez au formulaire, vérifiez les champs concernés et envoyez-le à nouveau.', 'checklist'],
        429 => ['Patientez un instant', 'Nous avons reçu plusieurs demandes rapprochées. Attendez un moment avant de réessayer.', 'clock'],
        500 => ['Un incident est survenu', 'Le service a rencontré un problème. Vous pouvez revenir à l’accueil ou réessayer dans quelques instants.', 'signal'],
        502 => ['Un service ne répond pas', 'La page est momentanément inaccessible. Réessayez dans quelques instants.', 'bridge'],
        503 => ['Le service est temporairement indisponible', 'Nous vous invitons à revenir dans quelques instants. Merci de votre patience.', 'maintenance'],
        504 => ['La réponse prend trop de temps', 'Le service n’a pas répondu dans le délai prévu. Patientez un instant, puis réessayez.', 'delay'],
        default => ['Cette page est indisponible', 'Vous pouvez revenir à l’accueil ou réessayer dans quelques instants.', 'document'],
    };
    $retry = request()->isMethod('GET')
        && in_array($status, [429, 500, 502, 503, 504], true);
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $status }} · {{ $title }} | Université Catholique du Congo</title>
    <link rel="icon" href="{{ asset('images/logoucc.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/errors/ucc.css') }}">
    @unless ($retry)
        <script src="{{ asset('js/errors/navigation.js') }}" defer></script>
    @endunless
</head>
<body class="error-page">
    <div class="campus" aria-hidden="true"></div>

    <header class="site-header">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('images/logoucc.png') }}" width="54" height="54" alt="">
            <span>Université Catholique<br>du Congo</span>
        </a>
    </header>

    <main class="stage" aria-labelledby="error-title">
        <div class="message-panel">
            <p class="status"><span class="sr-only">Erreur </span>{{ $status }}</p>
            <h1 id="error-title">{{ $title }}</h1>
            <p class="message">{{ $message }}</p>
            <nav class="actions" aria-label="Navigation">
                <a class="button button-home" href="{{ url('/') }}">
                    <span class="arrow" aria-hidden="true">↗</span>
                    Retour à l’accueil
                </a>
                @if ($retry)
                    <a class="button button-secondary" href="{{ request()->url() }}">
                        <span class="arrow" aria-hidden="true">↻</span>
                        Réessayer
                    </a>
                @else
                    <button class="button button-secondary" type="button" id="previous-page" hidden>
                        <span class="arrow" aria-hidden="true">←</span>
                        Page précédente
                    </button>
                @endif
            </nav>
        </div>

        <div class="illustration illustration--{{ $illustration }}" aria-hidden="true">
            <div class="drawing">
                <span class="shape"></span>
                <span class="detail"></span>
                <span class="accent"></span>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <small>© {{ date('Y') }} Université Catholique du Congo</small>
    </footer>
</body>
</html>
