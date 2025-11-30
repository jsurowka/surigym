<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

$challenges = [
    [
        'id' => 1,
        'title' => '100 pompek w tym tygodniu',
        'description' => 'Rozłóż na 7 dni lub zrób jednego dnia – Ty decydujesz.',
        'target' => 100,
    ],
    [
        'id' => 2,
        'title' => '5 treningów w tygodniu',
        'description' => 'Odznaczaj każdy zakończony trening.',
        'target' => 5,
    ],
];

$progress = [];
foreach ($challenges as $ch) {
    $progress[$ch['id']] = random_int(0, $ch['target']);
}
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Wyzwania - Suri Gym</title>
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
                    <div class="badge-soft mb-1">Społeczność</div>
                    <h1 class="section-title">Tablica wyzwań</h1>
                    <p class="section-subtitle">Dołącz do prostych wyzwań i utrzymuj motywację.</p>
                </div>
            </header>

            <section class="card">
                <div class="card-inner">
                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
                        <?php foreach ($challenges as $c):
                            $value = $progress[$c['id']] ?? 0;
                            $pct = min(100, (int) round($value / max(1, $c['target']) * 100));
                            ?>
                            <article class="feature-item">
                                <div class="feature-title"><?php echo e($c['title']); ?></div>
                                <p class="feature-desc mb-2"><?php echo e($c['description']); ?></p>
                                <div class="footer-text" style="font-size:0.8rem;">
                                    Progres: <?php echo $value; ?>/<?php echo $c['target']; ?> (<?php echo $pct; ?>%)
                                </div>
                                <div style="width: 100%; height: 6px; border-radius: 999px; background: rgba(255,255,255,0.06); overflow: hidden; margin-top:0.4rem;">
                                    <div style="width: <?php echo $pct; ?>%; height: 100%; background: linear-gradient(90deg, #ffe88a, #ffcf30, #ff9b30);"></div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
