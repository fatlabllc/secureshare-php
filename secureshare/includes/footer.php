    </main>

    <footer class="site-footer">
        <div class="container">
            <p><strong><?php echo APP_NAME; ?></strong> v<?php echo APP_VERSION; ?> - Secure Secret Sharing</p>
            <p>
                Secrets are encrypted using AES-256-CBC and automatically expire after <?php echo floor(EXPIRATION_TIME / 3600); ?> hours.
            </p>
            <p>
                <a href="https://github.com/fatlabllc/secureshare-php" target="_blank" rel="noopener">View on GitHub</a> |
                <a href="<?php echo APP_URL; ?>/">Create New Secret</a>
            </p>
            <p style="margin-top: 1rem; font-size: 0.875rem; opacity: 0.8;">
                Built by <a href="https://fatlabwebsupport.com" target="_blank" rel="noopener"><strong>FatLab Web Support</strong></a> -
                Secure WordPress hosting and development for nonprofits, political organizations, and growing businesses since 2010.
            </p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="<?php echo APP_URL; ?>/js/secureshare.js"></script>
</body>
</html>
