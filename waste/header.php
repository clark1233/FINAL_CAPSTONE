<?php
require_once __DIR__ . '/config.php';
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$user = currentUser();
$unreadCount = isLoggedIn() ? unreadNotificationCount($user['email'] ?? '') : 0;
$navAvatar = isLoggedIn() ? profileImageUrl($user['profile_image'] ?? '') : '';
$userName = trim((string)($user['name'] ?? 'Account'));
$nameParts = preg_split('/\s+/', $userName);
$firstName = $nameParts[0] ?? $userName;
$userInitials = strtoupper(mb_substr($userName, 0, 1, 'UTF-8'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? SITE_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/style.css">
</head>
<body<?= !empty($adminDashboardLayout) ? ' class="admin-dashboard-page"' : '' ?>>

<?php if (empty($adminDashboardLayout)): ?>
<header class="site-header">
  <div class="container header-inner">
    <div class="header-bar">
      <a href="<?= BASE_URL ?>/index.php" class="brand">
        <span class="brand-mark"><img src="<?= BASE_URL ?>/logo.png" alt="St. Cecilia's College logo"></span>
        <span>
          <strong><?= SITE_NAME ?></strong>
          <small><?= SCHOOL_NAME ?></small>
        </span>
      </a>
      <div class="header-mobile-actions">
        <?php if (isLoggedIn()): ?>
          <a href="<?= BASE_URL ?>/notifications.php" class="nav-icon-btn mobile-notif-btn<?= $currentScript === 'notifications.php' ? ' is-active' : '' ?>" aria-label="Notifications<?= $unreadCount > 0 ? ' (' . $unreadCount . ' unread)' : '' ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount ?></span><?php endif; ?>
          </a>
        <?php endif; ?>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Toggle navigation" data-nav-toggle>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
      </div>
    </div>

    <nav class="nav" id="site-nav" aria-label="Primary navigation">
      <div class="nav-links">
        <a href="<?= BASE_URL ?>/index.php"<?= ($currentScript === 'index.php' || $currentScript === '') ? ' class="is-active" aria-current="page"' : '' ?>>Home</a>
        <a href="<?= BASE_URL ?>/browse.php"<?= ($currentScript === 'browse.php' || $currentScript === 'listing.php') ? ' class="is-active" aria-current="page"' : '' ?>>Browse</a>
        <?php if (isLoggedIn()): ?>
          <a href="<?= BASE_URL ?>/operations.php"<?= $currentScript === 'operations.php' ? ' class="is-active" aria-current="page"' : '' ?>>My Shares</a>
          <?php if (isAdmin()): ?>
            <a href="<?= BASE_URL ?>/admin.php"<?= $currentScript === 'admin.php' ? ' class="is-active" aria-current="page"' : '' ?>>Admin</a>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="nav-utilities">
        <?php if (isLoggedIn()): ?>
          <a href="<?= BASE_URL ?>/operations.php#share-form" class="btn btn-primary btn-nav">+ Share item</a>
          <a href="<?= BASE_URL ?>/notifications.php" class="nav-icon-btn desktop-notif-btn<?= $currentScript === 'notifications.php' ? ' is-active' : '' ?>"<?= $currentScript === 'notifications.php' ? ' aria-current="page"' : '' ?> aria-label="Notifications<?= $unreadCount > 0 ? ' (' . $unreadCount . ' unread)' : '' ?>" title="Notifications">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount ?></span><?php endif; ?>
          </a>

          <details class="nav-account">
            <summary class="nav-account-trigger" aria-label="Account menu">
              <?php if ($navAvatar !== ''): ?>
                <img class="nav-avatar" src="<?= e($navAvatar) ?>" alt="" referrerpolicy="no-referrer">
              <?php else: ?>
                <span class="nav-avatar nav-avatar-initials" aria-hidden="true"><?= e($userInitials) ?></span>
              <?php endif; ?>
              <span class="nav-account-name"><?= e($firstName) ?></span>
              <svg class="nav-account-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="nav-account-menu" role="menu">
              <div class="nav-account-meta">
                <strong><?= e($userName) ?></strong>
                <small><?= e($user['email'] ?? '') ?></small>
              </div>
              <a href="<?= BASE_URL ?>/profile.php" role="menuitem"<?= $currentScript === 'profile.php' ? ' class="is-active"' : '' ?>>Profile &amp; settings</a>
              <a href="<?= BASE_URL ?>/operations.php" role="menuitem"<?= $currentScript === 'operations.php' ? ' class="is-active"' : '' ?>>My shares &amp; requests</a>
              <a href="<?= BASE_URL ?>/notifications.php" role="menuitem"<?= $currentScript === 'notifications.php' ? ' class="is-active"' : '' ?>>
                Notifications
                <?php if ($unreadCount > 0): ?><span class="notif-badge"><?= $unreadCount ?></span><?php endif; ?>
              </a>
              <?php if (isAdmin()): ?>
                <a href="<?= BASE_URL ?>/admin.php" role="menuitem">Admin dashboard</a>
              <?php endif; ?>
              <div class="nav-account-divider"></div>
              <a href="<?= BASE_URL ?>/login.php?logout=1" class="nav-signout-link" role="menuitem">Sign out</a>
            </div>
          </details>
        <?php else: ?>
          <a href="<?= BASE_URL ?>/signin.php" class="btn btn-ghost btn-nav<?= $currentScript === 'signin.php' ? ' is-active' : '' ?>"<?= $currentScript === 'signin.php' ? ' aria-current="page"' : '' ?>>Sign in</a>
          <a href="<?= BASE_URL ?>/signup.php" class="btn btn-primary btn-nav<?= $currentScript === 'signup.php' ? ' is-active' : '' ?>"<?= $currentScript === 'signup.php' ? ' aria-current="page"' : '' ?>>Join free</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>
<?php endif; ?>

<main>
