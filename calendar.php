<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

$month = isset($_GET['month']) ? (int) $_GET['month'] : (int) date('n');
$year  = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');

if ($month < 1 || $month > 12) {
    $month = (int) date('n');
}
if ($year < 2000 || $year > 2100) {
    $year = (int) date('Y');
}

$firstDayOfMonth = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
$daysInMonth = (int) $firstDayOfMonth->format('t');
$startWeekday = (int) $firstDayOfMonth->format('N'); // 1 (Mon) - 7 (Sun)

$copyFromId = isset($_GET['copy_from']) ? (int) $_GET['copy_from'] : 0;

$stmt = $pdo->prepare('SELECT id, date, name, time FROM workouts WHERE user_id = :uid AND date BETWEEN :from AND :to');
$stmt->execute([
    'uid'  => $userId,
    'from' => $firstDayOfMonth->format('Y-m-01'),
    'to'   => $firstDayOfMonth->format('Y-m-t'),
]);

$workoutsByDay = [];
foreach ($stmt->fetchAll() as $w) {
    $day = (int) (new DateTimeImmutable($w['date']))->format('j');
    $workoutsByDay[$day][] = $w;
}

$prevMonth = $month - 1;
$prevYear = $year;
$nextMonth = $month + 1;
$nextYear = $year;
if ($prevMonth === 0) {
    $prevMonth = 12;
    $prevYear--;
}
if ($nextMonth === 13) {
    $nextMonth = 1;
    $nextYear++;
}
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kalendarz - Suri Gym</title>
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
                    <div class="badge-soft mb-1">Planer</div>
                    <h1 class="section-title">Kalendarz treningów</h1>
                    <p class="section-subtitle">Kliknij dzień, aby dodać, edytować lub podglądnąć trening.</p>
                </div>
            </header>

            <section class="card">
                <div class="card-inner">
                    <div class="flex-between mb-3">
                        <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="btn btn-ghost">← Poprzedni</a>
                        <div class="section-title" style="font-size: 1.1rem;">
                            <?php echo e($firstDayOfMonth->format('m Y')); ?>
                        </div>
                        <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="btn btn-ghost">Następny →</a>
                    </div>

                    <?php if ($copyFromId): ?>
                        <p class="footer-text mb-2" style="font-size:0.8rem;">
                            Tryb kopiowania: wybierz dzień docelowy, aby skopiować wybrany trening.
                        </p>
                    <?php endif; ?>

                    <div class="grid" style="grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 0.4rem; font-size: 0.8rem;">
                        <?php
                        $daysNames = ['Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'Sb', 'Nd'];
                        foreach ($daysNames as $dn): ?>
                            <div class="footer-text" style="text-align: center; font-weight: 600;"><?php echo e($dn); ?></div>
                        <?php endforeach; ?>

                        <?php for ($i = 1; $i < $startWeekday; $i++): ?>
                            <div></div>
                        <?php endfor; ?>

                        <?php for ($day = 1; $day <= $daysInMonth; $day++):
                            $hasWorkout = !empty($workoutsByDay[$day]);
                            $workoutId = $hasWorkout ? (int) $workoutsByDay[$day][0]['id'] : null;
                            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                            ?>

                            <?php if ($copyFromId): ?>
                                <!-- Tryb kopiowania: kliknięcie dnia tworzy kopię treningu -->
                                <a
                                    href="copy_workout.php?source_id=<?php echo $copyFromId; ?>&target_date=<?php echo $dateStr; ?>"
                                    class="card"
                                    style="display:block; padding: 0.4rem 0.3rem; border-radius: 10px; background: rgba(18,18,18,0.95); text-align: left; border: 1px solid rgba(255,255,255,0.06);"
                                >
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <span style="font-size:0.9rem;">&nbsp;<?php echo $day; ?></span>
                                        <?php if ($hasWorkout): ?>
                                            <span style="width:8px; height:8px; border-radius:999px; background: var(--primary-color);"></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($hasWorkout): ?>
                                        <div class="footer-text" style="margin-top:0.2rem; font-size:0.7rem;">
                                            <?php echo e($workoutsByDay[$day][0]['name']); ?>
                                        </div>
                                    <?php endif; ?>
                                </a>
                            <?php else: ?>
                                <button
                                    class="card"
                                    style="padding: 0.4rem 0.3rem; border-radius: 10px; background: rgba(18,18,18,0.95); text-align: left; border: 1px solid rgba(255,255,255,0.06);"
                                    data-date="<?php echo $dateStr; ?>"
                                    <?php if ($workoutId): ?>data-workout-id="<?php echo $workoutId; ?>"<?php endif; ?>
                                >
                                    <div style="display:flex; align-items:center; justify-content:space-between;">
                                        <span style="font-size:0.9rem;"><?php echo $day; ?></span>
                                        <?php if ($hasWorkout): ?>
                                            <span style="width:8px; height:8px; border-radius:999px; background: var(--primary-color);"></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($hasWorkout): ?>
                                        <div class="footer-text" style="margin-top:0.2rem; font-size:0.7rem;">
                                            <?php echo e($workoutsByDay[$day][0]['name']); ?>
                                        </div>
                                        <div class="footer-text" style="margin-top:0.1rem; font-size:0.7rem;">
                                            <a href="?month=<?php echo $month; ?>&year=<?php echo $year; ?>&copy_from=<?php echo $workoutId; ?>" class="text-accent">Kopiuj</a>
                                        </div>
                                    <?php endif; ?>
                                </button>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
