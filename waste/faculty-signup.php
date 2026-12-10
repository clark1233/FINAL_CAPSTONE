<?php
require_once __DIR__ . '/config.php';
$error = $_GET['error'] ?? null;
$pageTitle = 'Faculty & Staff Sign Up';
include __DIR__ . '/header.php';
?>

<section class="auth-wrap">
  <div class="container auth-container">
    <div class="auth-card split-auth-card">
      <?php include __DIR__ . '/auth-brand-panel.php'; ?>
      <div class="auth-form-panel">
        <div class="auth-form-inner">
          <div class="auth-form-heading">
            <p class="auth-form-kicker">JOIN THE EXCHANGE</p>
            <h1>Faculty &amp; Staff Sign Up</h1>
            <p>Create an account for St. Cecilia's faculty and staff. An administrator must approve your account before you can sign in.</p>
          </div>

          <div id="auth-message" class="auth-messages" aria-live="polite">
            <?php if ($error): ?>
              <div class="alert" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
          </div>

          <form action="<?= BASE_URL ?>/faculty-register.php" method="post" class="form auth-register-form">
            <?= csrf_field() ?>
            <label class="auth-field-full">Full Name
              <input type="text" name="name" placeholder="e.g. Maria Clara Santos" autocomplete="name" required>
            </label>
            <label class="auth-field-full">Email Address
              <input type="email" name="email" placeholder="e.g. faculty@stcecilia.edu.ph" autocomplete="email" required>
            </label>
            <div class="form-field auth-field-full">
              <div class="field-heading">
                <label for="signup-password">Password</label>
              </div>
              <div class="password-field">
                <input id="signup-password" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required minlength="8" maxlength="128" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[^A-Za-z0-9\s]).{8,}" title="Use at least 8 characters, including uppercase and lowercase letters and a special character.">
                <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle>
                  <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a14.8 14.8 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.8-.5"/></svg>
                </button>
              </div>
              <span id="signup-password-strength" class="auth-helper password-strength" aria-live="polite" aria-atomic="true">Password strength: —</span>
            </div>
            <button class="btn btn-primary" type="submit">Create faculty account</button>
          </form>

          <p class="form-note auth-switch">Already registered? <a href="<?= BASE_URL ?>/faculty-signin.php">Sign in</a></p>
          <p class="form-note auth-switch">A student? <a href="<?= BASE_URL ?>/signup.php">Create a student account</a>.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
