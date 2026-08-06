</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <strong class="brand-text"><?= e(APP_NAME) ?></strong>
            <p class="muted">Discover, rate, and manage your movie collection.</p>
        </div>
        <div class="footer-links">
            <a href="<?= e(BASE_URL) ?>/movies.php">Browse movies</a>
            <?php if (is_admin()): ?>
                <a href="<?= e(BASE_URL) ?>/admin/index.php">Admin panel</a>
            <?php endif; ?>
        </div>
        <p class="footer-copy muted">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></p>
    </div>
</footer>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
