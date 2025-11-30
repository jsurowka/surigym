<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

$exStmt = $pdo->query('SELECT * FROM exercises ORDER BY name ASC');
$exercises = $exStmt->fetchAll();

$categories = [];
foreach ($exercises as $ex) {
    if (!empty($ex['category'])) {
        $categories[$ex['category']] = true;
    }
}

$defaultDate = null;
if (!empty($_GET['date'])) {
    $candidate = $_GET['date'];
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $candidate);
    if ($d && $d->format('Y-m-d') === $candidate) {
        $defaultDate = $candidate;
    }
}

$wStmt = $pdo->prepare('SELECT id, name, date FROM workouts WHERE user_id = :uid ORDER BY date DESC');
$wStmt->execute(['uid' => $userId]);
$existingWorkouts = $wStmt->fetchAll();

$csrfToken = generate_csrf_token();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kreator treningu - Suri Gym</title>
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
                    <div class="badge-soft mb-1">Kreator</div>
                    <h1 class="section-title">Stwórz swój plan treningowy</h1>
                    <p class="section-subtitle">Przeciągaj ćwiczenia z bazy po lewej do swojego planu po prawej.</p>
                </div>
            </header>

            <section class="grid" style="grid-template-columns: minmax(0,1fr) minmax(0,1fr); gap:1.4rem;">
                <article class="card" id="exercise-library">
                    <div class="card-inner">
                        <h2 class="section-title" style="font-size:1.1rem;">Baza ćwiczeń</h2>
                        <div class="grid mt-3" style="grid-template-columns: minmax(0,1.2fr) minmax(0,1fr); gap:0.6rem;">
                            <div class="form-group" style="margin-bottom:0;">
                                <input type="text" id="exercise-search" class="form-input" placeholder="Szukaj ćwiczeń po nazwie..." />
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <select id="exercise-category" class="form-input">
                                    <option value="">Wszystkie kategorie</option>
                                    <?php foreach (array_keys($categories) as $cat): ?>
                                        <option value="<?php echo e($cat); ?>"><?php echo e($cat); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="footer-text mb-2" style="font-size:0.8rem;">Przeciągnij ćwiczenie, aby dodać je do planu.</div>
                        <div id="exercise-list" style="max-height:420px; overflow:auto; margin-top:0.8rem;">
                            <?php foreach ($exercises as $ex): ?>
                                <div
                                    class="feature-item"
                                    draggable="true"
                                    data-exercise-id="<?php echo (int) $ex['id']; ?>"
                                    data-exercise-name="<?php echo e($ex['name']); ?>"
                                    data-exercise-category="<?php echo e($ex['category']); ?>"
                                    style="cursor:grab; margin-bottom:0.7rem;"
                                >
                                    <div class="feature-title"><?php echo e($ex['name']); ?></div>
                                    <div class="footer-text" style="font-size:0.8rem;">
                                        Kategoria: <?php echo e($ex['category']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </article>

                <article class="card" id="workout-plan">
                    <div class="card-inner">
                        <h2 class="section-title" style="font-size:1.1rem;">Twój plan treningowy</h2>
                        <p class="section-subtitle">Przeciągnij ćwiczenia tutaj. Możesz zmieniać kolejność i parametry.</p>

                        <?php if ($existingWorkouts): ?>
                            <div class="grid mt-2" style="grid-template-columns: minmax(0,1.6fr) auto; gap:0.6rem; align-items:flex-end;">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label" for="existing-workout">Skopiuj istniejący plan</label>
                                    <select id="existing-workout" class="form-input">
                                        <option value="">Wybierz plan do skopiowania...</option>
                                        <?php foreach ($existingWorkouts as $w): ?>
                                            <option value="<?php echo (int) $w['id']; ?>">
                                                <?php echo e($w['name']); ?> (<?php echo e($w['date']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="button" id="copy-existing-workout" class="btn btn-ghost">Kopiuj na tę datę</button>
                            </div>
                        <?php endif; ?>

                        <div id="plan-dropzone" style="min-height:220px; border-radius:12px; border:1px dashed rgba(255,255,255,0.2); display:flex; flex-direction:column; align-items:stretch; justify-content:flex-start; padding:1rem; text-align:left; color:var(--text-secondary); gap:0.7rem;">
                            Przeciągnij ćwiczenia tutaj
                        </div>

                        <form id="workout-form" method="post" action="save_workout_template.php" class="mt-3">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>" />

                            <div class="grid" style="grid-template-columns: minmax(0,1.4fr) minmax(0,1fr); gap:0.8rem;">
                                <div class="form-group">
                                    <label class="form-label" for="workout-name">Nazwa szablonu treningu</label>
                                    <input type="text" id="workout-name" name="name" class="form-input" placeholder="Np. Push Day" required />
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="workout-date">Data treningu</label>
                                    <input
                                        type="date"
                                        id="workout-date"
                                        name="date"
                                        class="form-input"
                                        value="<?php echo e($defaultDate ?? date('Y-m-d')); ?>"
                                        required
                                    />
                                </div>
                            </div>

                            <input type="hidden" name="payload" id="workout-payload" />

                            <div class="flex-between mt-3">
                                <button type="button" id="assign-to-calendar" class="btn btn-ghost">Przypisz do kalendarza</button>
                                <button type="submit" class="btn btn-primary">Zapisz szablon treningu</button>
                            </div>
                        </form>
                    </div>
                </article>
            </section>
        </main>
    </div>

    <script src="js/drag-drop.js"></script>
</body>
</html>
