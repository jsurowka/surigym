<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = current_user_id();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!verify_csrf_token($csrf)) {
        $errors[] = 'Nieprawidłowy token bezpieczeństwa.';
    } else {
        $action = $_POST['action'] ?? 'create';
        $content = trim($_POST['content'] ?? '');
        if ($content === '') {
            $errors[] = 'Treść notatki nie może być pusta.';
        } else {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO notes (user_id, content) VALUES (:uid, :content)');
                $stmt->execute(['uid' => $userId, 'content' => $content]);
            } elseif ($action === 'update') {
                $id = (int) ($_POST['id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE notes SET content = :content WHERE id = :id AND user_id = :uid');
                $stmt->execute(['id' => $id, 'uid' => $userId, 'content' => $content]);
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare('DELETE FROM notes WHERE id = :id AND user_id = :uid');
    $stmt->execute(['id' => $id, 'uid' => $userId]);
    redirect('notes.php');
}

$csrfToken = generate_csrf_token();

$listStmt = $pdo->prepare('SELECT * FROM notes WHERE user_id = :uid ORDER BY created_at DESC LIMIT 10');
$listStmt->execute(['uid' => $userId]);
$notes = $listStmt->fetchAll();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Notatki - Suri Gym</title>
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
                    <div class="badge-soft mb-1">Notatki</div>
                    <h1 class="section-title">Dziennik treningowy</h1>
                    <p class="section-subtitle">Zapisuj swoje przemyślenia, odczucia po treningu i wnioski.</p>
                </div>
            </header>

            <section class="card mb-3">
                <div class="card-inner">
                    <h2 class="section-title" style="font-size:1.1rem;">Nowa notatka</h2>

                    <?php if ($errors): ?>
                        <div class="form-error mb-2">
                            <?php foreach ($errors as $error): ?>
                                <div><?php echo e($error); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>" />
                        <input type="hidden" name="action" value="create" />

                        <div class="form-group">
                            <textarea name="content" rows="5" class="form-input" style="border-radius:12px;" placeholder="Jak poszedł dzisiejszy trening? Co chcesz zapamiętać?"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Zapisz notatkę</button>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-inner">
                    <h2 class="section-title" style="font-size:1.1rem;">Ostatnie notatki</h2>

                    <div class="mt-3">
                        <?php if (!$notes): ?>
                            <p class="footer-text">Brak notatek. Zapisz pierwszą, aby śledzić swój progres mentalny.</p>
                        <?php else: ?>
                            <?php foreach ($notes as $note): ?>
                                <article class="feature-item mb-2">
                                    <div class="footer-text" style="font-size:0.8rem; margin-bottom:0.3rem;">
                                        <?php echo e($note['created_at']); ?>
                                    </div>
                                    <div style="white-space:pre-wrap; font-size:0.9rem;">
                                        <?php echo e($note['content']); ?>
                                    </div>
                                    <div class="mt-2">
                                        <a href="?delete=<?php echo (int) $note['id']; ?>" class="btn btn-ghost" style="padding:0.2rem 0.6rem; font-size:0.75rem;" onclick="return confirm('Usunąć tę notatkę?');">Usuń</a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
