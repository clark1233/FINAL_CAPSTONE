</main>

<?php if (empty($adminDashboardLayout)): ?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand-col">
        <a href="<?= BASE_URL ?>/index.php" class="footer-brand">
          <span class="brand-mark"><img src="<?= BASE_URL ?>/logo.png" alt="St. Cecilia's College logo"></span>
          <span>
            <strong><?= SITE_NAME ?></strong>
            <small><?= SCHOOL_NAME ?></small>
          </span>
        </a>
        <p class="footer-tagline">A campus initiative helping Cecilians pass on textbooks, supplies, uniforms, and daily essentials so useful resources keep circulating.</p>
      </div>

      <div class="footer-col">
        <h3>Explore</h3>
        <ul>
          <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
          <li><a href="<?= BASE_URL ?>/browse.php">Browse all listings</a></li>
          <li><a href="<?= BASE_URL ?>/browse.php?type=free">Free items</a></li>
          <li><a href="<?= BASE_URL ?>/browse.php?type=reuse">Reuse &amp; Donate</a></li>
          <li><a href="<?= BASE_URL ?>/browse.php?type=swap">Swap &amp; Sell</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Community</h3>
        <ul>
          <?php if (isLoggedIn()): ?>
            <li><a href="<?= BASE_URL ?>/operations.php">Share an item</a></li>
            <li><a href="<?= BASE_URL ?>/profile.php">My profile</a></li>
            <li><a href="<?= BASE_URL ?>/notifications.php">Notifications</a></li>
            <?php if (isAdmin()): ?>
              <li><a href="<?= BASE_URL ?>/admin.php">Admin dashboard</a></li>
            <?php endif; ?>
          <?php else: ?>
            <li><a href="<?= BASE_URL ?>/signup.php">Create account</a></li>
            <li><a href="<?= BASE_URL ?>/signin.php">Sign in</a></li>
            <li><a href="<?= BASE_URL ?>/browse.php">Find resources</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <div class="footer-col footer-meetup-col">
        <h3>Campus Meetups</h3>
        <p class="footer-meetup-note">Keep exchanges safe and convenient by meeting in busy, public campus spaces:</p>
        <div class="footer-spots">
          <span>SCC Library lobby</span>
          <span>SCC Main Gate</span>
          <span>Canteen area</span>
          <span>Covered Walk</span>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> <strong><?= SCHOOL_NAME ?></strong> · <?= SITE_NAME ?></p>
      <p class="muted small">Waste less. Share more.</p>
    </div>
  </div>
</footer>
<?php endif; ?>

<script src="<?= BASE_URL ?>/js/app.js"></script>
</body>
</html>
