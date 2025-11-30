<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('workout-creator.php');
}

$csrf = $_POST['csrf_token'] ?? null;
if (!verify_csrf_token($csrf)) {
    http_response_code(400);
    echo 'Nieprawidłowy token bezpieczeństwa.';
    exit;
}

$name = trim($_POST['name'] ?? '');
$date = trim($_POST['date'] ?? '');
$payloadJson = $_POST['payload'] ?? '';

$errors = [];

if ($name === '') {
    $errors[] = 'Podaj nazwę treningu.';
}

$dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $date) ?: null;
if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
    $errors[] = 'Podaj poprawną datę treningu.';
}

$items = [];
if ($payloadJson !== '') {
    $decoded = json_decode($payloadJson, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $items = $decoded;
    }
}

if (empty($items)) {
    $errors[] = 'Dodaj przynajmniej jedno ćwiczenie do planu.';
}

if ($errors) {
    // Prosty fallback – można później zastąpić systemem flash messages
    http_response_code(400);
    foreach ($errors as $err) {
        echo e($err) . '<br />';
    }
    echo '<br /><a href="workout-creator.php">Wróć do kreatora</a>';
    exit;
}

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('INSERT INTO workouts (user_id, name, date, time, completed) VALUES (:uid, :name, :date, NULL, 0)');
    $stmt->execute([
        'uid'  => $userId,
        'name' => $name,
        'date' => $dateObj->format('Y-m-d'),
    ]);

    $workoutId = (int) $pdo->lastInsertId();

    $order = 1;
    $insertEx = $pdo->prepare('INSERT INTO workout_exercises (workout_id, exercise_id, sets, reps, rest_seconds, order_position) VALUES (:wid, :eid, :sets, :reps, :rest, :pos)');

    foreach ($items as $item) {
        $exerciseId = isset($item['exerciseId']) ? (int) $item['exerciseId'] : 0;
        $sets = isset($item['sets']) ? (int) $item['sets'] : 3;
        $reps = isset($item['reps']) ? (int) $item['reps'] : 10;
        $rest = isset($item['rest']) ? (int) $item['rest'] : 60;
        if ($exerciseId <= 0) {
            continue;
        }
        $insertEx->execute([
            'wid'  => $workoutId,
            'eid'  => $exerciseId,
            'sets' => max(1, $sets),
            'reps' => max(1, $reps),
            'rest' => max(10, $rest),
            'pos'  => $order++,
        ]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Nie udało się zapisać treningu.';
    exit;
}

redirect('calendar.php?month=' . (int) $dateObj->format('n') . '&year=' . (int) $dateObj->format('Y'));
