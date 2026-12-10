<?php
require_once __DIR__ . '/config.php';
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;
$forgot = isset($_GET['forgot']);
$pageTitle = 'Sign in';
include __DIR__ . '/header.php';
?>

<section class="auth-wrap">
  <div class="container auth-container">
    <div class="auth-card split-auth-card">
      <?php include __DIR__ . '/auth-brand-panel.php'; ?>
      <div class="auth-form-panel">
        <div class="auth-form-inner">
          <div class="auth-form-heading">
            <p class="auth-form-kicker">WELCOME BACK</p>
            <h1>Sign in</h1>
            <p>Students and administrators can sign in with a registered school email or school ID.</p>
          </div>

          <div id="auth-message" class="auth-messages" aria-live="polite">
            <?php if ($success): ?>
              <div class="alert alert-success" role="status"><?= e($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
              <div class="alert" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($forgot): ?>
              <div class="alert alert-info" role="status">Password reset is not available in this prototype. Please contact your campus administrator for help.</div>
            <?php endif; ?>
          </div>

          <form action="<?= BASE_URL ?>/login.php" method="post" class="form auth-login-form">
            <?= csrf_field() ?>
            <input type="hidden" name="account_type" value="student">
            <label>Email or School ID
              <input type="text" name="identifier" placeholder="Enter your email or school ID" autocomplete="username" required>
            </label>
            <div class="form-field">
              <div class="field-heading">
                <label for="signin-password">Password</label>
                <a class="small" href="<?= BASE_URL ?>/signin.php?forgot=1#auth-message">Forgot password?</a>
              </div>
              <div class="password-field">
                <input id="signin-password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required minlength="8" maxlength="128">
                <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle>
                  <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a14.8 14.8 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.8-.5"/></svg>
                </button>
              </div>
            </div>
            <label class="checkbox-label">
              <input type="checkbox" name="remember" value="1">
              <span>Remember me for 30 days</span>
            </label>
            <button class="btn btn-primary" type="submit">Sign in to account</button>
          </form>

          <p class="form-note auth-switch">Don't have an account? <a href="<?= BASE_URL ?>/signup.php">Create one free</a></p>
          <p class="form-note auth-switch">Faculty or staff? <a href="<?= BASE_URL ?>/faculty-signin.php">Sign in here</a> or <a href="<?= BASE_URL ?>/faculty-signup.php">create a faculty account</a>.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
