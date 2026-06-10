

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        window.SHOP = {
            base: '<?= BASE_URL ?>',
            loggedIn: <?= function_exists('is_logged_in') && is_logged_in() ? 'true' : 'false' ?>
        };
    </script>
    <script src="<?= BASE_URL ?>/assets/js/shop.js"></script>
</body>
</html>
