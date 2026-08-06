<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Comments';
$adminActive = 'comments';
$error = '';

if (is_post()) {
    verify_csrf();
    $action = post_string('action');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        db()->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
        flash('success', 'Comment deleted.');
        redirect(BASE_URL . '/admin/comments.php');
    }

    if ($action === 'toggle' && $id > 0) {
        db()->prepare('UPDATE comments SET is_approved = IF(is_approved=1,0,1) WHERE id = ?')->execute([$id]);
        flash('success', 'Comment visibility updated.');
        redirect(BASE_URL . '/admin/comments.php');
    }

    if ($action === 'update' && $id > 0) {
        $body = post_string('body');
        if (mb_strlen($body) < 3) {
            $error = 'Comment must be at least 3 characters.';
        } else {
            db()->prepare('UPDATE comments SET body = ? WHERE id = ?')->execute([$body, $id]);
            flash('success', 'Comment updated.');
            redirect(BASE_URL . '/admin/comments.php');
        }
    }

    if ($action === 'create') {
        $movieId = (int) ($_POST['movie_id'] ?? 0);
        $userId = (int) ($_POST['user_id'] ?? 0);
        $body = post_string('body');
        if ($movieId < 1 || $userId < 1 || mb_strlen($body) < 3) {
            $error = 'Movie, user, and comment body are required.';
        } else {
            db()->prepare('INSERT INTO comments (movie_id, user_id, body) VALUES (?, ?, ?)')
                ->execute([$movieId, $userId, $body]);
            flash('success', 'Comment added.');
            redirect(BASE_URL . '/admin/comments.php');
        }
    }
}

$comments = db()->query(
    'SELECT c.*, u.username, m.title AS movie_title
     FROM comments c
     INNER JOIN users u ON u.id = c.user_id
     INNER JOIN movies m ON m.id = c.movie_id
     ORDER BY c.created_at DESC'
)->fetchAll();

$movies = db()->query('SELECT id, title FROM movies ORDER BY title')->fetchAll();
$users = db()->query('SELECT id, username FROM users ORDER BY username')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);

require __DIR__ . '/../includes/header.php';
?>

<div class="container admin-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <h1 class="page-title">Comments</h1>

        <div class="panel">
            <h2>Add comment</h2>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="movie_id">Movie</label>
                    <select class="form-control" id="movie_id" name="movie_id" required>
                        <option value="">Select movie</option>
                        <?php foreach ($movies as $m): ?>
                            <option value="<?= (int) $m['id'] ?>"><?= e($m['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="user_id">User</label>
                    <select class="form-control" id="user_id" name="user_id" required>
                        <option value="">Select user</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= e($u['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="body">Comment</label>
                    <textarea class="form-control" id="body" name="body" required></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Add comment</button>
            </form>
        </div>

        <div class="table-wrap" style="margin-top:1.25rem">
            <table class="data">
                <thead>
                    <tr><th>Movie</th><th>User</th><th>Comment</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (!$comments): ?>
                    <tr><td colspan="5" class="empty-state">No comments yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($comments as $c): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL) ?>/movie-detail.php?id=<?= (int) $c['movie_id'] ?>"><?= e($c['movie_title']) ?></a></td>
                            <td><?= e($c['username']) ?></td>
                            <td>
                                <?php if ($editId === (int) $c['id']): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <textarea class="form-control" name="body" required><?= e($c['body']) ?></textarea>
                                        <div class="table-actions" style="margin-top:.4rem">
                                            <button class="btn btn-primary btn-sm" type="submit">Save</button>
                                            <a class="btn btn-ghost btn-sm" href="<?= e(BASE_URL) ?>/admin/comments.php">Cancel</a>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <?= e(truncate($c['body'], 120)) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $c['is_approved'] === 1 ? 'Visible' : 'Hidden' ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $c['id'] ?>">Edit</a>
                                    <form method="post" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $c['is_approved'] === 1 ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this comment?">Delete</button>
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
