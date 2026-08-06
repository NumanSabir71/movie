<?php
/**
 * Shared helper functions
 */

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    if (!empty($_SESSION['_flash'][$key])) {
        $msg = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $msg;
    }

    return null;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Invalid security token. Please go back and try again.');
    }
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function post_string(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function upload_poster(?array $file, ?string $existing = null): array
{
    // Returns [filename|null, error|null]
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [$existing, null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return [null, 'Image upload failed.'];
    }

    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        return [null, 'Image must be 2MB or smaller.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
        return [null, 'Only JPG, PNG, or WebP images are allowed.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT, true)) {
        return [null, 'Invalid image file extension.'];
    }

    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    $filename = 'poster_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_PATH . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return [null, 'Could not save uploaded image.'];
    }

    if ($existing && is_file(UPLOAD_PATH . '/' . $existing)) {
        @unlink(UPLOAD_PATH . '/' . $existing);
    }

    return [$filename, null];
}

function delete_poster(?string $filename): void
{
    if ($filename && is_file(UPLOAD_PATH . '/' . $filename)) {
        @unlink(UPLOAD_PATH . '/' . $filename);
    }
}

function poster_url(?string $filename): string
{
    if ($filename && is_file(UPLOAD_PATH . '/' . $filename)) {
        return UPLOAD_URL . '/' . rawurlencode($filename);
    }
    return BASE_URL . '/assets/img/poster-placeholder.svg';
}

function avg_rating(int $movieId): ?float
{
    $stmt = db()->prepare('SELECT AVG(score) AS avg_score, COUNT(*) AS total FROM ratings WHERE movie_id = ?');
    $stmt->execute([$movieId]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['total'] === 0) {
        return null;
    }
    return round((float) $row['avg_score'], 1);
}

function movie_categories(int $movieId): array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.name, c.slug
         FROM categories c
         INNER JOIN movie_categories mc ON mc.category_id = c.id
         WHERE mc.movie_id = ?
         ORDER BY c.name'
    );
    $stmt->execute([$movieId]);
    return $stmt->fetchAll();
}

function sync_movie_categories(int $movieId, array $categoryIds): void
{
    $pdo = db();
    $pdo->prepare('DELETE FROM movie_categories WHERE movie_id = ?')->execute([$movieId]);

    $categoryIds = array_unique(array_map('intval', $categoryIds));
    if (!$categoryIds) {
        return;
    }

    // Only insert IDs that actually exist
    $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
    $check = $pdo->prepare("SELECT id FROM categories WHERE id IN ($placeholders)");
    $check->execute($categoryIds);
    $valid = $check->fetchAll(PDO::FETCH_COLUMN);

    $insert = $pdo->prepare('INSERT INTO movie_categories (movie_id, category_id) VALUES (?, ?)');
    foreach ($valid as $cid) {
        $insert->execute([$movieId, (int) $cid]);
    }
}

function stars_html(?float $score): string
{
    if ($score === null) {
        return '<span class="rating-empty">No ratings yet</span>';
    }
    $full = (int) floor($score);
    $half = ($score - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    $html = '<span class="stars" aria-label="' . e((string) $score) . ' out of 5">';
    $html .= str_repeat('<span class="star filled">★</span>', $full);
    if ($half) {
        $html .= '<span class="star half">★</span>';
    }
    $html .= str_repeat('<span class="star">★</span>', $empty);
    $html .= ' <span class="rating-num">' . e(number_format($score, 1)) . '</span></span>';
    return $html;
}

function validate_password(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    return null;
}

function truncate(string $text, int $max = 90): string
{
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $max, '…');
    }
    if (strlen($text) <= $max) {
        return $text;
    }
    return substr($text, 0, max(0, $max - 1)) . '…';
}
