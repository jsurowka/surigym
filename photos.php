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
        $imageUrl = trim($_POST['image_url'] ?? '');
        $date = trim($_POST['date'] ?? date('Y-m-d'));
        $notes = trim($_POST['notes'] ?? '');
        if ($imageUrl === '') {
            $errors[] = 'Podaj link do zdjęcia.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO progress_photos (user_id, image_url, date, notes) VALUES (:uid, :image_url, :date, :notes)');
            $stmt->execute([
                'uid' => $userId,
                'image_url' => $imageUrl,
                'date' => $date,
                'notes' => $notes ?: null,
            ]);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare('DELETE FROM progress_photos WHERE id = :id AND user_id = :uid');
    $stmt->execute(['id' => $id, 'uid' => $userId]);
    redirect('photos.php');
}

$csrfToken = generate_csrf_token();

$listStmt = $pdo->prepare('SELECT * FROM progress_photos WHERE user_id = :uid ORDER BY date DESC');
$listStmt->execute(['uid' => $userId]);
$photos = $listStmt->fetchAll();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Before / After - Suri Gym</title>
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
                    <div class="badge-soft mb-1">Progres wizualny</div>
                    <h1 class="section-title">Galeria Before / After</h1>
                    <p class="section-subtitle">Zapisuj zdjęcia z różnych etapów swojej transformacji.</p>
                </div>
            </header>

            <section class="card mb-3">
                <div class="card-inner">
                    <h2 class="section-title" style="font-size:1.1rem;">Dodaj zdjęcie</h2>

                    <?php if ($errors): ?>
                        <div class="form-error mb-2">
                            <?php foreach ($errors as $error): ?>
                                <div><?php echo e($error); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>" />
                        <div class="grid" style="grid-template-columns: repeat(2, minmax(0,1fr)); gap:0.8rem;">
                            <div class="form-group">
                                <label class="form-label" for="image_url">Link do zdjęcia</label>
                                <input type="url" id="image_url" name="image_url" class="form-input" required />
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="date">Data</label>
                                <input type="date" id="date" name="date" class="form-input" value="<?php echo e(date('Y-m-d')); ?>" />
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="notes">Notatka (opcjonalnie)</label>
                            <textarea id="notes" name="notes" rows="3" class="form-input" style="border-radius:12px;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Dodaj zdjęcie</button>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-inner">
                    <h2 class="section-title" style="font-size:1.1rem;">Twoje zdjęcia</h2>
                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:1rem; margin-top:1rem;">
                        <?php if (!$photos): ?>
                            <p class="footer-text">Brak zdjęć. Dodaj pierwsze, aby porównać efekty za kilka tygodni.</p>
                        <?php else: ?>
                            <?php foreach ($photos as $photo): ?>
                                <article class="feature-item">
                                    <div class="footer-text" style="font-size:0.8rem; margin-bottom:0.3rem;">
                                        <?php echo e($photo['date']); ?>
                                    </div>
                                    <img src="<?php echo e($photo['image_url']); ?>" alt="Progress photo" />
                                    <?php if (!empty($photo['notes'])): ?>
                                        <p class="footer-text mt-1" style="font-size:0.8rem; white-space:pre-wrap;">
                                            <?php echo e($photo['notes']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <div class="mt-2">
                                        <a href="?delete=<?php echo (int) $photo['id']; ?>" class="btn btn-ghost" style="padding:0.2rem 0.6rem; font-size:0.75rem;" onclick="return confirm('Usunąć to zdjęcie?');">Usuń</a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
