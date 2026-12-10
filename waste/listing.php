<?php
require_once __DIR__ . '/config.php';

$data = loadData();
$id = (string)($_GET['id'] ?? '');
$item = null;
foreach ($data['items'] ?? [] as $candidate) {
    if ((string)($candidate['id'] ?? '') === $id) {
        $item = $candidate;
        break;
    }
}

$current = currentUser();
$currentEmail = strtolower($current['email'] ?? '');
$isOwner = $item && isLoggedIn() && (strtolower($item['owner'] ?? '') === $currentEmail);
$canViewHidden = $isOwner || isAdmin();
if (!$item || (($item['status'] ?? 'active') !== 'active' && !$canViewHidden)) {
    http_response_code(404);
    $pageTitle = 'Listing not available';
    include __DIR__ . '/header.php';
    ?>
    <section class="section">
      <div class="container narrow">
        <div class="empty">
          <p><strong>Listing not available.</strong></p>
          <p class="muted">This listing may have been removed, hidden, or the link may be incorrect.</p>
          <p style="margin-top:1rem;"><a href="<?= BASE_URL ?>/browse.php" class="btn btn-primary">Back to Browse</a></p>
        </div>
      </div>
    </section>
    <?php include __DIR__ . '/footer.php'; exit; ?>
<?php }

function requestActionLabel($type) {
    if ($type === 'Sell') return 'Request to buy';
    if ($type === 'Free' || $type === 'Donate') return 'Claim this item';
    if ($type === 'Swap') return 'Propose a swap';
    return 'Request this item';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) redirect('/signin.php?error=Please+sign+in');
    verify_csrf();

    $action = $_POST['action'] ?? '';
    $me = currentUser();
    $meEmail = strtolower($me['email'] ?? '');
    $meName = $me['name'] ?? ($me['email'] ?? 'User');

    if ($action === 'create_request') {
        $body = cleanText($_POST['message'] ?? '', 1000);
        if ($body === '') redirect('/listing.php?id=' . urlencode($id) . '&error=Please+enter+a+message');
        $reqQtyRaw = (int)($_POST['requested_qty'] ?? 1);

        $outcome = mutateData(function (&$d) use ($id, $me, $meEmail, $meName, $body, $reqQtyRaw) {
            $item = null;
            foreach ($d['items'] ?? [] as $candidate) {
                if ((string)($candidate['id'] ?? '') === $id) { $item = $candidate; break; }
            }
            if (!$item) return ['__save' => false, 'result' => 'not_found'];
            $ownerEmail = strtolower($item['owner'] ?? '');
            if ($meEmail === $ownerEmail) return ['__save' => false, 'result' => 'own_listing'];
            if (($item['status'] ?? 'active') !== 'active') return ['__save' => false, 'result' => 'unavailable'];

            foreach ($d['requests'] ?? [] as $r) {
                if ((string)($r['item_id'] ?? '') === $id && strtolower($r['requester_email'] ?? '') === $meEmail && !in_array($r['status'] ?? 'pending', ['declined', 'cancelled'], true)) {
                    return ['__save' => false, 'result' => 'duplicate'];
                }
            }

            $availQty = max(1, (int)($item['quantity'] ?? 1));
            $reqQty = max(1, min($availQty, $reqQtyRaw));
            $itemType = $item['type'] ?? '';
            $itemTitle = $item['title'] ?? 'Listing';
            $reqId = generateUniqueId();

            $d['requests'][] = [
                'id' => $reqId,
                'item_id' => (string)($item['id'] ?? $id),
                'item_title' => $itemTitle,
                'item_type' => $itemType,
                'requested_qty' => $reqQty,
                'owner_email' => $item['owner'] ?? '',
                'requester_email' => $me['email'] ?? '',
                'requester_name' => $meName,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'messages' => [[
                    'sender_email' => $me['email'] ?? '',
                    'sender_name' => $meName,
                    'body' => $body,
                    'created_at' => date('Y-m-d H:i:s'),
                ]],
            ];

            appendActivityToData($d, 'request_created', 'New request for listing: ' . $itemTitle, (string)($item['id'] ?? $id));
            $actionWord = 'requested';
            if ($itemType === 'Sell') $actionWord = 'requested to buy';
            elseif ($itemType === 'Swap') $actionWord = 'proposed a swap for';
            elseif ($itemType === 'Free' || $itemType === 'Donate') $actionWord = 'wants to claim';
            appendNotificationToData($d, $item['owner'] ?? '', $meName . ' ' . $actionWord . ' your item: "' . $itemTitle . '".', '/listing.php?id=' . urlencode($id), 'request_created');
            return 'ok';
        });

        if ($outcome === 'not_found') redirect('/browse.php');
        if ($outcome === 'own_listing') redirect('/listing.php?id=' . urlencode($id) . '&error=You+cannot+request+your+own+listing');
        if ($outcome === 'unavailable') redirect('/listing.php?id=' . urlencode($id) . '&error=This+listing+is+not+available');
        if ($outcome === 'duplicate') redirect('/listing.php?id=' . urlencode($id) . '&error=You+already+have+an+active+request+for+this+item');
        redirect('/listing.php?id=' . urlencode($id) . '&msg=Request+sent');
    }

    if ($action === 'send_message') {
        $requestId = (string)($_POST['request_id'] ?? '');
        $body = cleanText($_POST['message'] ?? '', 1000);
        if ($body === '') redirect('/listing.php?id=' . urlencode($id) . '&error=Message+cannot+be+empty');

        $outcome = mutateData(function (&$d) use ($id, $requestId, $me, $meEmail, $meName, $body) {
            foreach ($d['requests'] as &$r) {
                if ((string)($r['id'] ?? '') !== $requestId || (string)($r['item_id'] ?? '') !== $id) continue;
                $isReqOwner = strtolower($r['owner_email'] ?? '') === $meEmail;
                $isRequester = strtolower($r['requester_email'] ?? '') === $meEmail;
                if (!$isReqOwner && !$isRequester && !isAdmin()) {
                    return ['__save' => false, 'result' => 'forbidden'];
                }
                if (in_array($r['status'] ?? 'pending', ['declined', 'cancelled', 'completed'], true)) {
                    return ['__save' => false, 'result' => 'closed'];
                }
                if (!isset($r['messages']) || !is_array($r['messages'])) $r['messages'] = [];
                $r['messages'][] = [
                    'sender_email' => $me['email'] ?? '',
                    'sender_name' => $meName,
                    'body' => $body,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                $recipientEmail = $isReqOwner ? ($r['requester_email'] ?? '') : ($r['owner_email'] ?? '');
                $title = $r['item_title'] ?? 'Listing';
                appendActivityToData($d, 'request_message', 'Message sent for listing: ' . $title, $requestId);
                appendNotificationToData($d, $recipientEmail, $meName . ' sent you a message about "' . $title . '".', '/listing.php?id=' . urlencode($id), 'request_message');
                return 'ok';
            }
            unset($r);
            return ['__save' => false, 'result' => 'not_found'];
        });

        if ($outcome === 'ok') redirect('/listing.php?id=' . urlencode($id) . '&msg=Message+sent');
        if ($outcome === 'closed') redirect('/listing.php?id=' . urlencode($id) . '&error=This+request+thread+is+closed');
        redirect('/listing.php?id=' . urlencode($id) . '&error=Unable+to+send+message');
    }

    if ($action === 'update_status') {
        $requestId = (string)($_POST['request_id'] ?? '');
        $newStatus = (string)($_POST['status'] ?? '');

        $outcome = mutateData(function (&$d) use ($id, $requestId, $newStatus, $meEmail) {
            foreach ($d['requests'] as &$r) {
                if ((string)($r['id'] ?? '') !== $requestId || (string)($r['item_id'] ?? '') !== $id) continue;
                $currentStatus = $r['status'] ?? 'pending';
                if (in_array($currentStatus, ['declined', 'cancelled', 'completed'], true)) {
                    return ['__save' => false, 'result' => 'closed'];
                }

                $isReqOwner = strtolower($r['owner_email'] ?? '') === $meEmail;
                $isRequester = strtolower($r['requester_email'] ?? '') === $meEmail;
                $canManage = $isReqOwner || isAdmin();
                $allowed = false;

                if ($currentStatus === 'pending') {
                    if ($canManage && in_array($newStatus, ['accepted', 'declined', 'completed'], true)) $allowed = true;
                    if (($isRequester || isAdmin()) && $newStatus === 'cancelled') $allowed = true;
                } elseif ($currentStatus === 'accepted') {
                    if ($canManage && in_array($newStatus, ['completed', 'released'], true)) $allowed = true;
                    if (($isRequester || isAdmin()) && $newStatus === 'cancelled') $allowed = true;
                }

                if (!$allowed) {
                    return ['__save' => false, 'result' => 'forbidden'];
                }

                $itemIdx = null;
                foreach (($d['items'] ?? []) as $ii => $it) {
                    if ((string)($it['id'] ?? '') === (string)($r['item_id'] ?? $id)) {
                        $itemIdx = $ii;
                        break;
                    }
                }
                if ($newStatus === 'accepted' && $itemIdx !== null && ($d['items'][$itemIdx]['status'] ?? 'active') !== 'active') {
                    return ['__save' => false, 'result' => 'unavailable'];
                }

                $reqQty = max(1, (int)($r['requested_qty'] ?? 1));
                $itemTitle = ($itemIdx !== null ? ($d['items'][$itemIdx]['title'] ?? '') : '') ?: ($r['item_title'] ?? 'Listing');

                if ($newStatus === 'accepted') {
                    $r['status'] = 'accepted';
                    if ($itemIdx !== null) {
                        $availQty = max(1, (int)($d['items'][$itemIdx]['quantity'] ?? 1));
                        if ($availQty > $reqQty) {
                            $d['items'][$itemIdx]['quantity'] = (string)($availQty - $reqQty);
                            $r['qty_deducted'] = $reqQty;
                        } else {
                            $d['items'][$itemIdx]['status'] = 'reserved';
                            $r['qty_reserved_full'] = true;
                            foreach ($d['requests'] as &$other) {
                                if ((string)($other['id'] ?? '') === $requestId) continue;
                                if ((string)($other['item_id'] ?? '') === (string)($r['item_id'] ?? $id) && ($other['status'] ?? 'pending') === 'pending') {
                                    $other['status'] = 'declined';
                                    appendNotificationToData($d, $other['requester_email'] ?? '', 'Another request was accepted for "' . $itemTitle . '". Your request was closed.', '/listing.php?id=' . urlencode((string)($r['item_id'] ?? $id)), 'request_auto_declined');
                                }
                            }
                            unset($other);
                        }
                    }
                } elseif ($newStatus === 'released' || ($currentStatus === 'accepted' && $newStatus === 'cancelled')) {
                    $r['status'] = ($newStatus === 'released') ? 'declined' : 'cancelled';
                    if ($itemIdx !== null) {
                        if (!empty($r['qty_reserved_full']) && ($d['items'][$itemIdx]['status'] ?? '') === 'reserved') {
                            $d['items'][$itemIdx]['status'] = 'active';
                        } elseif (!empty($r['qty_deducted'])) {
                            $d['items'][$itemIdx]['quantity'] = (string)(max(1, (int)($d['items'][$itemIdx]['quantity'] ?? 1)) + (int)$r['qty_deducted']);
                            if (($d['items'][$itemIdx]['status'] ?? '') === 'reserved') {
                                $d['items'][$itemIdx]['status'] = 'active';
                            }
                        }
                    }
                } elseif ($newStatus === 'completed') {
                    $r['status'] = 'completed';
                    if ($itemIdx !== null) {
                        $itType = $d['items'][$itemIdx]['type'] ?? ($r['item_type'] ?? '');
                        $doneStatus = ($itType === 'Sell') ? 'sold' : 'claimed';
                        if ($currentStatus === 'pending') {
                            $availQty = max(1, (int)($d['items'][$itemIdx]['quantity'] ?? 1));
                            if ($availQty > $reqQty) {
                                $d['items'][$itemIdx]['quantity'] = (string)($availQty - $reqQty);
                            } else {
                                $d['items'][$itemIdx]['status'] = $doneStatus;
                            }
                        } elseif (!empty($r['qty_reserved_full']) || ($d['items'][$itemIdx]['status'] ?? '') === 'reserved') {
                            $d['items'][$itemIdx]['status'] = $doneStatus;
                        }
                    }
                } else {
                    $r['status'] = $newStatus;
                }

                $recipientEmail = $isReqOwner ? ($r['requester_email'] ?? '') : ($r['owner_email'] ?? '');
                $statusText = ($newStatus === 'released') ? 'released back to available' : $newStatus;
                appendActivityToData($d, 'request_status_changed', 'Request status set to ' . $r['status'] . ' for listing: ' . $itemTitle, $requestId);
                appendNotificationToData($d, $recipientEmail, 'Request for "' . $itemTitle . '" was updated to ' . $statusText . '.', '/listing.php?id=' . urlencode((string)($r['item_id'] ?? $id)), 'request_status');
                return 'ok';
            }
            unset($r);
            return ['__save' => false, 'result' => 'not_found'];
        });

        if ($outcome === 'ok') redirect('/listing.php?id=' . urlencode($id) . '&msg=Status+updated');
        if ($outcome === 'unavailable') redirect('/listing.php?id=' . urlencode($id) . '&error=This+listing+is+no+longer+available');
        if ($outcome === 'closed') redirect('/listing.php?id=' . urlencode($id) . '&error=This+request+is+already+closed');
        redirect('/listing.php?id=' . urlencode($id) . '&error=Unable+to+update+status');
    }

    redirect('/listing.php?id=' . urlencode($id));
}

$data = loadData();
$item = null;
foreach ($data['items'] ?? [] as $candidate) {
    if ((string)($candidate['id'] ?? '') === $id) { $item = $candidate; break; }
}
$ownerEmailRaw = $item['owner'] ?? '';
$ownerName = '';
$ownerProfileImage = '';
foreach ($data['users'] ?? [] as $u) {
    if (strtolower($u['email'] ?? '') === strtolower($ownerEmailRaw)) { $ownerName = $u['name'] ?? ''; $ownerProfileImage = $u['profile_image'] ?? ''; break; }
}
$ownerCompleted = ($ownerEmailRaw !== '') ? completedExchangeCount($ownerEmailRaw, $data) : 0;
$ownerDisplayName = $ownerName !== '' ? $ownerName : ($ownerEmailRaw !== '' ? $ownerEmailRaw : 'St. Cecilia\'s Campus Exchange');
$ownerInitial = strtoupper(mb_substr(trim($ownerDisplayName), 0, 1, 'UTF-8'));
$status = $item['status'] ?? 'active';
$type = $item['type'] ?? '';
$category = trim((string)($item['category'] ?? ''));
$price = trim((string)($item['price'] ?? ''));
$qty = max(1, (int)($item['quantity'] ?? 1));
$description = trim((string)($item['description'] ?? ''));
$meetupLocation = trim((string)($item['meetup_location'] ?? ''));
$imageSrc = assetUrl($item['image'] ?? '');
$pageTitle = $item['title'] ?? 'Listing details';
$msg = $_GET['msg'] ?? null;
$error = $_GET['error'] ?? null;

$allItemRequests = array_values(array_filter($data['requests'] ?? [], function ($r) use ($id) {
    return (string)($r['item_id'] ?? '') === $id;
}));
$myActiveRequest = null;
$myPastRequests = [];
if (isLoggedIn() && !$isOwner) {
    foreach ($allItemRequests as $r) {
        if (strtolower($r['requester_email'] ?? '') !== $currentEmail) continue;
        if (in_array($r['status'] ?? 'pending', ['declined', 'cancelled'], true)) {
            $myPastRequests[] = $r;
        } else {
            $myActiveRequest = $r;
        }
    }
}

$relatedItems = array_values(array_filter($data['items'] ?? [], function ($cand) use ($id) {
    return (string)($cand['id'] ?? '') !== $id && ($cand['status'] ?? 'active') === 'active';
}));
usort($relatedItems, function ($a, $b) use ($category) {
    $aSame = strcasecmp((string)($a['category'] ?? ''), $category) === 0 ? 0 : 1;
    $bSame = strcasecmp((string)($b['category'] ?? ''), $category) === 0 ? 0 : 1;
    return $aSame <=> $bSame;
});
$relatedItems = array_slice($relatedItems, 0, 3);

$actionLabel = requestActionLabel($type);
include __DIR__ . '/header.php';
?>

<section class="section listing-section">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= BASE_URL ?>/index.php">Home</a>
      <span aria-hidden="true">/</span>
      <a href="<?= BASE_URL ?>/browse.php">Browse</a>
      <?php if ($category !== ''): ?>
        <span aria-hidden="true">/</span>
        <a href="<?= BASE_URL ?>/browse.php?category=<?= urlencode($category) ?>"><?= e($category) ?></a>
      <?php endif; ?>
      <span aria-hidden="true">/</span>
      <span class="breadcrumb-current" aria-current="page"><?= e($item['title'] ?? 'Listing') ?></span>
    </nav>

    <?php if ($msg): ?><div class="alert alert-success" role="status"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

    <div class="listing-detail">
      <div class="listing-detail-media">
        <?php if ($status !== 'active'): ?>
          <span class="listing-status-ribbon status-badge status-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span>
        <?php endif; ?>
        <?php if ($imageSrc !== ''): ?>
          <img src="<?= e($imageSrc) ?>" alt="<?= e($item['title'] ?? 'Listing image') ?>" referrerpolicy="no-referrer" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'card-img-placeholder listing-detail-placeholder',textContent:'Image unavailable'}))">
        <?php else: ?>
          <div class="card-img-placeholder listing-detail-placeholder" aria-hidden="true">No photo provided</div>
        <?php endif; ?>
      </div>

      <div class="listing-detail-body panel">
        <div class="listing-detail-top">
          <div class="card-meta">
            <span class="tag tag-<?= e(strtolower($type)) ?>"><?= e($type) ?></span>
            <span class="card-category"><?= e($category) ?></span>
          </div>
          <span class="status-badge status-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span>
        </div>

        <h1 class="page-title"><?= e($item['title'] ?? '') ?></h1>
        <?php if ($type === 'Sell' && $price !== ''): ?>
          <p class="price listing-detail-price">₱<?= e($price) ?></p>
        <?php endif; ?>
        <?php if ($description !== ''): ?>
          <p class="listing-description"><?= nl2br(e($description)) ?></p>
        <?php endif; ?>

        <div class="listing-facts">
          <div class="listing-fact">
            <span class="listing-fact-label">Condition</span>
            <strong><?= e($item['condition'] ?? '—') ?></strong>
          </div>
          <div class="listing-fact">
            <span class="listing-fact-label">Quantity</span>
            <strong><?= (int)$qty ?> available</strong>
          </div>
          <div class="listing-fact">
            <span class="listing-fact-label">Meetup spot</span>
            <strong><?= e($meetupLocation !== '' ? $meetupLocation : 'Coordinate on campus') ?></strong>
          </div>
          <?php if (!empty($item['created_at'])): ?>
            <div class="listing-fact">
              <span class="listing-fact-label">Posted</span>
              <strong><?= e($item['created_at']) ?></strong>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($ownerName !== '' || $ownerEmailRaw !== ''): ?>
          <div class="listing-owner-card">
            <?php $oAvatar = assetUrl($ownerProfileImage); ?>
            <?php if ($oAvatar !== ''): ?>
              <img class="listing-owner-avatar" src="<?= e($oAvatar) ?>" alt="" referrerpolicy="no-referrer">
            <?php else: ?>
              <span class="listing-owner-avatar listing-owner-initials" aria-hidden="true"><?= e($ownerInitial) ?></span>
            <?php endif; ?>
            <div class="listing-owner-meta">
              <span class="listing-owner-label">Shared by</span>
              <strong><?= e($ownerDisplayName) ?></strong>
            </div>
            <?php if ($ownerCompleted > 0): ?>
              <span class="listing-owner-badge"><?= (int)$ownerCompleted ?> completed exchange<?= $ownerCompleted === 1 ? '' : 's' ?></span>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="hero-actions listing-detail-actions">
          <?php if ($isOwner): ?>
            <a href="<?= BASE_URL ?>/operations.php?edit=<?= urlencode((string)($item['id'] ?? '')) ?>" class="btn btn-primary">Edit listing</a>
            <a href="#claim-section" class="btn btn-ghost">View requests (<?= count($allItemRequests) ?>)</a>
          <?php elseif (isLoggedIn()): ?>
            <a href="#claim-section" class="btn btn-primary"><?= $myActiveRequest ? 'View my request' : e($actionLabel) ?></a>
            <a href="<?= BASE_URL ?>/browse.php" class="btn btn-ghost">Back to listings</a>
            <?php if (!isAdmin()): ?>
              <a href="<?= BASE_URL ?>/report-user.php?listing=<?= urlencode((string)($item['id'] ?? '')) ?>" class="btn btn-ghost">Report user</a>
            <?php endif; ?>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/signin.php" class="btn btn-primary">Sign in to request</a>
            <a href="<?= BASE_URL ?>/browse.php" class="btn btn-ghost">Back to listings</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="panel request-panel" id="claim-section">
      <div class="request-panel-head">
        <div>
          <p class="eyebrow">Campus coordination</p>
          <h2>Claim &amp; communication</h2>
        </div>
        <?php if ($meetupLocation !== ''): ?>
          <span class="count-chip">Meetup: <?= e($meetupLocation) ?></span>
        <?php endif; ?>
      </div>

      <?php if (!isLoggedIn()): ?>
        <p class="muted">Sign in with your St. Cecilia's account to <?= e(strtolower($actionLabel)) ?> and message the owner safely.</p>
        <div class="hero-actions request-actions-top">
          <a href="<?= BASE_URL ?>/signin.php" class="btn btn-primary">Sign in</a>
          <a href="<?= BASE_URL ?>/signup.php" class="btn btn-ghost">Create account</a>
        </div>

      <?php elseif ($isOwner): ?>
        <p class="muted">Review requests for this listing and coordinate campus handoffs with interested students below.</p>
        <?php if (empty($allItemRequests)): ?>
          <div class="empty request-empty"><p><strong>No requests yet.</strong></p><p class="muted">When someone claims or requests this item, their message will appear here.</p></div>
        <?php else: ?>
          <div class="request-list">
            <?php foreach (array_reverse($allItemRequests) as $r): ?>
              <?php
                $rStatus = $r['status'] ?? 'pending';
                $msgs = $r['messages'] ?? [];
                $rQty = max(1, (int)($r['requested_qty'] ?? 1));
                $isClosed = in_array($rStatus, ['declined', 'cancelled', 'completed'], true);
              ?>
              <div class="request-card">
                <div class="request-head">
                  <div>
                    <strong><?= e($r['requester_name'] ?? $r['requester_email'] ?? 'Student') ?></strong>
                    <p class="muted small">Requested on <?= e($r['created_at'] ?? '') ?><?php if ($rQty > 1): ?> · Qty: <?= (int)$rQty ?><?php endif; ?></p>
                  </div>
                  <span class="status-badge status-<?= e($rStatus) ?>"><?= e(ucfirst($rStatus)) ?></span>
                </div>
                <div class="thread">
                  <?php foreach ($msgs as $m): ?>
                    <?php $mineMsg = strtolower($m['sender_email'] ?? '') === $currentEmail; ?>
                    <div class="message <?= $mineMsg ? 'mine' : '' ?>">
                      <div class="message-meta"><strong><?= e($m['sender_name'] ?? 'User') ?></strong> · <?= e($m['created_at'] ?? '') ?></div>
                      <div><?= nl2br(e($m['body'] ?? '')) ?></div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <?php if (!$isClosed): ?>
                  <form method="post" class="form request-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send_message">
                    <input type="hidden" name="request_id" value="<?= e($r['id'] ?? '') ?>">
                    <label>Reply
                      <textarea name="message" rows="3" required placeholder="Write a message to coordinate pickup, payment, or swap details..."></textarea>
                    </label>
                    <button type="submit" class="btn btn-primary btn-small">Send message</button>
                  </form>
                  <div class="request-actions">
                    <?php if ($rStatus === 'pending'): ?>
                      <form method="post" class="inline-form">
                        <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="request_id" value="<?= e($r['id'] ?? '') ?>"><input type="hidden" name="status" value="accepted"><button type="submit" class="btn btn-ghost btn-small">Accept</button>
                      </form>
                      <form method="post" class="inline-form">
                        <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="request_id" value="<?= e($r['id'] ?? '') ?>"><input type="hidden" name="status" value="declined"><button type="submit" class="btn btn-danger btn-small">Decline</button>
                      </form>
                    <?php elseif ($rStatus === 'accepted'): ?>
                      <form method="post" class="inline-form">
                        <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="request_id" value="<?= e($r['id'] ?? '') ?>"><input type="hidden" name="status" value="released"><button type="submit" class="btn btn-danger btn-small">Release reservation</button>
                      </form>
                    <?php endif; ?>
                    <?php if (in_array($rStatus, ['pending', 'accepted'], true)): ?>
                      <form method="post" class="inline-form">
                        <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="request_id" value="<?= e($r['id'] ?? '') ?>"><input type="hidden" name="status" value="completed"><button type="submit" class="btn btn-ghost btn-small">Mark completed</button>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      <?php else: ?>
        <?php if ($myActiveRequest): ?>
          <?php
            $rStatus = $myActiveRequest['status'] ?? 'pending';
            $msgs = $myActiveRequest['messages'] ?? [];
            $rQty = max(1, (int)($myActiveRequest['requested_qty'] ?? 1));
          ?>
          <p class="muted">Your request status: <span class="status-badge status-<?= e($rStatus) ?>"><?= e(ucfirst($rStatus)) ?></span><?php if ($rQty > 1): ?> · Qty: <?= (int)$rQty ?><?php endif; ?></p>
          <p class="muted small">Use the messages below to coordinate with <strong><?= e($ownerName ?: 'the owner') ?></strong>.</p>
          <div class="request-card request-card-spaced">
            <div class="thread">
              <?php foreach ($msgs as $m): ?>
                <?php $mineMsg = strtolower($m['sender_email'] ?? '') === $currentEmail; ?>
                <div class="message <?= $mineMsg ? 'mine' : '' ?>">
                  <div class="message-meta"><strong><?= e($m['sender_name'] ?? 'User') ?></strong> · <?= e($m['created_at'] ?? '') ?></div>
                  <div><?= nl2br(e($m['body'] ?? '')) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if ($rStatus !== 'completed'): ?>
              <form method="post" class="form request-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="send_message">
                <input type="hidden" name="request_id" value="<?= e($myActiveRequest['id'] ?? '') ?>">
                <label>Send a message
                  <textarea name="message" rows="3" required placeholder="Reply to coordinate details..."></textarea>
                </label>
                <button type="submit" class="btn btn-primary btn-small">Send message</button>
              </form>
              <div class="request-actions">
                <form method="post" class="inline-form">
                  <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="request_id" value="<?= e($myActiveRequest['id'] ?? '') ?>"><input type="hidden" name="status" value="cancelled"><button type="submit" class="btn btn-ghost btn-small">Cancel request</button>
                </form>
              </div>
            <?php else: ?>
              <p class="muted small request-note">This exchange has been marked as completed.</p>
            <?php endif; ?>
          </div>
        <?php elseif (($item['status'] ?? 'active') === 'active'): ?>
          <div class="safety-tip">
            <strong>Campus meetup reminder:</strong> Coordinate pickup in open, familiar campus spaces<?php if ($meetupLocation !== ''): ?> like <strong><?= e($meetupLocation) ?></strong><?php endif; ?> and inspect items in person before swapping or paying.
          </div>
          <p class="muted">Send a request to <strong><?= e($ownerName ?: 'the owner') ?></strong> to coordinate pickup, payment, or swap details.</p>
          <form method="post" class="form request-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_request">
            <?php if ($qty > 1): ?>
              <label>Quantity needed (<?= (int)$qty ?> available)
                <input type="number" name="requested_qty" value="1" min="1" max="<?= (int)$qty ?>" required>
              </label>
            <?php endif; ?>
            <label>Message
              <textarea name="message" rows="4" required placeholder="Hi, I'm interested in this item. When and where on campus can we meet?"></textarea>
            </label>
            <button type="submit" class="btn btn-primary"><?= e($actionLabel) ?></button>
          </form>
        <?php else: ?>
          <p class="muted">This listing is not currently available (status: <?= e(ucfirst($item['status'] ?? 'unavailable')) ?>). You can browse other items below or check back later.</p>
        <?php endif; ?>

        <?php if (!empty($myPastRequests)): ?>
          <div class="request-list request-list-past">
            <p class="muted small"><strong>Previous requests</strong></p>
            <?php foreach (array_reverse($myPastRequests) as $past): ?>
              <div class="request-card">
                <div class="request-head">
                  <span class="muted small">Requested on <?= e($past['created_at'] ?? '') ?></span>
                  <span class="status-badge status-<?= e($past['status'] ?? 'declined') ?>"><?= e(ucfirst($past['status'] ?? 'declined')) ?></span>
                </div>
                <div class="thread">
                  <?php foreach ($past['messages'] ?? [] as $m): ?>
                    <?php $mineMsg = strtolower($m['sender_email'] ?? '') === $currentEmail; ?>
                    <div class="message <?= $mineMsg ? 'mine' : '' ?>">
                      <div class="message-meta"><strong><?= e($m['sender_name'] ?? 'User') ?></strong> · <?= e($m['created_at'] ?? '') ?></div>
                      <div><?= nl2br(e($m['body'] ?? '')) ?></div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <?php if (!empty($relatedItems)): ?>
      <div class="related-listings">
        <div class="landing-section-header">
          <div>
            <p class="eyebrow">Keep exploring</p>
            <h2>More available on campus</h2>
          </div>
          <a class="landing-text-link" href="<?= BASE_URL ?>/browse.php">Browse all →</a>
        </div>
        <div class="card-grid related-card-grid">
          <?php foreach ($relatedItems as $rel): ?>
            <?php
              $relType = strtolower((string)($rel['type'] ?? 'free'));
              $relPrice = trim((string)($rel['price'] ?? ''));
              $relImg = assetUrl($rel['image'] ?? '');
            ?>
            <a class="card listing-card card-link" href="<?= BASE_URL ?>/listing.php?id=<?= urlencode((string)($rel['id'] ?? '')) ?>">
              <?php if ($relImg !== ''): ?>
                <img class="card-img" src="<?= e($relImg) ?>" alt="<?= e($rel['title'] ?? '') ?>" loading="lazy" referrerpolicy="no-referrer">
              <?php else: ?>
                <div class="card-img card-img-placeholder" aria-hidden="true">No photo provided</div>
              <?php endif; ?>
              <div class="card-body">
                <div class="card-meta">
                  <span class="tag tag-<?= e($relType) ?>"><?= e($rel['type'] ?? 'Share') ?></span>
                  <span class="card-category"><?= e($rel['category'] ?? '') ?></span>
                </div>
                <h3><?= e($rel['title'] ?? '') ?></h3>
                <?php if (($rel['type'] ?? '') === 'Sell' && $relPrice !== ''): ?>
                  <p class="price">₱<?= e($relPrice) ?></p>
                <?php endif; ?>
                <div class="card-footer-meta">
                  <p class="condition"><?= e($rel['condition'] ?? '') ?></p>
                  <?php if (!empty($rel['meetup_location'])): ?>
                    <p class="card-meetup muted small">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
                      <?= e($rel['meetup_location']) ?>
                    </p>
                  <?php endif; ?>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
