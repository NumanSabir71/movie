<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$editing = $id > 0;
$movie = null;
$error = '';

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM movies WHERE id = ?');
    $stmt->execute([$id]);
    $movie = $stmt->fetch();
    if (!$movie) {
        flash('error', 'Movie not found.');
        redirect(BASE_URL . '/admin/movies.php');
    }
}

$pageTitle = $editing ? 'Edit Movie' : 'Add Movie';
$adminActive = 'movies';
$allCategories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$selectedCats = $editing ? array_column(movie_categories($id), 'id') : [];

if (is_post()) {
    verify_csrf();

    $title = post_string('title');
    $description = post_string('description');
    $release = post_string('release_date');
    $categoryIds = array_map('intval', $_POST['categories'] ?? []);
    $hasNewFile = !empty($_FILES['poster']['name']);

    if ($title === '' || mb_strlen($title) < 2) {
        $error = 'Title is required (min 2 characters).';
    } elseif ($description === '' || mb_strlen($description) < 10) {
        $error = 'Description must be at least 10 characters.';
    } elseif ($release !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $release)) {
        $error = 'Release date must be a valid date.';
    } elseif (!$editing && !$hasNewFile) {
        $error = 'Please add a movie poster.';
    } else {
        $existingPoster = $movie['poster'] ?? null;
        [$poster, $uploadError] = upload_poster($_FILES['poster'] ?? null, $existingPoster);

        if ($hasNewFile && $uploadError) {
            $error = $uploadError;
        } elseif (!$editing && !$poster) {
            $error = $uploadError ?: 'Please add a movie poster.';
        } else {
            $pdo = db();
            $releaseVal = $release !== '' ? $release : null;
            $userId = (int) current_user()['id'];

            try {
                $pdo->beginTransaction();

                if ($editing) {
                    $sql = $pdo->prepare(
                        'UPDATE movies SET title=?, description=?, release_date=?, poster=? WHERE id=?'
                    );
                    $sql->execute([$title, $description, $releaseVal, $poster, $id]);
                    sync_movie_categories($id, $categoryIds);
                    $pdo->commit();
                    flash('success', 'Movie updated.');
                    redirect(BASE_URL . '/admin/movies.php');
                }

                $sql = $pdo->prepare(
                    'INSERT INTO movies (title, description, release_date, poster, created_by) VALUES (?, ?, ?, ?, ?)'
                );
                $sql->execute([$title, $description, $releaseVal, $poster, $userId]);
                $newId = (int) $pdo->lastInsertId();
                sync_movie_categories($newId, $categoryIds);
                $pdo->commit();
                flash('success', 'Movie added.');
                redirect(BASE_URL . '/admin/movies.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Could not save movie. Please try again.';
            }
        }
    }

    $selectedCats = $categoryIds;
    $movie = [
        'title' => $title,
        'description' => $description,
        'release_date' => $release,
        'poster' => $movie['poster'] ?? null,
    ];
}

require __DIR__ . '/../includes/header.php';
?>

<div class="container admin-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <div class="form-wide" style="margin:0;width:100%">
            <h1><?= $editing ? 'Edit movie' : 'Add movie' ?></h1>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="title">Title</label>
                    <input class="form-control" type="text" id="title" name="title" required maxlength="200"
                           value="<?= e($movie['title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" required><?= e($movie['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="release_date">Release date</label>
                    <input class="form-control" type="date" id="release_date" name="release_date"
                           value="<?= e($movie['release_date'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Categories</label>
                    <div class="checkbox-grid">
                        <?php foreach ($allCategories as $cat): ?>
                            <label class="checkbox-item">
                                <input type="checkbox" name="categories[]" value="<?= (int) $cat['id'] ?>"
                                    <?= in_array((int) $cat['id'], array_map('intval', $selectedCats), true) ? 'checked' : '' ?>>
                                <?= e($cat['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!$allCategories): ?>
                        <p class="muted">No categories yet. <a href="<?= e(BASE_URL) ?>/admin/categories.php">Create one</a> first.</p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="poster">Poster <?= $editing ? '(leave empty to keep current)' : '' ?></label>
                    <?php if ($editing && !empty($movie['poster'])): ?>
                        <img class="thumb" src="<?= e(poster_url($movie['poster'])) ?>" alt="" style="margin-bottom:.5rem">
                    <?php endif; ?>
                    <input class="form-control" type="file" id="poster" name="poster" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $editing ? '' : 'required' ?>>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <button class="btn btn-primary" type="submit"><?= $editing ? 'Update' : 'Create' ?></button>
                    <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/admin/movies.php">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
