<?php
require_once __DIR__ . '/config.php';
if (!isLoggedIn()) redirect('/signin.php?error=Please+sign+in');

$currentEmail = strtolower(currentUser()['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all_read') {
        mutateData(function (&$data) use ($currentEmail) {
            foreach ($data['notifications'] as &$n) {
                if (strtolower($n['user_email'] ?? '') === $currentEmail) {
                    $n['is_read'] = true;
                }
            }
            unset($n);
        });
        redirect('/notifications.php?msg=All+notifications+marked+as+read');
    }
    if ($action === 'mark_read' || $action === 'open') {
        $nid = (string)($_POST['id'] ?? '');
        $targetLink = mutateData(function (&$data) use ($nid, $currentEmail) {
            foreach ($data['notifications'] as &$n) {
                if ((string)($n['id'] ?? '') === $nid && strtolower($n['user_email'] ?? '') === $currentEmail) {
                    $n['is_read'] = true;
                    return (string)($n['link'] ?? '');
                }
            }
            unset($n);
            return ['__save' => false, 'result' => ''];
        });
        if ($action === 'open' && isSafeRedirectPath($targetLink)) {
            header('Location: ' . BASE_URL . $targetLink);
            exit;
        }
        redirect('/notifications.php');
    }
    redirect('/notifications.php');
}

$data = loadData();
$mine = array_values(array_filter($data['notifications'] ?? [], function ($n) use ($currentEmail) {
    return strtolower($n['user_email'] ?? '') === $currentEmail;
}));
usort($mine, function ($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});
$unread = 0;
foreach ($mine as $n) { if (empty($n['is_read'])) $unread++; }
$msg = $_GET['msg'] ?? null;

$pageTitle = 'Notifications';
include __DIR__ . '/header.php';
?>

<section class="section">
  <div class="container narrow">
    <div class="section-head">
      <p class="eyebrow">Updates</p>
      <h1>Notifications</h1>
      <p class="lead">See when someone wants to claim, buy, swap, or message you about your listings.</p>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-success" role="status"><?= e($msg) ?></div>
    <?php endif; ?>

    <div class="panel">
      <div class="notif-toolbar">
        <p class="muted"><?= $unread ?> unread notification<?= $unread === 1 ? '' : 's' ?></p>
        <?php if (!empty($mine)): ?>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-ghost btn-small">Mark all as read</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if (empty($mine)): ?>
        <div class="empty">
          <p><strong>No notifications yet.</strong></p>
          <p class="muted">You’ll be notified here when someone sends a request for your listings or replies to you.</p>
        </div>
      <?php else: ?>
        <ul class="notif-list">
          <?php foreach ($mine as $n): ?>
            <?php $isRead = !empty($n['is_read']); ?>
            <li class="notif-item <?= $isRead ? 'is-read' : 'is-unread' ?>">
              <div class="notif-main">
                <p class="notif-message"><?= e($n['message'] ?? '') ?></p>
                <p class="muted small"><?= e($n['created_at'] ?? '') ?></p>
              </div>
              <div class="notif-actions actions-cell">
                <?php if (!empty($n['link'])): ?>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="open">
                    <input type="hidden" name="id" value="<?= e((string)($n['id'] ?? '')) ?>">
                    <button type="submit" class="btn btn-primary btn-small">Open</button>
                  </form>
                <?php endif; ?>
                <?php if (!$isRead): ?>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="id" value="<?= e((string)($n['id'] ?? '')) ?>">
                    <button type="submit" class="btn btn-ghost btn-small">Mark read</button>
                  </form>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
