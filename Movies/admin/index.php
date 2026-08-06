<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Admin Dashboard';
$adminActive = 'dashboard';

$stats = [
    'movies' => (int) db()->query('SELECT COUNT(*) FROM movies')->fetchColumn(),
    'categories' => (int) db()->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'comments' => (int) db()->query('SELECT COUNT(*) FROM comments')->fetchColumn(),
    'ratings' => (int) db()->query('SELECT COUNT(*) FROM ratings')->fetchColumn(),
    'users' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
];

$recent = db()->query(
    'SELECT id, title, created_at FROM movies ORDER BY created_at DESC LIMIT 5'
)->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container admin-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main" data-admin-main>
        <div class="admin-page-head">
            <div>
                <p class="admin-kicker">Overview</p>
                <h1 class="page-title">Dashboard</h1>
                <p class="muted">Manage catalog, categories, comments, and ratings.</p>
            </div>
        </div>

        <div class="stats">
            <a class="stat stat-link" href="<?= e(BASE_URL) ?>/admin/movies.php">
                <div class="num" data-count="<?= $stats['movies'] ?>">0</div>
                <div class="label">Movies</div>
            </a>
            <a class="stat stat-link" href="<?= e(BASE_URL) ?>/admin/categories.php">
                <div class="num" data-count="<?= $stats['categories'] ?>">0</div>
                <div class="label">Categories</div>
            </a>
            <a class="stat stat-link" href="<?= e(BASE_URL) ?>/admin/comments.php">
                <div class="num" data-count="<?= $stats['comments'] ?>">0</div>
                <div class="label">Comments</div>
            </a>
            <a class="stat stat-link" href="<?= e(BASE_URL) ?>/admin/ratings.php">
                <div class="num" data-count="<?= $stats['ratings'] ?>">0</div>
                <div class="label">Ratings</div>
            </a>
            <div class="stat">
                <div class="num" data-count="<?= $stats['users'] ?>">0</div>
                <div class="label">Users</div>
            </div>
        </div>

        <div class="section-head">
            <h2>Quick actions</h2>
        </div>
        <div class="admin-quick-actions">
            <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/movie-form.php">Add movie</a>
            <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/admin/categories.php">Manage categories</a>
            <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/admin/comments.php">Moderate comments</a>
            <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/admin/ratings.php">Manage ratings</a>
        </div>

        <div class="table-wrap table-wrap-interactive">
            <div class="table-toolbar">
                <strong>Recent movies</strong>
                <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/admin/movies.php">View all</a>
            </div>
            <table class="data">
                <thead>
                    <tr><th>Title</th><th>Added</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (!$recent): ?>
                    <tr>
                        <td colspan="3">
                            <div class="empty-state empty-state-rich">
                                <div class="empty-icon" aria-hidden="true">+</div>
                                <h3>No movies yet</h3>
                                <p><a href="<?= e(BASE_URL) ?>/admin/movie-form.php">Add your first movie</a> to get started.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recent as $i => $m): ?>
                        <tr class="data-row" style="--row-i: <?= $i ?>">
                            <td><strong><?= e($m['title']) ?></strong></td>
                            <td><span class="time-meta"><?= e(date('M j, Y', strtotime($m['created_at']))) ?></span></td>
                            <td>
                                <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/admin/movie-form.php?id=<?= (int) $m['id'] ?>">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
