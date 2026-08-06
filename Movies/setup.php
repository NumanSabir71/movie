<?php
/**
 * One-time setup: ensure admin password is Admin@123
 * Visit: http://localhost/movie/Movies/setup.php then delete this file.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$message = '';
$error = '';

try {
    $pdo = db();
    $hash = password_hash('Admin@123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute(['admin', 'admin@cinemahub.local']);
    $admin = $stmt->fetch();

    if ($admin) {
        $upd = $pdo->prepare('UPDATE users SET password = ?, role = ? WHERE id = ?');
        $upd->execute([$hash, 'admin', $admin['id']]);
        $message = 'Admin password reset to Admin@123. Delete setup.php now for security.';
    } else {
        $ins = $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
        $ins->execute(['admin', 'admin@cinemahub.local', $hash, 'admin']);
        $message = 'Admin account created (admin / Admin@123). Delete setup.php now for security.';
    }

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }
} catch (Throwable $e) {
    $error = 'Setup failed: ' . $e->getMessage() . ' — Import sql/schema.sql first in phpMyAdmin.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <h1>Setup</h1>
    <?php if ($error): ?><p class="alert alert-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($message): ?><p class="alert alert-success"><?= e($message) ?></p><?php endif; ?>
    <p><a class="btn btn-primary" href="<?= e(BASE_URL) ?>/login.php">Go to Login</a></p>
</main>
</body>
</html>
