    <script src="<?= BASE_URL ?>assets/js/main.js"></script>
    <?php if (!empty($extraJs)): ?>
        <script src="<?= BASE_URL ?>assets/js/<?= e($extraJs) ?>"></script>
    <?php endif; ?>
</body>
</html>
