<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Home';
$pageClass = 'page-home';

$latest = db()->query(
    'SELECT m.id, m.title, m.poster, m.release_date,
            (SELECT AVG(score) FROM ratings r WHERE r.movie_id = m.id) AS avg_score
     FROM movies m
     ORDER BY m.created_at DESC
     LIMIT 8'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <p class="hero-brand"><?= e(APP_NAME) ?></p>
        <h2>Your film collection, curated</h2>
        <p>Browse movies by category, leave ratings and comments, and manage your library from a clean admin panel.</p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/movies.php">Browse movies</a>
            <?php if (!is_logged_in()): ?>
                <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/signup.php">Create account</a>
            <?php elseif (is_admin()): ?>
                <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/admin/index.php">Open admin</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Latest additions</h2>
                <p class="muted">Fresh titles in the catalog</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/movies.php">View all</a>
        </div>

        <?php if (!$latest): ?>
            <div class="empty-state">No movies yet. <?php if (is_admin()): ?><a href="<?= e(BASE_URL) ?>/admin/movie-form.php">Add the first one</a><?php endif; ?></div>
        <?php else: ?>
            <div class="movie-grid">
                <?php foreach ($latest as $movie): ?>
                    <article class="movie-card">
                        <a href="<?= e(BASE_URL) ?>/movie-detail.php?id=<?= (int) $movie['id'] ?>">
                            <img class="poster" src="<?= e(poster_url($movie['poster'])) ?>" alt="<?= e($movie['title']) ?>">
                        </a>
                        <div class="body">
                            <h3><a href="<?= e(BASE_URL) ?>/movie-detail.php?id=<?= (int) $movie['id'] ?>"><?= e($movie['title']) ?></a></h3>
                            <div class="meta">
                                <?= $movie['release_date'] ? e(date('Y', strtotime($movie['release_date']))) : 'TBA' ?>
                            </div>
                            <?= stars_html($movie['avg_score'] !== null ? (float) $movie['avg_score'] : null) ?>
                            <div class="badge-row">
                                <?php foreach (movie_categories((int) $movie['id']) as $cat): ?>
                                    <span class="badge"><?= e($cat['name']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
