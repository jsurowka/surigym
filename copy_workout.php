<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

$sourceId   = isset($_GET['source_id']) ? (int) $_GET['source_id'] : 0;
$targetDate = trim($_GET['target_date'] ?? '');

if ($sourceId <= 0 || $targetDate === '') {
    redirect('calendar.php');
}

$dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $targetDate) ?: null;
if (!$dateObj || $dateObj->format('Y-m-d') !== $targetDate) {
    redirect('calendar.php');
}

// Upewnij się, że trening źródłowy należy do użytkownika
$stmt = $pdo->prepare('SELECT * FROM workouts WHERE id = :id AND user_id = :uid');
$stmt->execute(['id' => $sourceId, 'uid' => $userId]);
$sourceWorkout = $stmt->fetch();

if (!$sourceWorkout) {
    redirect('calendar.php');
}

$exStmt = $pdo->prepare('SELECT * FROM workout_exercises WHERE workout_id = :wid ORDER BY order_position ASC');
$exStmt->execute(['wid' => $sourceId]);
$sourceExercises = $exStmt->fetchAll();

$pdo->beginTransaction();

try {
    $insertW = $pdo->prepare('INSERT INTO workouts (user_id, name, date, time, completed) VALUES (:uid, :name, :date, NULL, 0)');
    $insertW->execute([
        'uid'  => $userId,
        'name' => $sourceWorkout['name'],
        'date' => $dateObj->format('Y-m-d'),
    ]);
    $newWorkoutId = (int) $pdo->lastInsertId();

    if ($sourceExercises) {
        $insertEx = $pdo->prepare('INSERT INTO workout_exercises (workout_id, exercise_id, sets, reps, rest_seconds, order_position) VALUES (:wid, :eid, :sets, :reps, :rest, :pos)');
        foreach ($sourceExercises as $ex) {
            $insertEx->execute([
                'wid'  => $newWorkoutId,
                'eid'  => (int) $ex['exercise_id'],
                'sets' => (int) $ex['sets'],
                'reps' => (int) $ex['reps'],
                'rest' => (int) $ex['rest_seconds'],
                'pos'  => (int) $ex['order_position'],
            ]);
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
}

redirect('calendar.php?month=' . (int) $dateObj->format('n') . '&year=' . (int) $dateObj->format('Y'));
