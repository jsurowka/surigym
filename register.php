<?php
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$email = '';
$firstName = '';
$lastName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $csrf = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token($csrf)) {
        $errors[] = 'Nieprawidłowy token bezpieczeństwa. Odśwież stronę i spróbuj ponownie.';
    }

    if (!validate_email($email)) {
        $errors[] = 'Podany adres e-mail jest nieprawidłowy.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Hasło powinno mieć co najmniej 8 znaków.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Hasła nie są zgodne.';
    }

    if ($firstName === '' || $lastName === '') {
        $errors[] = 'Podaj imię i nazwisko.';
    }

    if (!$errors) {
        if (find_user_by_email($pdo, $email)) {
            $errors[] = 'Konto z takim adresem e-mail już istnieje.';
        } else {
            $created = create_user($pdo, $email, $password, $firstName, $lastName);
            if ($created) {
                $user = find_user_by_email($pdo, $email);
                if ($user) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user_name'] = $user['first_name'];
                    redirect('dashboard.php');
                }
            } else {
                $errors[] = 'Nie udało się utworzyć konta. Spróbuj ponownie później.';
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
    <title>Zarejestruj się - Suri Gym</title>
    <link rel="stylesheet" href="css/style.css" />
</head>
<body class="app-shell">
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="index.php" class="nav-logo">
                <span class="nav-logo-dot"></span>
                <span>Suri Gym</span>
            </a>
        </div>
    </header>

    <main class="section">
        <div class="container">
            <div class="card form-card">
                <div class="card-inner">
                    <h1 class="section-title">Rejestracja</h1>
                    <p class="section-subtitle">Załóż konto i zacznij śledzić swój progres treningowy.</p>

                    <?php if ($errors): ?>
                        <div class="form-error mb-3">
                            <?php foreach ($errors as $error): ?>
                                <div><?php echo e($error); ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>" />

                        <div class="form-group">
                            <label for="first_name" class="form-label">Imię</label>
                            <input
                                type="text"
                                id="first_name"
                                name="first_name"
                                class="form-input"
                                required
                                value="<?php echo e($firstName); ?>"
                            />
                        </div>

                        <div class="form-group">
                            <label for="last_name" class="form-label">Nazwisko</label>
                            <input
                                type="text"
                                id="last_name"
                                name="last_name"
                                class="form-input"
                                required
                                value="<?php echo e($lastName); ?>"
                            />
                        </div>

                        <div class="form-group">
                            <label for="email" class="form-label">E-mail</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-input"
                                required
                                value="<?php echo e($email); ?>"
                            />
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label">Hasło</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input"
                                required
                            />
                            <p class="form-help">Minimum 8 znaków. Użyj liter, cyfr i znaków specjalnych.</p>
                        </div>

                        <div class="form-group">
                            <label for="password_confirm" class="form-label">Powtórz hasło</label>
                            <input
                                type="password"
                                id="password_confirm"
                                name="password_confirm"
                                class="form-input"
                                required
                            />
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary" style="width: 100%;">Załóż konto</button>
                        </div>

                        <p class="form-help text-center">
                            Masz już konto? <a href="login.php" class="text-accent">Zaloguj się</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
