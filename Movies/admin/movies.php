<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Manage Movies';
$adminActive = 'movies';

// Delete
if (is_post() && post_string('action') === 'delete') {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = db()->prepare('SELECT poster FROM movies WHERE id = ?');
    $stmt->execute([$id]);
    $movie = $stmt->fetch();
    if ($movie) {
        db()->prepare('DELETE FROM movies WHERE id = ?')->execute([$id]);
        delete_poster($movie['poster']);
        flash('success', 'Movie deleted.');
    }
    redirect(BASE_URL . '/admin/movies.php');
}

$movies = db()->query(
    'SELECT m.*,
            (SELECT AVG(score) FROM ratings r WHERE r.movie_id = m.id) AS avg_score,
            (SELECT COUNT(*) FROM comments c WHERE c.movie_id = m.id) AS comment_count
     FROM movies m
     ORDER BY m.created_at DESC'
)->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container admin-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="section-head">
            <h1 class="page-title">Movies</h1>
            <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/admin/movie-form.php">Add movie</a>
        </div>

        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th></th>
                        <th>Title</th>
                        <th>Categories</th>
                        <th>Rating</th>
                        <th>Comments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$movies): ?>
                    <tr><td colspan="6" class="empty-state">No movies yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($movies as $m): ?>
                        <?php $cats = movie_categories((int) $m['id']); ?>
                        <tr>
                            <td><img class="thumb" src="<?= e(poster_url($m['poster'])) ?>" alt=""></td>
                            <td>
                                <strong><?= e($m['title']) ?></strong><br>
                                <span class="muted"><?= $m['release_date'] ? e($m['release_date']) : 'TBA' ?></span>
                            </td>
                            <td>
                                <?php foreach ($cats as $c): ?>
                                    <span class="badge"><?= e($c['name']) ?></span>
                                <?php endforeach; ?>
                                <?php if (!$cats): ?><span class="muted">—</span><?php endif; ?>
                            </td>
                            <td><?= $m['avg_score'] !== null ? e(number_format((float) $m['avg_score'], 1)) : '—' ?></td>
                            <td><?= (int) $m['comment_count'] ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/movie-detail.php?id=<?= (int) $m['id'] ?>">View</a>
                                    <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/admin/movie-form.php?id=<?= (int) $m['id'] ?>">Edit</a>
                                    <form method="post" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this movie permanently?">Delete</button>
                                    </form>
                                </div>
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
