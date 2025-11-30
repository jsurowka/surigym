<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

$csrf = $_POST['csrf_token'] ?? null;
if (!verify_csrf_token($csrf)) {
    http_response_code(400);
    echo 'Nieprawidłowy token bezpieczeństwa.';
    exit;
}

$workoutId = isset($_POST['workout_id']) ? (int) $_POST['workout_id'] : 0;
if ($workoutId <= 0) {
    redirect('dashboard.php');
}

$stmt = $pdo->prepare('DELETE FROM workouts WHERE id = :id AND user_id = :uid');
$stmt->execute(['id' => $workoutId, 'uid' => $userId]);

redirect('dashboard.php');
