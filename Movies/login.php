<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Login';
$error = '';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

if (is_post()) {
    verify_csrf();
    $login = post_string('login');
    $password = (string) ($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Username/email and password are required.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            login_user($user);
            flash('success', 'Welcome back, ' . $user['username'] . '!');
            redirect($user['role'] === 'admin' ? BASE_URL . '/admin/index.php' : BASE_URL . '/movies.php');
        }
        $error = 'Invalid username/email or password.';
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <h1>Login</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="login">Username or email</label>
            <input class="form-control" type="text" id="login" name="login" required value="<?= e(post_string('login')) ?>" autocomplete="username">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%">Sign in</button>
    </form>
    <p class="text-center muted" style="margin-top:1rem">No account? <a href="<?= e(BASE_URL) ?>/signup.php">Sign up</a></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
