<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    flash('error', 'Movie not found.');
    redirect(BASE_URL . '/movies.php');
}

$stmt = db()->prepare('SELECT * FROM movies WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$movie = $stmt->fetch();
if (!$movie) {
    flash('error', 'Movie not found.');
    redirect(BASE_URL . '/movies.php');
}

$pageTitle = $movie['title'];
$user = current_user();
$formError = '';

// Handle comment / rating from logged-in users
if (is_post() && is_logged_in()) {
    verify_csrf();
    $action = post_string('action');

    if ($action === 'comment') {
        $body = post_string('body');
        if ($body === '' || mb_strlen($body) < 3) {
            $formError = 'Comment must be at least 3 characters.';
        } elseif (mb_strlen($body) > 2000) {
            $formError = 'Comment is too long.';
        } else {
            $ins = db()->prepare('INSERT INTO comments (movie_id, user_id, body) VALUES (?, ?, ?)');
            $ins->execute([$id, (int) $user['id'], $body]);
            flash('success', 'Comment posted.');
            redirect(BASE_URL . '/movie-detail.php?id=' . $id . '#comments');
        }
    }

    if ($action === 'rate') {
        $score = (int) ($_POST['score'] ?? 0);
        if ($score < 1 || $score > 5) {
            $formError = 'Choose a rating from 1 to 5.';
        } else {
            $ups = db()->prepare(
                'INSERT INTO ratings (movie_id, user_id, score) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE score = VALUES(score), updated_at = CURRENT_TIMESTAMP'
            );
            $ups->execute([$id, (int) $user['id'], $score]);
            flash('success', 'Rating saved.');
            redirect(BASE_URL . '/movie-detail.php?id=' . $id . '#ratings');
        }
    }
}

$cats = movie_categories($id);
$avg = avg_rating($id);

$cStmt = db()->prepare(
    'SELECT c.*, u.username
     FROM comments c
     INNER JOIN users u ON u.id = c.user_id
     WHERE c.movie_id = ? AND c.is_approved = 1
     ORDER BY c.created_at DESC'
);
$cStmt->execute([$id]);
$comments = $cStmt->fetchAll();

$userRating = null;
if ($user) {
    $r = db()->prepare('SELECT score FROM ratings WHERE movie_id = ? AND user_id = ?');
    $r->execute([$id, (int) $user['id']]);
    $row = $r->fetch();
    $userRating = $row ? (int) $row['score'] : null;
}

$cntStmt = db()->prepare('SELECT COUNT(*) FROM ratings WHERE movie_id = ?');
$cntStmt->execute([$id]);
$countRatings = (int) $cntStmt->fetchColumn();

require __DIR__ . '/includes/header.php';
?>

<div class="container detail-layout">
    <div class="detail-poster">
        <img src="<?= e(poster_url($movie['poster'])) ?>" alt="<?= e($movie['title']) ?>">
    </div>
    <div class="detail-content">
        <h1><?= e($movie['title']) ?></h1>
        <div class="meta muted">
            <?= $movie['release_date'] ? 'Released ' . e($movie['release_date']) : 'Release date TBA' ?>
            · <?= stars_html($avg) ?>
            <?php if ($countRatings): ?> (<?= $countRatings ?> rating<?= $countRatings === 1 ? '' : 's' ?>)<?php endif; ?>
        </div>
        <div class="badge-row" style="margin: .75rem 0 1rem">
            <?php foreach ($cats as $cat): ?>
                <a class="badge" href="<?= e(BASE_URL) ?>/movies.php?category=<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></a>
            <?php endforeach; ?>
            <?php if (!$cats): ?><span class="muted">Uncategorized</span><?php endif; ?>
        </div>
        <p><?= nl2br(e($movie['description'])) ?></p>

        <?php if (is_admin()): ?>
            <div class="detail-actions">
                <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/admin/movie-form.php?id=<?= $id ?>">Edit movie</a>
            </div>
        <?php endif; ?>

        <?php if ($formError): ?><div class="alert alert-error"><?= e($formError) ?></div><?php endif; ?>

        <div class="panel" id="ratings">
            <h2>Your rating</h2>
            <?php if (!is_logged_in()): ?>
                <p class="muted"><a href="<?= e(BASE_URL) ?>/login.php">Log in</a> to rate this movie.</p>
            <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="rate">
                    <div class="star-picker" role="radiogroup" aria-label="Rating">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <input type="radio" id="score<?= $s ?>" name="score" value="<?= $s ?>" <?= $userRating === $s ? 'checked' : '' ?> required>
                            <label for="score<?= $s ?>" title="<?= $s ?> star<?= $s === 1 ? '' : 's' ?>">★</label>
                        <?php endfor; ?>
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit" style="margin-top:1rem">Save rating</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="panel" id="comments">
            <h2>Comments</h2>
            <?php if (!is_logged_in()): ?>
                <p class="muted"><a href="<?= e(BASE_URL) ?>/login.php">Log in</a> to leave a comment.</p>
            <?php else: ?>
                <form method="post" style="margin-bottom:1.25rem">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="comment">
                    <div class="form-group">
                        <label for="body">Add a comment</label>
                        <textarea class="form-control" id="body" name="body" required minlength="3" maxlength="2000" placeholder="What did you think?"></textarea>
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit">Post comment</button>
                </form>
            <?php endif; ?>

            <?php if (!$comments): ?>
                <p class="muted">No comments yet.</p>
            <?php else: ?>
                <?php foreach ($comments as $c): ?>
                    <div class="comment">
                        <div class="comment-meta"><strong><?= e($c['username']) ?></strong> · <?= e(date('M j, Y g:ia', strtotime($c['created_at']))) ?></div>
                        <div><?= nl2br(e($c['body'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
