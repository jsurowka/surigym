<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();
$userName = $_SESSION['user_name'] ?? 'Sportowcu';

$today = (new DateTimeImmutable('today'))->format('Y-m-d');

// Dzisiejszy trening
$todayWorkout = null;
$todayStmt = $pdo->prepare('SELECT * FROM workouts WHERE user_id = :uid AND date = :today ORDER BY time ASC LIMIT 1');
$todayStmt->execute(['uid' => $userId, 'today' => $today]);
$todayWorkout = $todayStmt->fetch() ?: null;

$todayExercises = [];
$completedExercisesCount = 0;
$totalExercisesCount = 0;

if ($todayWorkout) {
    $exStmt = $pdo->prepare('SELECT we.*, e.name AS exercise_name
        FROM workout_exercises we
        JOIN exercises e ON e.id = we.exercise_id
        WHERE we.workout_id = :wid
        ORDER BY we.order_position ASC');
    $exStmt->execute(['wid' => $todayWorkout['id']]);
    $todayExercises = $exStmt->fetchAll();
    $totalExercisesCount = count($todayExercises);
}

// Streak: kolejne dni z treningami
$streakDays = 0;
$streakStmt = $pdo->prepare('SELECT DISTINCT date FROM workouts WHERE user_id = :uid AND completed = 1 AND date IS NOT NULL ORDER BY date DESC LIMIT 30');
$streakStmt->execute(['uid' => $userId]);
$dates = $streakStmt->fetchAll(PDO::FETCH_COLUMN);

if ($dates) {
    $current = new DateTimeImmutable('today');
    foreach ($dates as $dateStr) {
        if ($dateStr === $current->format('Y-m-d')) {
            $streakDays++;
            $current = $current->modify('-1 day');
        } else {
            break;
        }
    }
}

// Quick stats
$monthStart = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');

$statsTrainingsThisMonth = 0;
$statsStmt = $pdo->prepare('SELECT COUNT(*) FROM workouts WHERE user_id = :uid AND date >= :from');
$statsStmt->execute(['uid' => $userId, 'from' => $monthStart]);
$statsTrainingsThisMonth = (int) $statsStmt->fetchColumn();

$favoriteExercise = null;
$favStmt = $pdo->prepare('SELECT e.name, COUNT(*) AS usage_count
    FROM workout_exercises we
    JOIN workouts w ON w.id = we.workout_id
    JOIN exercises e ON e.id = we.exercise_id
    WHERE w.user_id = :uid
    GROUP BY e.id
    ORDER BY usage_count DESC
    LIMIT 1');
$favStmt->execute(['uid' => $userId]);
$favRow = $favStmt->fetch();
if ($favRow) {
    $favoriteExercise = $favRow['name'];
}

$statsTotalMinutes = 0;
$durationStmt = $pdo->prepare('SELECT COUNT(*) FROM workouts WHERE user_id = :uid AND completed = 1');
$durationStmt->execute(['uid' => $userId]);
$completedWorkouts = (int) $durationStmt->fetchColumn();
$statsTotalMinutes = $completedWorkouts * 60;

$csrfToken = generate_csrf_token();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard - Suri Gym</title>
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
                    <p class="footer-text mb-3">Witaj, <?php echo e($userName); ?> 👋</p>
                    <nav class="footer-text">
                        <p><a href="dashboard.php">Dashboard</a></p>
                        <p><a href="calendar.php">Kalendarz</a></p>
                        <p><a href="workout-creator.php">Kreator treningu</a></p>
                        <p><a href="exercises.php">Baza ćwiczeń</a></p>
                        <p><a href="notes.php">Notatki</a></p>
                        <p><a href="logout.php">Wyloguj</a></p>
                    </nav>
                </div>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="flex-between mb-3">
                <div>
                    <div class="badge-soft mb-1">Twój panel</div>
                    <h1 class="section-title">Dzisiejszy przegląd</h1>
                    <p class="section-subtitle">Sprawdź dzisiejszy trening, streak i szybkie statystyki.</p>
                </div>
            </header>

            <section class="bento-grid">
                <!-- Dzisiejszy trening -->
                <article class="card">
                    <div class="card-inner">
                        <h2 class="section-title">Dzisiejszy trening</h2>
                        <p class="section-subtitle">
                            <?php if ($todayWorkout): ?>
                                <?php echo e($todayWorkout['name']); ?> &bull; <?php echo e($todayWorkout['time'] ?? ''); ?>
                            <?php else: ?>
                                Nie masz jeszcze zaplanowanego treningu na dziś.
                            <?php endif; ?>
                        </p>

                        <?php if ($todayWorkout && $todayExercises): ?>
                            <?php $totalExercisesCount = count($todayExercises); ?>
                            <?php $completedExercisesCount = 0; ?>
                            <?php $progress = $totalExercisesCount > 0 ? (int) round(($completedExercisesCount / $totalExercisesCount) * 100) : 0; ?>
                            <?php
                            $estimatedSeconds = 0;
                            foreach ($todayExercises as $ex) {
                                $sets = (int) $ex['sets'];
                                $reps = (int) $ex['reps'];
                                $rest = (int) $ex['rest_seconds'];
                                if ($sets <= 0 || $reps <= 0) {
                                    continue;
                                }
                                $workTimePerSet = max(10, $reps * 5); // ~5 sekund na powtórzenie, minimum 10s
                                $estimatedSeconds += $sets * ($workTimePerSet + max(10, $rest));
                            }
                            $estimatedMinutes = $estimatedSeconds > 0 ? (int) round($estimatedSeconds / 60) : 0;
                            ?>

                            <div class="mt-3 mb-2">
                                <div class="footer-text mb-1">Postęp: <?php echo $completedExercisesCount; ?>/<?php echo $totalExercisesCount; ?> ćwiczeń</div>
                                <div style="width: 100%; height: 6px; border-radius: 999px; background: rgba(255,255,255,0.06); overflow: hidden;">
                                    <div style="width: <?php echo $progress; ?>%; height: 100%; background: linear-gradient(90deg, #ffe88a, #ffcf30, #ff9b30);"></div>
                                </div>
                            </div>

                            <?php if ($estimatedMinutes > 0): ?>
                                <p class="footer-text mt-1">Szacowany czas trwania treningu: ok. <?php echo $estimatedMinutes; ?> min</p>
                            <?php endif; ?>

                            <ul class="pricing-features" style="margin-top: 1rem;">
                                <?php foreach ($todayExercises as $ex): ?>
                                    <li>
                                        <?php echo e($ex['exercise_name']); ?>
                                        &mdash;
                                        serie: <?php echo (int) $ex['sets']; ?>,
                                        powtórzenia: <?php echo (int) $ex['reps']; ?>,
                                        przerwa: <?php echo (int) $ex['rest_seconds']; ?>s
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        
                            <form method="post" action="complete_workout.php" class="mt-3">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>" />
                                <input type="hidden" name="workout_id" value="<?php echo (int) $todayWorkout['id']; ?>" />
                                <?php if ((int) $todayWorkout['completed'] === 1): ?>
                                    <input type="hidden" name="mode" value="uncomplete" />
                                    <button type="submit" class="btn btn-ghost">Oznacz jako nieukończony</button>
                                <?php else: ?>
                                    <input type="hidden" name="mode" value="complete" />
                                    <button type="submit" class="btn btn-primary">Oznacz jako ukończony</button>
                                <?php endif; ?>
                            </form>
                        <?php elseif ($todayWorkout): ?>
                            <p class="footer-text mt-3">Dodaj ćwiczenia do tego treningu w kreatorze, aby zobaczyć listę tutaj.</p>
                        <?php else: ?>
                            <div class="mt-3">
                                <a href="calendar.php" class="btn btn-primary">Zaplanuj trening na dziś</a>
                            </div>
                        <?php endif; ?>

                        <?php if ($todayWorkout): ?>
                            <form method="post" action="delete_workout.php" class="mt-3" onsubmit="return confirm('Na pewno usunąć dzisiejszy trening?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>" />
                                <input type="hidden" name="workout_id" value="<?php echo (int) $todayWorkout['id']; ?>" />
                                <button type="submit" class="btn btn-ghost">Usuń dzisiejszy trening</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>

                <!-- Streak + Quick stats -->
                <article class="card">
                    <div class="card-inner">
                        <h2 class="section-title">Twoja seria</h2>
                        <p class="section-subtitle">
                            <?php if ($streakDays > 0): ?>
                                🔥 Trenujesz już od <?php echo $streakDays; ?> dni z rzędu.
                            <?php else: ?>
                                Zacznij nową serię – jeden trening dziennie to dobry start.
                            <?php endif; ?>
                        </p>

                        <?php if ($streakDays >= 6): ?>
                            <p class="footer-text mt-2" style="font-size: 0.82rem; color: #ffcf30;">
                                Smart Rest Day Reminder: trenujesz już od kilku dni bez przerwy.
                                Rozważ jeden lżejszy dzień lub aktywną regenerację, aby uniknąć przetrenowania.
                            </p>
                        <?php endif; ?>

                        <div class="mt-3">
                            <div class="feature-item mb-2" style="padding: 0.9rem 1rem;">
                                <div class="feature-title">Treningi w tym miesiącu</div>
                                <div class="text-accent"><?php echo $statsTrainingsThisMonth; ?></div>
                            </div>
                            <div class="feature-item mb-2" style="padding: 0.9rem 1rem;">
                                <div class="feature-title">Łączny czas treningów (szac.)</div>
                                <div class="text-accent"><?php echo $statsTotalMinutes; ?> min</div>
                            </div>
                            <div class="feature-item" style="padding: 0.9rem 1rem;">
                                <div class="feature-title">Ulubione ćwiczenie</div>
                                <div class="text-accent">
                                    <?php echo $favoriteExercise ? e($favoriteExercise) : 'Brak danych – stwórz swój pierwszy plan.'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            </section>
        </main>
    </div>
</body>
</html>
