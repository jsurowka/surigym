<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!verify_csrf_token($csrf)) {
        $errors[] = 'Nieprawidłowy token bezpieczeństwa.';
    } else {
        $action = $_POST['action'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');

        if ($name === '' || $category === '') {
            $errors[] = 'Nazwa i kategoria są wymagane.';
        }

        if (!$errors) {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO exercises (name, category, description, image_url) VALUES (:name, :category, :description, :image_url)');
                $stmt->execute([
                    'name' => $name,
                    'category' => $category,
                    'description' => $description ?: null,
                    'image_url' => $imageUrl ?: null,
                ]);
            } elseif ($action === 'update') {
                $id = (int) ($_POST['id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE exercises SET name = :name, category = :category, description = :description, image_url = :image_url WHERE id = :id');
                $stmt->execute([
                    'id' => $id,
                    'name' => $name,
                    'category' => $category,
                    'description' => $description ?: null,
                    'image_url' => $imageUrl ?: null,
                ]);
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare('DELETE FROM exercises WHERE id = :id');
    $stmt->execute(['id' => $id]);
    redirect('exercises.php');
}

$csrfToken = generate_csrf_token();

$listStmt = $pdo->query('SELECT * FROM exercises ORDER BY category, name');
$exercises = $listStmt->fetchAll();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Baza ćwiczeń - Suri Gym</title>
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
                    <div class="badge-soft mb-1">Ćwiczenia</div>
                    <h1 class="section-title">Baza ćwiczeń</h1>
                    <p class="section-subtitle">Dodawaj, edytuj i zarządzaj ćwiczeniami wykorzystywanymi w planach.</p>
                </div>
            </header>

            <section class="card mb-3">
                <div class="card-inner">
                    <h2 class="section-title" style="font-size:1.1rem;">Dodaj / edytuj ćwiczenie</h2>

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

                        <div class="grid" style="grid-template-columns: repeat(2, minmax(0,1fr)); gap:0.8rem;">
                            <div class="form-group">
                                <label class="form-label" for="name">Nazwa ćwiczenia</label>
                                <input type="text" id="name" name="name" class="form-input" required />
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="category">Kategoria</label>
                                <select id="category" name="category" class="form-input" required>
                                    <option value="">Wybierz...</option>
                                    <option value="Klatka">Klatka</option>
                                    <option value="Plecy">Plecy</option>
                                    <option value="Nogi">Nogi</option>
                                    <option value="Barki">Barki</option>
                                    <option value="Biceps">Biceps</option>
                                    <option value="Triceps">Triceps</option>
                                    <option value="Brzuch">Brzuch</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="description">Opis</label>
                            <textarea id="description" name="description" rows="3" class="form-input" style="border-radius:12px;"></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="image_url">Link do zdjęcia / video (opcjonalnie)</label>
                            <input type="url" id="image_url" name="image_url" class="form-input" />
                        </div>

                        <button type="submit" class="btn btn-primary">Zapisz ćwiczenie</button>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-inner">
                    <h2 class="section-title" style="font-size:1.1rem;">Lista ćwiczeń</h2>
                    <div class="footer-text" style="font-size:0.8rem; margin-top:0.3rem;">Kliknij przycisk edycji, aby wczytać dane w formularzu (do rozbudowy w JS).</div>

                    <div class="mt-3" style="overflow-x:auto;">
                        <table style="width:100%; border-collapse:collapse; font-size:0.85rem;">
                            <thead>
                                <tr style="border-bottom:1px solid rgba(255,255,255,0.1);">
                                    <th style="text-align:left; padding:0.4rem;">Nazwa</th>
                                    <th style="text-align:left; padding:0.4rem;">Kategoria</th>
                                    <th style="text-align:left; padding:0.4rem;">Opis</th>
                                    <th style="text-align:left; padding:0.4rem;">Akcje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($exercises as $ex): ?>
                                    <tr style="border-bottom:1px solid rgba(255,255,255,0.05);">
                                        <td style="padding:0.4rem; white-space:nowrap;"><?php echo e($ex['name']); ?></td>
                                        <td style="padding:0.4rem; white-space:nowrap;"><?php echo e($ex['category']); ?></td>
                                        <td style="padding:0.4rem; max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                            <?php echo e(mb_substr($ex['description'] ?? '', 0, 80)); ?>
                                        </td>
                                        <td style="padding:0.4rem; white-space:nowrap;">
                                            <a href="?delete=<?php echo (int) $ex['id']; ?>" class="btn btn-ghost" style="padding:0.2rem 0.6rem; font-size:0.75rem;" onclick="return confirm('Usunąć to ćwiczenie?');">Usuń</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="js/script.js"></script>
</body>
</html>
