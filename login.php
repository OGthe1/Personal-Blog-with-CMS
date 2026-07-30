<?php
// ============================================================
// login.php - Admin Login
// ============================================================
// Displays a login form and authenticates the user against the
// 'users' table using password_verify() and bcrypt hashes.
// On success, sets session variables and redirects to dashboard.
// ============================================================

require_once __DIR__ . '/config.php';

// --- If already logged in, redirect to dashboard ---
if (is_logged_in()) {
    redirect('admin/dashboard.php');
}

$error = '';

// --- Handle form submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and capture input
    $username = sanitize_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? ''; // Don't sanitize passwords — they may contain special chars

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // --- Query the user by username using a prepared statement ---
        // Parameterized query prevents SQL injection
        $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = :username LIMIT 1");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // --- Authentication successful — set session variables ---
            session_regenerate_id(true); // Prevent session fixation
            $_SESSION['user_id']  = (int) $user['id'];
            $_SESSION['username'] = $user['username'];

            // Redirect to admin dashboard
            redirect('admin/dashboard.php');
        } else {
            // Generic error message — don't reveal if username or password was wrong
            $error = 'Invalid username or password.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>style.css">
</head>
<body>

    <!-- Site Header -->
    <header class="site-header">
        <div class="container">
            <a href="<?= BASE_PATH ?>" class="logo"><?= e(SITE_NAME) ?></a>
            <nav>
                <a href="<?= BASE_PATH ?>">Home</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="container">

            <div class="login-wrapper">
                <h1>Admin Login</h1>

                <?php if ($error !== ''): ?>
                    <div class="flash-message error"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= BASE_PATH ?>login.php">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= e($_POST['username'] ?? '') ?>"
                            required
                            autocomplete="username"
                        >
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                        >
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Log In</button>
                </form>
            </div>

        </div>
    </main>

    <!-- Site Footer -->
    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</p>
        </div>
    </footer>

</body>
</html>