<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Timer treningowy - Suri Gym</title>
    <link rel="stylesheet" href="css/style.css" />
</head>
<body class="app-shell">
    <div class="dashboard-layout">
        <aside class="dashboard-sidebar">
            <div class="card">
                <div class="card-inner">
                    <div class="nav-logo mb-3">
                        <span class="nav-logo-dot"></span>
                        <span>Suri Gym</span>
                    </div>
                    <nav class="footer-text">
                        <p><a href="dashboard.php">Dashboard</a></p>
                        <p><a href="progress.php">Wykres progresu</a></p>
                        <p><a href="photos.php">Before / After</a></p>
                        <p><a href="timer.php">Timer</a></p>
                        <p><a href="challenges.php">Wyzwania</a></p>
                        <p><a href="logout.php">Wyloguj</a></p>
                    </nav>
                </div>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="flex-between mb-3">
                <div>
                    <div class="badge-soft mb-1">Czas</div>
                    <h1 class="section-title">Timer treningowy</h1>
                    <p class="section-subtitle">Pomodoro dla treningu: 25 min pracy, 5 min przerwy.</p>
                </div>
            </header>

            <section class="card">
                <div class="card-inner text-center">
                    <div class="section-title" id="timer-display" style="font-size:2.4rem;">25:00</div>
                    <p class="section-subtitle" id="timer-mode">Sesja treningowa</p>
                    <div class="mt-3" style="display:flex; justify-content:center; gap:0.6rem;">
                        <button id="timer-start" class="btn btn-primary">Start</button>
                        <button id="timer-pause" class="btn btn-ghost">Pauza</button>
                        <button id="timer-reset" class="btn btn-ghost">Reset</button>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
        (function() {
            const display = document.getElementById('timer-display');
            const modeLabel = document.getElementById('timer-mode');
            const btnStart = document.getElementById('timer-start');
            const btnPause = document.getElementById('timer-pause');
            const btnReset = document.getElementById('timer-reset');

            let isWork = true;
            let remaining = 25 * 60;
            let interval = null;

            function render() {
                const m = String(Math.floor(remaining / 60)).padStart(2, '0');
                const s = String(remaining % 60).padStart(2, '0');
                display.textContent = `${m}:${s}`;
                modeLabel.textContent = isWork ? 'Sesja treningowa' : 'Przerwa';
            }

            function tick() {
                if (remaining > 0) {
                    remaining--;
                    render();
                } else {
                    isWork = !isWork;
                    remaining = isWork ? 25 * 60 : 5 * 60;
                    render();
                }
            }

            btnStart.addEventListener('click', () => {
                if (interval) return;
                interval = setInterval(tick, 1000);
            });

            btnPause.addEventListener('click', () => {
                if (interval) {
                    clearInterval(interval);
                    interval = null;
                }
            });

            btnReset.addEventListener('click', () => {
                if (interval) {
                    clearInterval(interval);
                    interval = null;
                }
                isWork = true;
                remaining = 25 * 60;
                render();
            });

            render();
        })();
    </script>
</body>
</html>
