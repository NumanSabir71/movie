<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Sign up';
$error = '';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

if (is_post()) {
    verify_csrf();
    $username = post_string('username');
    $email = post_string('email');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if ($username === '' || $email === '') {
        $error = 'Username and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif ($msg = validate_password($password)) {
        $error = $msg;
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = 'Username must be 3–50 characters (letters, numbers, underscore).';
    } else {
        try {
            $stmt = db()->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), 'user']);
            flash('success', 'Account created. Please log in.');
            redirect(BASE_URL . '/login.php');
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                $error = 'Username or email already exists.';
            } else {
                $error = 'Could not create account. Please try again.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <h1>Sign up</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input class="form-control" type="text" id="username" name="username" required value="<?= e(post_string('username')) ?>" autocomplete="username">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" required value="<?= e(post_string('email')) ?>" autocomplete="email">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="form-group">
            <label for="confirm">Confirm password</label>
            <input class="form-control" type="password" id="confirm" name="confirm" required minlength="8" autocomplete="new-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%">Create account</button>
    </form>
    <p class="text-center muted" style="margin-top:1rem">Already have an account? <a href="<?= e(BASE_URL) ?>/login.php">Login</a></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
