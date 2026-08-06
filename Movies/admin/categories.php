<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Categories';
$adminActive = 'categories';
$error = '';
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;

if ($editId > 0) {
    $s = db()->prepare('SELECT * FROM categories WHERE id = ?');
    $s->execute([$editId]);
    $editRow = $s->fetch() ?: null;
}

if (is_post()) {
    verify_csrf();
    $action = post_string('action');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        // Junction rows cascade; category delete is enough
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        flash('success', 'Category deleted. Movie links removed automatically.');
        redirect(BASE_URL . '/admin/categories.php');
    }

    $name = post_string('name');
    $description = post_string('description');
    $id = (int) ($_POST['id'] ?? 0);

    if ($name === '' || mb_strlen($name) < 2) {
        $error = 'Category name is required (min 2 characters).';
    } else {
        $slug = slugify($name);
        try {
            if ($action === 'update' && $id > 0) {
                $stmt = db()->prepare('UPDATE categories SET name=?, slug=?, description=? WHERE id=?');
                $stmt->execute([$name, $slug, $description !== '' ? $description : null, $id]);
                flash('success', 'Category updated.');
            } else {
                // Creating a category only inserts into categories —
                // relationships are created when movies are assigned (movie_categories).
                $stmt = db()->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
                $stmt->execute([$name, $slug, $description !== '' ? $description : null]);
                flash('success', 'Category created. Assign it to movies when adding/editing a film.');
            }
            redirect(BASE_URL . '/admin/categories.php');
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                $error = 'A category with that name already exists.';
            } else {
                $error = 'Could not save category.';
            }
        }
    }

    if ($id > 0) {
        $editRow = ['id' => $id, 'name' => $name, 'description' => $description];
    }
}

$categories = db()->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM movie_categories mc WHERE mc.category_id = c.id) AS movie_count
     FROM categories c
     ORDER BY c.name'
)->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container admin-layout">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-main">
        <h1 class="page-title">Categories</h1>
        <p class="muted">Categories are independent records. Assign them to movies via the movie form (many-to-many).</p>

        <div class="panel" style="margin-top:1rem">
            <h2><?= $editRow ? 'Edit category' : 'Add category' ?></h2>
            <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editRow ? 'update' : 'create' ?>">
                <?php if ($editRow): ?>
                    <input type="hidden" name="id" value="<?= (int) $editRow['id'] ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="name">Name</label>
                    <input class="form-control" type="text" id="name" name="name" required maxlength="100"
                           value="<?= e($editRow['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description"><?= e($editRow['description'] ?? '') ?></textarea>
                </div>
                <div style="display:flex;gap:.5rem">
                    <button class="btn btn-primary" type="submit"><?= $editRow ? 'Update' : 'Create' ?></button>
                    <?php if ($editRow): ?>
                        <a class="btn btn-ghost" href="<?= e(BASE_URL) ?>/admin/categories.php">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-wrap" style="margin-top:1.25rem">
            <table class="data">
                <thead>
                    <tr><th>Name</th><th>Slug</th><th>Movies</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if (!$categories): ?>
                    <tr><td colspan="4" class="empty-state">No categories yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><strong><?= e($c['name']) ?></strong><br><span class="muted"><?= e((string) $c['description']) ?></span></td>
                            <td><code><?= e($c['slug']) ?></code></td>
                            <td><?= (int) $c['movie_count'] ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $c['id'] ?>">Edit</a>
                                    <form method="post" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this category? Links to movies will be removed.">Delete</button>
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
