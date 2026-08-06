<?php
/**
 * Shared page header
 * @var string $pageTitle
 * @var string|null $pageClass
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? APP_NAME;
$pageClass = $pageClass ?? '';
$user = current_user();
$flashError = flash('error');
$flashSuccess = flash('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="<?= e($pageClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(BASE_URL) ?>/index.php">
            <span class="brand-mark" aria-hidden="true"></span>
            <span class="brand-text"><?= e(APP_NAME) ?></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
            <span></span><span></span><span></span>
            <span class="visually-hidden">Menu</span>
        </button>
        <nav id="site-nav" class="site-nav" data-nav>
            <a href="<?= e(BASE_URL) ?>/index.php">Home</a>
            <a href="<?= e(BASE_URL) ?>/movies.php">Movies</a>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <a href="<?= e(BASE_URL) ?>/admin/index.php">Admin</a>
            <?php endif; ?>
            <?php if ($user): ?>
                <span class="nav-user">Hi, <?= e($user['username']) ?></span>
                <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/logout.php">Logout</a>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>/login.php">Login</a>
                <a class="btn btn-primary btn-sm" href="<?= e(BASE_URL) ?>/signup.php">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flashError || $flashSuccess): ?>
<div class="container flash-wrap">
    <?php if ($flashError): ?><div class="alert alert-error" role="alert"><?= e($flashError) ?></div><?php endif; ?>
    <?php if ($flashSuccess): ?><div class="alert alert-success" role="alert"><?= e($flashSuccess) ?></div><?php endif; ?>
</div>
<?php endif; ?>

<main id="main">
