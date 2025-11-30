<?php
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $csrf = $_POST['csrf_token'] ?? null;

    if (!verify_csrf_token($csrf)) {
        $errors[] = 'Nieprawidłowy token bezpieczeństwa. Odśwież stronę i spróbuj ponownie.';
    }

    if ($email === '' || $password === '') {
        $errors[] = 'Podaj adres e-mail i hasło.';
    } elseif (!validate_email($email)) {
        $errors[] = 'Podany adres e-mail jest nieprawidłowy.';
    }

    if (!$errors) {
        $user = find_user_by_email($pdo, $email);
        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Nieprawidłowy e-mail lub hasło.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['first_name'];

            if ($remember) {
                // Placeholder: tutaj można dodać bezpieczne "remember me" na cookie z tokenem
            }

            redirect('dashboard.php');
        }
    }
}

$csrfToken = generate_csrf_token();
?><!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Zaloguj się - Suri Gym</title>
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
                    <h1 class="section-title">Logowanie</h1>
                    <p class="section-subtitle">Wejdź do swojego panelu i sprawdź dzisiejszy trening.</p>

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
                        </div>

                        <div class="form-group">
                            <label class="checkbox-row">
                                <input type="checkbox" name="remember" />
                                <span>Zapamiętaj mnie na tym urządzeniu</span>
                            </label>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary" style="width: 100%;">Zaloguj się</button>
                        </div>

                        <p class="form-help text-center">
                            Nie masz konta? <a href="register.php" class="text-accent">Zarejestruj się</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
