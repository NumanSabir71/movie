<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Movies';

$q = trim((string) ($_GET['q'] ?? ''));
$categoryId = (int) ($_GET['category'] ?? 0);

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$sql = 'SELECT DISTINCT m.id, m.title, m.poster, m.release_date, m.description,
               (SELECT AVG(score) FROM ratings r WHERE r.movie_id = m.id) AS avg_score
        FROM movies m';
$params = [];

if ($categoryId > 0) {
    $sql .= ' INNER JOIN movie_categories mc ON mc.movie_id = m.id AND mc.category_id = ?';
    $params[] = $categoryId;
}

$where = [];
if ($q !== '') {
    $where[] = '(m.title LIKE ? OR m.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY m.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="page-title">Movies</h2>
                <p class="muted">Search and filter the catalog</p>
            </div>
        </div>

        <form class="toolbar" method="get" action="">
            <div class="form-group">
                <label for="q">Search</label>
                <input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Title or description">
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <select class="form-control" id="category" name="category">
                    <option value="0">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            <?php if ($q !== '' || $categoryId > 0): ?>
                <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/movies.php">Reset</a>
            <?php endif; ?>
        </form>

        <?php if (!$movies): ?>
            <div class="empty-state">No movies match your filters.</div>
        <?php else: ?>
            <div class="movie-grid">
                <?php foreach ($movies as $movie): ?>
                    <article class="movie-card">
                        <a href="<?= e(BASE_URL) ?>/movie-detail.php?id=<?= (int) $movie['id'] ?>">
                            <img class="poster" src="<?= e(poster_url($movie['poster'])) ?>" alt="<?= e($movie['title']) ?>">
                        </a>
                        <div class="body">
                            <h3><a href="<?= e(BASE_URL) ?>/movie-detail.php?id=<?= (int) $movie['id'] ?>"><?= e($movie['title']) ?></a></h3>
                            <div class="meta"><?= $movie['release_date'] ? e($movie['release_date']) : 'Release TBA' ?></div>
                            <?= stars_html($movie['avg_score'] !== null ? (float) $movie['avg_score'] : null) ?>
                            <p class="muted" style="font-size:.9rem;margin:.5rem 0 0"><?= e(truncate($movie['description'], 90)) ?></p>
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
