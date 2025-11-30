<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

$exerciseId = isset($_GET['exercise_id']) ? (int) $_GET['exercise_id'] : null;
$exerciseName = null;

if ($exerciseId) {
    $stmt = $pdo->prepare('SELECT name FROM exercises WHERE id = :id');
    $stmt->execute(['id' => $exerciseId]);
    $row = $stmt->fetch();
    if ($row) {
        $exerciseName = $row['name'];
    }
}

$dataPoints = [];
if ($exerciseId) {
    $wStmt = $pdo->prepare('SELECT w.date, we.reps
        FROM workout_exercises we
        JOIN workouts w ON w.id = we.workout_id
        WHERE w.user_id = :uid AND we.exercise_id = :eid AND w.date IS NOT NULL
        ORDER BY w.date ASC');
    $wStmt->execute(['uid' => $userId, 'eid' => $exerciseId]);
    foreach ($wStmt->fetchAll() as $row) {
        $dataPoints[] = [
            'date' => $row['date'],
            'value' => (int) $row['reps'],
        ];
    }
}
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Progres ćwiczenia - Suri Gym</title>
    <link rel="stylesheet" href="css/style.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <div class="badge-soft mb-1">Progres</div>
                    <h1 class="section-title">Wykres progresu</h1>
                    <p class="section-subtitle">Śledź jak zmienia się Twoja wydajność w wybranym ćwiczeniu.</p>
                </div>
            </header>

            <section class="card mb-3">
                <div class="card-inner">
                    <form method="get" class="grid" style="grid-template-columns: minmax(0,1fr) auto; gap:0.8rem;">
                        <div class="form-group">
                            <label class="form-label" for="exercise_id">Wybierz ćwiczenie</label>
                            <select name="exercise_id" id="exercise_id" class="form-input" required>
                                <option value="">-- wybierz --</option>
                                <?php
                                $list = $pdo->query('SELECT id, name FROM exercises ORDER BY name ASC')->fetchAll();
                                foreach ($list as $ex): ?>
                                    <option value="<?php echo (int) $ex['id']; ?>" <?php echo $exerciseId === (int) $ex['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($ex['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="align-self:end;">
                            <button type="submit" class="btn btn-primary">Pokaż</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-inner">
                    <?php if ($exerciseId && $exerciseName && $dataPoints): ?>
                        <h2 class="section-title" style="font-size:1.1rem;">Progres: <?php echo e($exerciseName); ?></h2>
                        <canvas id="progressChart" style="margin-top:1rem;"></canvas>
                        <script>
                            const ctx = document.getElementById('progressChart').getContext('2d');
                            const dataPoints = <?php echo json_encode($dataPoints, JSON_UNESCAPED_UNICODE); ?>;
                            const labels = dataPoints.map(p => p.date);
                            const values = dataPoints.map(p => p.value);
                            new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels,
                                    datasets: [{
                                        label: 'Liczba powtórzeń',
                                        data: values,
                                        borderColor: '#ffcf30',
                                        backgroundColor: 'rgba(255,207,48,0.15)',
                                        tension: 0.25,
                                        fill: true,
                                    }]
                                },
                                options: {
                                    scales: {
                                        x: { ticks: { color: '#9e9e9e' } },
                                        y: { ticks: { color: '#9e9e9e' } },
                                    },
                                    plugins: {
                                        legend: { labels: { color: '#e0e0e0' } }
                                    }
                                }
                            });
                        </script>
                    <?php elseif ($exerciseId && (!$exerciseName || !$dataPoints)): ?>
                        <p class="footer-text">Brak danych do wyświetlenia dla wybranego ćwiczenia.</p>
                    <?php else: ?>
                        <p class="footer-text">Wybierz ćwiczenie, aby zobaczyć wykres.</p>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
