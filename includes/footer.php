<?php
// ============================================================
// includes/footer.php — Global HTML Footer
// ============================================================
?>
</main><!-- /main-content -->

<footer class="ec-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="ec-brand text-white text-decoration-none" href="<?= BASE_URL ?>index.php">
                    <span class="brand-icon"><i class="bi bi-scissors"></i></span>
                    Editor<span class="brand-accent">Connect</span>
                </a>
                <p class="mt-3 text-white-50 small">
                    The premier platform connecting talented editors with clients who need world-class creative work.
                </p>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="footer-heading">Platform</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= BASE_URL ?>editors.php">Browse Editors</a></li>
                    <li><a href="<?= BASE_URL ?>register.php">Join as Editor</a></li>
                    <li><a href="<?= BASE_URL ?>register.php">Hire an Editor</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="footer-heading">Account</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= BASE_URL ?>login.php">Login</a></li>
                    <li><a href="<?= BASE_URL ?>register.php">Register</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="footer-heading">About EditorConnect</h6>
                <p class="text-white-50 small">Connecting creative professionals with clients worldwide since 2024.</p>
            </div>
        </div>
        <hr class="border-white-10 mt-4">
        <div class="row align-items-center">
            <div class="col-md-6">
                <p class="text-white-50 small mb-0">&copy; <?= date('Y') ?> EditorConnect. All rights reserved.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="text-white-50 small mb-0">Built with <i class="bi bi-heart-fill text-danger"></i> using PHP & Bootstrap 5</p>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
