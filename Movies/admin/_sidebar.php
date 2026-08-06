<?php
/**
 * Admin sidebar partial
 * @var string $adminActive
 */
$adminActive = $adminActive ?? '';

$adminLinks = [
    'dashboard'  => ['Dashboard', BASE_URL . '/admin/index.php', 'Da'],
    'movies'     => ['Movies', BASE_URL . '/admin/movies.php', 'Mo'],
    'categories' => ['Categories', BASE_URL . '/admin/categories.php', 'Ca'],
    'comments'   => ['Comments', BASE_URL . '/admin/comments.php', 'Co'],
    'ratings'    => ['Ratings', BASE_URL . '/admin/ratings.php', 'Ra'],
];
?>
<aside class="admin-side" data-admin-side>
    <div class="admin-side-head">
        <span class="admin-side-badge">Control</span>
        <h2>Admin</h2>
        <p class="admin-side-sub">Manage your catalog</p>
    </div>
    <nav class="admin-nav" aria-label="Admin">
        <?php foreach ($adminLinks as $key => [$label, $href, $icon]): ?>
            <a class="admin-nav-link <?= $adminActive === $key ? 'active' : '' ?>" href="<?= e($href) ?>">
                <span class="admin-nav-icon" aria-hidden="true"><?= e($icon) ?></span>
                <span class="admin-nav-label"><?= e($label) ?></span>
                <span class="admin-nav-chevron" aria-hidden="true">›</span>
            </a>
        <?php endforeach; ?>
    </nav>
    <a class="admin-back" href="<?= e(BASE_URL) ?>/movies.php">
        <span aria-hidden="true">←</span> Back to site
    </a>
</aside>
