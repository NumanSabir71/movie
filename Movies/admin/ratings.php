<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Ratings';
$adminActive = 'ratings';
$error = '';

if (is_post()) {
    verify_csrf();
    $action = post_string('action');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        db()->prepare('DELETE FROM ratings WHERE id = ?')->execute([$id]);
        flash('success', 'Rating deleted.');
        redirect(BASE_URL . '/admin/ratings.php');
    }

    if ($action === 'update' && $id > 0) {
        $score = (int) ($_POST['score'] ?? 0);
        if ($score < 1 || $score > 5) {
            $error = 'Score must be between 1 and 5.';
        } else {
            db()->prepare('UPDATE ratings SET score = ? WHERE id = ?')->execute([$score, $id]);
            flash('success', 'Rating updated.');
            redirect(BASE_URL . '/admin/ratings.php');
        }
    }

    if ($action === 'create') {
        $movieId = (int) ($_POST['movie_id'] ?? 0);
        $userId = (int) ($_POST['user_id'] ?? 0);
        $score = (int) ($_POST['score'] ?? 0);
        if ($movieId < 1 || $userId < 1 || $score < 1 || $score > 5) {
            $error = 'Movie, user, and a score of 1–5 are required.';
        } else {
            try {
                db()->prepare(
                    'INSERT INTO ratings (movie_id, user_id, score) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE score = VALUES(score), updated_at = CURRENT_TIMESTAMP'
                )->execute([$movieId, $userId, $score]);
                flash('success', 'Rating saved.');
                redirect(BASE_URL . '/admin/ratings.php');
            } catch (PDOException $e) {
                $error = 'Could not save rating.';
            }
        }
    }
}

$ratings = db()->query(
    'SELECT r.*, u.username, m.title AS movie_title
     FROM ratings r
     INNER JOIN users u ON u.id = r.user_id
     INNER JOIN movies m ON m.id = r.movie_id
     ORDER BY r.updated_at DESC'
)->fetchAll();

$movies = db()->query('SELECT id, title FROM movies ORDER BY title')->fetchAll();
$users = db()->query('SELECT id, username FROM users ORDER BY username')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$avgAll = $ratings ? round(array_sum(array_column($ratings, 'score')) / count($ratings), 1) : null;

require __DIR__ . '/../includes/header.php';
?>

<div class="container admin-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main" data-admin-main>
        <div class="admin-page-head">
            <div>
                <p class="admin-kicker">Engagement</p>
                <h1 class="page-title">Ratings</h1>
                <p class="muted">Add or update a user’s score for any movie.</p>
            </div>
            <div class="admin-mini-stats">
                <div class="admin-chip">
                    <span class="admin-chip-num" data-count="<?= count($ratings) ?>">0</span>
                    <span class="admin-chip-label">Total</span>
                </div>
                <div class="admin-chip">
                    <span class="admin-chip-num"><?= $avgAll !== null ? e((string) $avgAll) : '—' ?></span>
                    <span class="admin-chip-label">Avg score</span>
                </div>
            </div>
        </div>

        <div class="panel panel-interactive">
            <div class="panel-head">
                <h2>Add / update rating</h2>
                <span class="panel-hint">Upserts if the user already rated that movie</span>
            </div>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="post" class="admin-form" data-loading-form>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="admin-form-grid">
                    <div class="form-group">
                        <label for="movie_id">Movie</label>
                        <select class="form-control form-control-lg" id="movie_id" name="movie_id" required>
                            <option value="">Select movie</option>
                            <?php foreach ($movies as $m): ?>
                                <option value="<?= (int) $m['id'] ?>"><?= e($m['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="user_id">User</label>
                        <select class="form-control form-control-lg" id="user_id" name="user_id" required>
                            <option value="">Select user</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= e($u['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Score</label>
                    <div class="score-picker" data-score-picker>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <label class="score-option">
                                <input type="radio" name="score" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?> required>
                                <span class="score-face">
                                    <span class="score-stars"><?= str_repeat('★', $i) ?></span>
                                    <span class="score-val"><?= $i ?></span>
                                </span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg" type="submit">
                    <span class="btn-label">Save rating</span>
                    <span class="btn-spinner" aria-hidden="true"></span>
                </button>
            </form>
        </div>

        <div class="table-wrap table-wrap-interactive" style="margin-top:1.25rem">
            <div class="table-toolbar">
                <strong>All ratings</strong>
                <input type="search" class="form-control table-filter" data-table-filter placeholder="Filter by movie or user…" aria-label="Filter ratings">
            </div>
            <table class="data" data-filter-table>
                <thead>
                    <tr><th>Movie</th><th>User</th><th>Score</th><th>Updated</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (!$ratings): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state empty-state-rich">
                                <div class="empty-icon" aria-hidden="true">★</div>
                                <h3>No ratings yet</h3>
                                <p>Use the form above to add the first score, or wait for users to rate movies.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ratings as $i => $r): ?>
                        <tr class="data-row" style="--row-i: <?= $i ?>">
                            <td data-filter-text>
                                <a class="table-link" href="<?= e(BASE_URL) ?>/movie-detail.php?id=<?= (int) $r['movie_id'] ?>"><?= e($r['movie_title']) ?></a>
                            </td>
                            <td data-filter-text>
                                <span class="user-pill"><?= e($r['username']) ?></span>
                            </td>
                            <td>
                                <?php if ($editId === (int) $r['id']): ?>
                                    <form method="post" class="inline-edit-form" data-loading-form>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                        <div class="score-picker score-picker-sm" data-score-picker>
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <label class="score-option">
                                                    <input type="radio" name="score" value="<?= $s ?>" <?= (int) $r['score'] === $s ? 'checked' : '' ?> required>
                                                    <span class="score-face"><span class="score-val"><?= $s ?></span></span>
                                                </label>
                                            <?php endfor; ?>
                                        </div>
                                        <button class="btn btn-primary btn-sm" type="submit"><span class="btn-label">Save</span><span class="btn-spinner" aria-hidden="true"></span></button>
                                        <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/admin/ratings.php">Cancel</a>
                                    </form>
                                <?php else: ?>
                                    <span class="score-badge score-<?= (int) $r['score'] ?>"><?= stars_html((float) $r['score']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="time-meta"><?= e(date('M j, Y · H:i', strtotime($r['updated_at']))) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $r['id'] ?>">Edit</a>
                                    <form method="post" style="display:inline" data-loading-form>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this rating?">
                                            <span class="btn-label">Delete</span>
                                            <span class="btn-spinner" aria-hidden="true"></span>
                                        </button>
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
