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
        504 => ['La réponse prend trop de temps', 'Le service n’a pas répondu dans le délai prévu. Patientez un instant, puis réessayer.', 'delay'],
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
    <title>{{ $status }} · {{ $title }} | FSI Hub</title>
    <link rel="icon" href="{{ asset('images/iconefsi.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/errors/ucc.css') }}">
    @unless ($retry)
        <script src="{{ asset('js/errors/navigation.js') }}" defer></script>
    @endunless
    <style>
        :root {
            --bg-page: #f6f5f2;
            --surface: #ffffff;
            --surface-soft: #f1f5f9;
            --border: #e2e8f0;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --primary: #1d4ed8;
            --primary-hover: #1e40af;
            --accent: #d97706;
            --accent-hover: #b45309;
            --danger: #dc2626;
        }

        * {
            box-sizing: border-box;
        }

        body.error-page {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            color: var(--text-main);
            background-color: var(--bg-page);
        }

        html:has(.stage.is-playing) {
            overflow: hidden;
        }

        .error-page:has(.stage.is-playing) > :is(.site-header, .site-footer) {
            visibility: hidden;
        }

        .site-header {
            width: min(920px, 92vw);
            margin: 0 auto;
            padding: 1.5rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--text-main);
            font-weight: 700;
            font-size: 0.92rem;
            line-height: 1.3;
        }

        .hud-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            background-color: var(--surface);
            border: 1px solid var(--border);
        }

        .stage {
            width: min(920px, 92vw);
            margin: 0.5rem auto;
            padding: 2.5rem;
            border-radius: 18px;
            background-color: var(--surface);
            border: 1px solid var(--border);
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
            display: grid;
            grid-template-columns: 1.3fr 0.7fr;
            gap: 2rem;
            align-items: center;
            animation: fadeIn 0.35s ease-out;
        }

        .stage.is-playing {
            position: fixed;
            inset: 0;
            z-index: 1;
            width: 100%;
            max-width: none;
            height: 100dvh;
            margin: 0;
            padding: clamp(0.75rem, 2vw, 1.5rem);
            border: 0;
            border-radius: 0;
            grid-template-columns: minmax(0, 1fr);
            grid-template-rows: minmax(0, 1fr);
            animation: none;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .status {
            margin: 0 0 0.5rem;
            font-size: 2.25rem;
            font-weight: 800;
            line-height: 1;
            color: var(--primary);
        }

        h1 {
            margin: 0 0 0.75rem;
            font-size: clamp(1.45rem, 2.8vw, 1.95rem);
            font-weight: 700;
            color: var(--text-main);
        }

        .message {
            margin: 0 0 1.75rem;
            color: var(--text-muted);
            font-size: 1rem;
            line-height: 1.6;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.68rem 1.2rem;
            border-radius: 10px;
            border: 1px solid transparent;
            font-family: inherit;
            font-size: 0.92rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.16s ease, border-color 0.16s ease, transform 0.1s ease;
        }

        .button:hover {
            transform: translateY(-1px);
        }

        .button:active {
            transform: translateY(1px);
        }

        .button-play {
            background-color: var(--accent);
            color: #ffffff;
        }

        .button-play:hover {
            background-color: var(--accent-hover);
        }

        .button-home {
            background-color: var(--primary);
            color: #ffffff;
        }

        .button-home:hover {
            background-color: var(--primary-hover);
        }

        .button-secondary {
            background-color: var(--surface-soft);
            color: var(--text-main);
            border-color: var(--border);
        }

        .button-secondary:hover {
            background-color: #e2e8f0;
        }

        .icon-svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .illustration {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .game-badge-box {
            width: 152px;
            height: 152px;
            border-radius: 20px;
            background-color: var(--surface-soft);
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            cursor: pointer;
            transition: background-color 0.18s ease, transform 0.18s ease;
            animation: gentleBob 3.5s ease-in-out infinite;
        }

        .game-badge-box:hover {
            background-color: #e2e8f0;
        }

        .game-badge-box svg {
            width: 46px;
            height: 46px;
            color: var(--primary);
        }

        .game-badge-box span {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-main);
        }

        @keyframes gentleBob {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }

        .game-wrapper {
            display: none;
            flex-direction: column;
            gap: 1rem;
            width: 100%;
            height: 100%;
        }

        .game-wrapper.active {
            display: flex;
        }

        .game-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            background-color: var(--surface-soft);
            border: 1px solid var(--border);
        }

        .stats {
            display: flex;
            gap: 1.5rem;
            font-weight: 700;
            font-size: 0.94rem;
            color: var(--text-main);
        }

        .stats .current {
            color: var(--accent);
        }

        .stats .best {
            color: var(--primary);
        }

        .canvas-wrap {
            position: relative;
            flex: 1;
            min-height: 0;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--border);
            background-color: #f8fafc;
            touch-action: manipulation;
            user-select: none;
        }

        canvas#gameCanvas {
            position: absolute;
            inset: 0;
            display: block;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .overlay {
            position: absolute;
            inset: 0;
            background-color: rgba(255, 255, 255, 0.92);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            padding: 1.5rem;
            text-align: center;
        }

        .overlay.hidden {
            display: none;
        }

        .overlay h2 {
            margin: 0;
            font-size: 1.4rem;
            color: var(--text-main);
        }

        .overlay p {
            margin: 0;
            color: var(--text-muted);
            font-weight: 600;
        }

        .hint {
            margin: 0;
            font-size: 0.84rem;
            color: var(--text-muted);
            text-align: center;
        }

        .site-footer {
            text-align: center;
            padding: 1.5rem;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
        }

        @media (max-width: 768px) {
            .stage {
                grid-template-columns: 1fr;
                padding: 1.5rem;
                text-align: center;
            }
            .actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body class="error-page">
    <header class="site-header">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('images/iconefsi.png') }}" width="46" height="46" alt="Logo de FSI Hub" />
            <span>FSI Hub</span>
        </a>
        <div class="hud-pill">
            <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="2" y="6" width="20" height="12" rx="3" />
                <path d="M8 12h4M10 10v4M15 11h.01M17 13h.01" />
            </svg>
            <span>Erreur {{ $status }}</span>
        </div>
    </header>

    <main class="stage" id="stage" aria-labelledby="error-title">
        <div class="message-panel" id="error-panel">
            <p class="status"><span class="sr-only">Erreur </span>{{ $status }}</p>
            <h1 id="error-title">{{ $title }}</h1>
            <p class="message">{{ $message }}</p>
            <nav class="actions" aria-label="Navigation">
                <button class="button button-play" type="button" id="btn-play">
                    <svg class="icon-svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M8 5v14l11-7z" />
                    </svg>
                    <span>Jouer</span>
                </button>
                <a class="button button-home" href="{{ url('/') }}">
                    <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M3 10.5L12 3l9 7.5V21h-6v-6H9v6H3z" />
                    </svg>
                    <span>Retour à l’accueil</span>
                </a>
                @if ($retry)
                    <a class="button button-secondary" href="{{ request()->url() }}">
                        <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 12a9 9 0 1 1-2.64-6.36L21 8" />
                            <path d="M21 3v5h-5" />
                        </svg>
                        <span>Réessayer</span>
                    </a>
                @else
                    <button class="button button-secondary" type="button" id="previous-page" hidden>
                        <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M19 12H5M12 19l-7-7 7-7" />
                        </svg>
                        <span>Page précédente</span>
                    </button>
                @endif
            </nav>
        </div>

        <div class="illustration illustration--{{ $illustration }}" id="error-illustration">
            <div class="game-badge-box" id="box-play" role="button" tabindex="0" aria-label="Lancer le mini-jeu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="2" y="6" width="20" height="12" rx="4" />
                    <path d="M8 10v4M6 12h4" />
                    <circle cx="15.5" cy="11" r="1" fill="currentColor" />
                    <circle cx="17.5" cy="13" r="1" fill="currentColor" />
                </svg>
                <span>Lancer le jeu</span>
            </div>
        </div>

        <section class="game-wrapper" id="game-wrapper" aria-label="Mini-jeu">
            <div class="game-bar">
                <div class="stats">
                    <div>Score : <span class="current" id="score-val">0</span></div>
                    <div>Record : <span class="best" id="best-val">0</span></div>
                </div>
                <div class="actions">
                    <a class="button button-home" href="{{ url('/') }}">
                        <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M3 10.5L12 3l9 7.5V21h-6v-6H9v6H3z" />
                        </svg>
                        <span>Accueil</span>
                    </a>
                    <button class="button button-secondary" type="button" id="btn-quit">
                        <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M18 6L6 18M6 6l12 12" />
                        </svg>
                        <span>Quitter</span>
                    </button>
                </div>
            </div>

            <div class="canvas-wrap">
                <canvas id="gameCanvas"></canvas>
                <div class="overlay hidden" id="overlay-gameover">
                    <h2>Partie terminée</h2>
                    <p id="final-score"></p>
                    <button class="button button-play" type="button" id="btn-restart">
                        <svg class="icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 12a9 9 0 1 1-2.64-6.36L21 8" />
                            <path d="M21 3v5h-5" />
                        </svg>
                        <span>Rejouer</span>
                    </button>
                </div>
            </div>

            <p class="hint">Espace, Flèche haut ou clic pour sauter. Attrapez les points dorés et évitez les blocs rouges.</p>
        </section>
    </main>

    <footer class="site-footer">
        <small>© {{ date('Y') }} FSI Hub Tous droits réservés</small>
    </footer>

    <script>
        (() => {
            const stage = document.getElementById('stage');
            const errorPanel = document.getElementById('error-panel');
            const errorIllustration = document.getElementById('error-illustration');
            const gameWrapper = document.getElementById('game-wrapper');
            const btnPlay = document.getElementById('btn-play');
            const boxPlay = document.getElementById('box-play');
            const btnQuit = document.getElementById('btn-quit');
            const btnRestart = document.getElementById('btn-restart');
            const overlay = document.getElementById('overlay-gameover');
            const scoreEl = document.getElementById('score-val');
            const bestEl = document.getElementById('best-val');
            const finalScoreEl = document.getElementById('final-score');
            const canvas = document.getElementById('gameCanvas');
            const ctx = canvas.getContext('2d');

            let bestScore = Number(localStorage.getItem('fsi_game_best') || 0);
            bestEl.textContent = bestScore;

            let rafId = null;
            let running = false;
            let score = 0;
            let speed = 5.5;
            let tick = 0;
            let groundY = 0;

            const player = {
                x: 64,
                y: 0,
                w: 32,
                h: 32,
                vy: 0,
                gravity: 0.72,
                jump: -13,
                jumps: 2
            };

            let hazards = [];
            let pickups = [];
            let popups = [];

            function resize() {
                const previousGroundY = groundY;
                canvas.width = canvas.clientWidth;
                canvas.height = canvas.clientHeight;
                groundY = canvas.height - 38;
                const shiftY = groundY - previousGroundY;
                player.y += shiftY;
                hazards.forEach(hazard => { hazard.y += shiftY; });
                pickups.forEach(pickup => { pickup.y += shiftY; });
                popups.forEach(popup => { popup.y += shiftY; });
            }

            function reset() {
                resize();
                score = 0;
                speed = 5.5;
                tick = 0;
                hazards = [];
                pickups = [];
                popups = [];
                player.y = groundY - player.h;
                player.vy = 0;
                player.jumps = 2;
                scoreEl.textContent = '0';
                overlay.classList.add('hidden');
                running = true;
                if (rafId) cancelAnimationFrame(rafId);
                loop();
            }

            function jump() {
                if (!running || player.jumps <= 0) return;
                player.vy = player.jump;
                player.jumps--;
            }

            function spawn() {
                const last = hazards[hazards.length - 1];
                const gap = Math.max(230, 410 - speed * 12);
                if (!last || canvas.width - last.x > gap + Math.random() * 160) {
                    const tall = Math.random() > 0.65;
                    const h = tall ? 44 : 28;
                    const w = tall ? 26 : 32;
                    hazards.push({
                        x: canvas.width + 16,
                        y: groundY - h,
                        w,
                        h
                    });
                }

                if (tick % 70 === 0 && Math.random() > 0.25) {
                    const lift = Math.random() > 0.5 ? 82 : 36;
                    pickups.push({
                        x: canvas.width + 24,
                        y: groundY - lift,
                        r: 10
                    });
                }
            }

            function update() {
                tick++;
                speed += 0.0018;

                if (tick % 8 === 0) {
                    score++;
                    scoreEl.textContent = score;
                }

                player.vy += player.gravity;
                player.y += player.vy;

                if (player.y + player.h >= groundY) {
                    player.y = groundY - player.h;
                    player.vy = 0;
                    player.jumps = 2;
                }

                spawn();

                for (let i = hazards.length - 1; i >= 0; i--) {
                    const h = hazards[i];
                    h.x -= speed;

                    const pad = 4;
                    if (
                        player.x + pad < h.x + h.w - pad &&
                        player.x + player.w - pad > h.x + pad &&
                        player.y + pad < h.y + h.h - pad &&
                        player.y + player.h - pad > h.y + pad
                    ) {
                        gameOver();
                        return;
                    }

                    if (h.x + h.w < 0) hazards.splice(i, 1);
                }

                for (let i = pickups.length - 1; i >= 0; i--) {
                    const p = pickups[i];
                    p.x -= speed;

                    const cx = player.x + player.w / 2;
                    const cy = player.y + player.h / 2;
                    if (Math.hypot(cx - p.x, cy - p.y) < player.w / 2 + p.r + 4) {
                        score += 10;
                        scoreEl.textContent = score;
                        popups.push({ x: p.x, y: p.y, text: '+10', alpha: 1 });
                        pickups.splice(i, 1);
                        continue;
                    }

                    if (p.x + p.r < 0) pickups.splice(i, 1);
                }

                for (let i = popups.length - 1; i >= 0; i--) {
                    const item = popups[i];
                    item.y -= 1.1;
                    item.alpha -= 0.025;
                    if (item.alpha <= 0) popups.splice(i, 1);
                }
            }

            function draw() {
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                // Sol
                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(0, groundY);
                ctx.lineTo(canvas.width, groundY);
                ctx.stroke();

                ctx.fillStyle = '#e2e8f0';
                const shift = (tick * speed) % 36;
                for (let x = -shift; x < canvas.width; x += 36) {
                    ctx.fillRect(x, groundY + 10, 14, 3);
                }

                // Joueur
                ctx.fillStyle = '#1d4ed8';
                ctx.beginPath();
                ctx.roundRect(player.x, player.y, player.w, player.h, 7);
                ctx.fill();

                ctx.fillStyle = '#ffffff';
                ctx.fillRect(player.x + 18, player.y + 8, 8, 6);

                // Dangers
                hazards.forEach(h => {
                    ctx.fillStyle = '#dc2626';
                    ctx.beginPath();
                    ctx.roundRect(h.x, h.y, h.w, h.h, 5);
                    ctx.fill();
                });

                // Points
                pickups.forEach(p => {
                    ctx.fillStyle = '#d97706';
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fill();
                });

                // Bonus
                popups.forEach(item => {
                    ctx.save();
                    ctx.globalAlpha = item.alpha;
                    ctx.fillStyle = '#b45309';
                    ctx.font = 'bold 14px system-ui, sans-serif';
                    ctx.fillText(item.text, item.x, item.y);
                    ctx.restore();
                });
            }

            function loop() {
                if (!running) return;
                update();
                if (running) {
                    draw();
                    rafId = requestAnimationFrame(loop);
                }
            }

            function gameOver() {
                running = false;
                if (rafId) cancelAnimationFrame(rafId);
                if (score > bestScore) {
                    bestScore = score;
                    localStorage.setItem('fsi_game_best', String(bestScore));
                    bestEl.textContent = bestScore;
                }
                finalScoreEl.textContent = `Score : ${score} | Record : ${bestScore}`;
                overlay.classList.remove('hidden');
            }

            function openGame() {
                errorPanel.style.display = 'none';
                errorIllustration.style.display = 'none';
                stage.classList.add('is-playing');
                gameWrapper.classList.add('active');
                reset();
            }

            function closeGame() {
                running = false;
                if (rafId) cancelAnimationFrame(rafId);
                gameWrapper.classList.remove('active');
                stage.classList.remove('is-playing');
                errorPanel.style.display = '';
                errorIllustration.style.display = '';
            }

            btnPlay.addEventListener('click', openGame);
            boxPlay.addEventListener('click', openGame);
            boxPlay.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openGame();
                }
            });
            btnQuit.addEventListener('click', closeGame);
            btnRestart.addEventListener('click', reset);

            canvas.addEventListener('pointerdown', (e) => {
                e.preventDefault();
                jump();
            });

            window.addEventListener('keydown', (e) => {
                if (!gameWrapper.classList.contains('active')) return;
                if (e.code === 'Space' || e.code === 'ArrowUp') {
                    e.preventDefault();
                    if (!running && !overlay.classList.contains('hidden')) {
                        reset();
                    } else {
                        jump();
                    }
                }
            });

            window.addEventListener('resize', () => {
                if (gameWrapper.classList.contains('active')) {
                    resize();
                    draw();
                }
            });
        })();
    </script>
</body>
</html>
