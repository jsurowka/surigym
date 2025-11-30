<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

$workoutId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($workoutId <= 0) {
    redirect('calendar.php');
}

// Pobierz trening i upewnij się, że należy do użytkownika
$stmt = $pdo->prepare('SELECT * FROM workouts WHERE id = :id AND user_id = :uid');
$stmt->execute(['id' => $workoutId, 'uid' => $userId]);
$workout = $stmt->fetch();

if (!$workout) {
    redirect('calendar.php');
}

// Pobierz ćwiczenia w treningu
$exStmt = $pdo->prepare('SELECT we.*, e.name AS exercise_name
    FROM workout_exercises we
    JOIN exercises e ON e.id = we.exercise_id
    WHERE we.workout_id = :wid
    ORDER BY we.order_position ASC');
$exStmt->execute(['wid' => $workoutId]);
$workoutExercises = $exStmt->fetchAll();

$allExStmt = $pdo->query('SELECT id, name FROM exercises ORDER BY name ASC');
$allExercises = $allExStmt->fetchAll();

$exerciseOptionsHtml = '';
foreach ($allExercises as $opt) {
    $exerciseOptionsHtml .= '<option value="' . (int) $opt['id'] . '">' . e($opt['name']) . '</option>';
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!verify_csrf_token($csrf)) {
        $errors[] = 'Nieprawidłowy token bezpieczeństwa.';
    } else {
        $action = $_POST['action'] ?? 'update';

        // Usuń trening
        if ($action === 'delete') {
            $dateObj = new DateTimeImmutable($workout['date']);
            $stmtDel = $pdo->prepare('DELETE FROM workouts WHERE id = :id AND user_id = :uid');
            $stmtDel->execute(['id' => $workoutId, 'uid' => $userId]);
            redirect('calendar.php?month=' . (int) $dateObj->format('n') . '&year=' . (int) $dateObj->format('Y'));
        }

        $name = trim($_POST['name'] ?? '');
        $date = trim($_POST['date'] ?? '');

        if ($name === '') {
            $errors[] = 'Podaj nazwę treningu.';
        }

        $dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $date) ?: null;
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
            $errors[] = 'Podaj poprawną datę treningu.';
        }

        $exerciseIds = $_POST['exercise_id'] ?? [];
        $setsArr     = $_POST['sets'] ?? [];
        $repsArr     = $_POST['reps'] ?? [];
        $restArr     = $_POST['rest'] ?? [];

        if (empty($exerciseIds)) {
            $errors[] = 'Trening musi zawierać przynajmniej jedno ćwiczenie.';
        }

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                if ($action === 'copy') {
                    // Utwórz nowy trening na wybraną datę z tymi samymi ćwiczeniami
                    $insertW = $pdo->prepare('INSERT INTO workouts (user_id, name, date, time, completed) VALUES (:uid, :name, :date, NULL, 0)');
                    $insertW->execute([
                        'uid'  => $userId,
                        'name' => $name,
                        'date' => $dateObj->format('Y-m-d'),
                    ]);
                    $newWorkoutId = (int) $pdo->lastInsertId();

                    $insertEx = $pdo->prepare('INSERT INTO workout_exercises (workout_id, exercise_id, sets, reps, rest_seconds, order_position) VALUES (:wid, :eid, :sets, :reps, :rest, :pos)');
                    $order = 1;
                    foreach ($exerciseIds as $idx => $eid) {
                        $eid  = (int) $eid;
                        $sets = isset($setsArr[$idx]) ? (int) $setsArr[$idx] : 3;
                        $reps = isset($repsArr[$idx]) ? (int) $repsArr[$idx] : 10;
                        $rest = isset($restArr[$idx]) ? (int) $restArr[$idx] : 60;
                        if ($eid <= 0) continue;
                        $insertEx->execute([
                            'wid'  => $newWorkoutId,
                            'eid'  => $eid,
                            'sets' => max(1, $sets),
                            'reps' => max(1, $reps),
                            'rest' => max(10, $rest),
                            'pos'  => $order++,
                        ]);
                    }
                } else {
                    // Aktualizacja istniejącego treningu
                    $updateW = $pdo->prepare('UPDATE workouts SET name = :name, date = :date WHERE id = :id AND user_id = :uid');
                    $updateW->execute([
                        'name' => $name,
                        'date' => $dateObj->format('Y-m-d'),
                        'id'   => $workoutId,
                        'uid'  => $userId,
                    ]);

                    // Nadpisz zestaw ćwiczeń
                    $pdo->prepare('DELETE FROM workout_exercises WHERE workout_id = :wid')->execute(['wid' => $workoutId]);

                    $insertEx = $pdo->prepare('INSERT INTO workout_exercises (workout_id, exercise_id, sets, reps, rest_seconds, order_position) VALUES (:wid, :eid, :sets, :reps, :rest, :pos)');
                    $order = 1;
                    foreach ($exerciseIds as $idx => $eid) {
                        $eid  = (int) $eid;
                        $sets = isset($setsArr[$idx]) ? (int) $setsArr[$idx] : 3;
                        $reps = isset($repsArr[$idx]) ? (int) $repsArr[$idx] : 10;
                        $rest = isset($restArr[$idx]) ? (int) $restArr[$idx] : 60;
                        if ($eid <= 0) continue;
                        $insertEx->execute([
                            'wid'  => $workoutId,
                            'eid'  => $eid,
                            'sets' => max(1, $sets),
                            'reps' => max(1, $reps),
                            'rest' => max(10, $rest),
                            'pos'  => $order++,
                        ]);
                    }
                }

                $pdo->commit();
                redirect('calendar.php?month=' . (int) $dateObj->format('n') . '&year=' . (int) $dateObj->format('Y'));
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Nie udało się zapisać zmian treningu.';
            }
        }
    }
}

$csrfToken = generate_csrf_token();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Edytuj trening - Suri Gym</title>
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
                    <div class="badge-soft mb-1">Edycja</div>
                    <h1 class="section-title">Edytuj trening</h1>
                    <p class="section-subtitle">Zmień nazwę, datę i parametry ćwiczeń w zaplanowanym treningu.</p>
                </div>
            </header>

            <section class="card">
                <div class="card-inner">
                    <?php if ($errors): ?>
                        <div class="form-error mb-2">
                            <?php foreach ($errors as $error): ?>
                                <div><?php echo e($error); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>" />

                        <div class="grid" style="grid-template-columns: minmax(0,1.4fr) minmax(0,1fr); gap:0.8rem;">
                            <div class="form-group">
                                <label class="form-label" for="name">Nazwa treningu</label>
                                <input type="text" id="name" name="name" class="form-input" required value="<?php echo e($workout['name']); ?>" />
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="date">Data treningu</label>
                                <input type="date" id="date" name="date" class="form-input" required value="<?php echo e($workout['date']); ?>" />
                            </div>
                        </div>

                        <div class="mt-3">
                            <h2 class="section-title" style="font-size:1.05rem;">Ćwiczenia w planie</h2>
                            <p class="section-subtitle">Możesz zmodyfikować serie, powtórzenia i przerwy.</p>

                            <div class="mt-2" id="exercises-container">
                                <?php foreach ($workoutExercises as $idx => $ex): ?>
                                    <article class="feature-item mb-2 workout-row" style="padding:0.9rem 1rem;">
                                        <div class="flex-between mb-2">
                                            <div class="form-group" style="flex:1; margin-bottom:0;">
                                                <label class="form-label">Ćwiczenie</label>
                                                <select name="exercise_id[]" class="form-input" required>
                                                    <?php foreach ($allExercises as $opt): ?>
                                                        <option value="<?php echo (int) $opt['id']; ?>" <?php echo (int) $opt['id'] === (int) $ex['exercise_id'] ? 'selected' : ''; ?>>
                                                            <?php echo e($opt['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <button type="button" class="btn btn-ghost" data-remove-row style="margin-left:0.6rem; padding:0.25rem 0.7rem; font-size:0.78rem; align-self:flex-end;">
                                                Usuń
                                            </button>
                                        </div>
                                        <div class="grid" style="grid-template-columns: repeat(3, minmax(0,1fr)); gap:0.5rem; font-size:0.82rem;">
                                            <div>
                                                <label>Serie</label>
                                                <input type="number" name="sets[]" class="form-input" min="1" max="10" value="<?php echo (int) $ex['sets']; ?>" />
                                            </div>
                                            <div>
                                                <label>Powt.</label>
                                                <input type="number" name="reps[]" class="form-input" min="1" max="50" value="<?php echo (int) $ex['reps']; ?>" />
                                            </div>
                                            <div>
                                                <label>Przerwa (s)</label>
                                                <input type="number" name="rest[]" class="form-input" min="10" max="600" value="<?php echo (int) $ex['rest_seconds']; ?>" />
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>

                            <button type="button" id="add-exercise-row" class="btn btn-ghost mt-3">Dodaj ćwiczenie</button>
                        </div>

                        <div class="form-group mt-3" style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                            <button type="submit" name="action" value="update" class="btn btn-primary">Zapisz zmiany</button>
                            <button
                                type="submit"
                                name="action"
                                value="copy"
                                class="btn btn-ghost"
                                title="Użyj wybranej daty powyżej jako daty docelowej dla kopii."
                            >
                                Skopiuj na inny dzień
                            </button>
                            <button
                                type="submit"
                                name="action"
                                value="delete"
                                class="btn btn-ghost"
                                onclick="return confirm('Na pewno usunąć ten trening?');"
                            >
                                Usuń trening
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
    <script>
        (function() {
            const container = document.getElementById('exercises-container');
            const addBtn = document.getElementById('add-exercise-row');
            if (!container || !addBtn) return;

            const templateHtml = `
                <article class="feature-item mb-2 workout-row" style="padding:0.9rem 1rem;">
                    <div class="flex-between mb-2">
                        <div class="form-group" style="flex:1; margin-bottom:0;">
                            <label class="form-label">Ćwiczenie</label>
                            <select name="exercise_id[]" class="form-input" required>
                                <?php echo $exerciseOptionsHtml; ?>
                            </select>
                        </div>
                        <button type="button" class="btn btn-ghost" data-remove-row style="margin-left:0.6rem; padding:0.25rem 0.7rem; font-size:0.78rem; align-self:flex-end;">
                            Usuń
                        </button>
                    </div>
                    <div class="grid" style="grid-template-columns: repeat(3, minmax(0,1fr)); gap:0.5rem; font-size:0.82rem;">
                        <div>
                            <label>Serie</label>
                            <input type="number" name="sets[]" class="form-input" min="1" max="10" value="3" />
                        </div>
                        <div>
                            <label>Powt.</label>
                            <input type="number" name="reps[]" class="form-input" min="1" max="50" value="10" />
                        </div>
                        <div>
                            <label>Przerwa (s)</label>
                            <input type="number" name="rest[]" class="form-input" min="10" max="600" value="60" />
                        </div>
                    </div>
                </article>
            `;

            addBtn.addEventListener('click', () => {
                const wrapper = document.createElement('div');
                wrapper.innerHTML = templateHtml.trim();
                const row = wrapper.firstElementChild;
                container.appendChild(row);
            });

            container.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-remove-row]');
                if (!btn) return;
                const row = btn.closest('.workout-row');
                if (row) {
                    row.remove();
                }
            });
        })();
    </script>
</body>
</html>
