            </main>

            <footer class="footer">
                <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. Versión <?php echo APP_VERSION; ?></p>
            </footer>
        </div>
    </div>

    <script src="<?php echo APP_URL; ?>/public/js/main.js"></script>
    <?php if (isset($extraJs)): ?>
        <?php foreach ($extraJs as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
