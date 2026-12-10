<?php
require_once __DIR__ . '/config.php';
if (!isLoggedIn()) redirect('/signin.php?error=Please+sign+in');

function listing_image_src($path) { return assetUrl($path); }

$meEmail = currentUser()['email'] ?? '';
$meEmailLower = strtolower($meEmail);
$message = $_GET['msg'] ?? null;
$error = $_GET['error'] ?? null;
$shared = $_GET['shared'] ?? null;
if ($shared === 'pending') {
    $message = $message ?: 'Your listing was submitted and is waiting for admin approval before appearing in Browse.';
} elseif ($shared !== null) {
    $message = $message ?: 'Your listing was published successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (string)($_POST['id'] ?? '');

    $findIndex = function($items, $id, $ownerEmail) {
        foreach ($items as $i => $it) {
            if ((string)($it['id'] ?? '') === (string)$id && strtolower($it['owner'] ?? '') === strtolower($ownerEmail)) return $i;
        }
        return null;
    };

    if ($action === 'delete_own_listing') {
        $deletedImg = mutateData(function (&$data) use ($findIndex, $id, $meEmail) {
            $idx = $findIndex($data['items'] ?? [], $id, $meEmail);
            if ($idx === null) return ['__save' => false, 'result' => false];
            $item = $data['items'][$idx];
            $img = $item['image'] ?? '';
            array_splice($data['items'], $idx, 1);
            foreach ($data['requests'] as &$req) {
                if ((string)($req['item_id'] ?? '') === $id && in_array($req['status'] ?? 'pending', ['pending', 'accepted'], true)) {
                    $req['status'] = 'cancelled';
                    appendNotificationToData(
                        $data,
                        $req['requester_email'] ?? '',
                        'The listing "' . ($item['title'] ?? 'Item') . '" was removed by its owner.',
                        '/operations.php',
                        'listing_deleted'
                    );
                }
            }
            unset($req);
            appendActivityToData($data, 'listing_deleted_owner', 'Owner deleted listing: ' . ($item['title'] ?? ''), $id);
            return is_string($img) ? $img : '';
        });
        if ($deletedImg === false) redirect('/operations.php?error=Listing+not+found');
        deleteLocalUpload($deletedImg, 'uploads/listings');
        redirect('/operations.php?msg=Listing+deleted');
    }

    if ($action === 'set_own_listing_status') {
        $newStatus = $_POST['status'] ?? '';
        $allowed = ['active','hidden','reserved','claimed','sold','completed'];
        if (!in_array($newStatus, $allowed, true)) redirect('/operations.php?error=Invalid+status');
        $updated = mutateData(function (&$data) use ($findIndex, $id, $meEmail, $newStatus) {
            $idx = $findIndex($data['items'] ?? [], $id, $meEmail);
            if ($idx === null) return ['__save' => false, 'result' => 'not_found'];
            $currentStatus = $data['items'][$idx]['status'] ?? 'active';
            if (in_array($currentStatus, ['pending', 'rejected'], true)) {
                return ['__save' => false, 'result' => 'locked'];
            }
            $data['items'][$idx]['status'] = $newStatus;
            appendActivityToData($data, 'listing_status_owner', 'Owner set listing status to ' . $newStatus . ': ' . ($data['items'][$idx]['title'] ?? ''), $id);
            return 'ok';
        });
        if ($updated === 'locked') redirect('/operations.php?error=Pending+or+declined+listings+must+be+reviewed+by+an+admin');
        if ($updated !== 'ok') redirect('/operations.php?error=Listing+not+found');
        redirect('/operations.php?msg=Listing+status+updated');
    }

    if ($action === 'update_own_listing') {
        $allowedTypes = ['Free','Donate','Reuse','Swap','Sell'];
        $type = $_POST['type'] ?? 'Free';
        if (!in_array($type, $allowedTypes, true)) $type = 'Free';
        $title = cleanText($_POST['title'] ?? '', 120);
        $category = cleanText($_POST['category'] ?? '', 60);
        $condition = cleanText($_POST['condition'] ?? 'Good condition', 60);
        $description = cleanText($_POST['description'] ?? '', 1000);
        $quantity = trim((string)($_POST['quantity'] ?? '1'));
        $meetup = cleanText($_POST['meetup_location'] ?? '', 120);
        $price = cleanText($_POST['price'] ?? '', 20);
        $imageUrl = trim((string)($_POST['image_url'] ?? ''));
        $removeImage = isset($_POST['remove_listing_image']);
        $status = $_POST['status'] ?? 'active';
        $allowedStatus = ['active','hidden','reserved','claimed','sold','completed'];
        if (!in_array($status, $allowedStatus, true)) $status = 'active';
        if ($title === '' || $category === '' || $condition === '') redirect('/operations.php?edit=' . urlencode($id) . '&error=Please+fill+in+required+fields');
        if ($quantity === '' || !preg_match('/^\d{1,3}$/', $quantity) || (int)$quantity < 1) $quantity = '1';
        if ($imageUrl !== '' && (!filter_var($imageUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $imageUrl))) $imageUrl = '';
        if ($type === 'Sell' && $price === '') redirect('/operations.php?edit=' . urlencode($id) . '&error=Please+enter+a+price+for+Sell+items');
        if ($type === 'Sell' && $price !== '' && !preg_match('/^\d{1,6}(\.\d{1,2})?$/', $price)) redirect('/operations.php?edit=' . urlencode($id) . '&error=Please+enter+a+valid+price');
        if ($type !== 'Sell') $price = '';

        $uploadResult = validateAndSaveImageUpload(
            $_FILES['image_file'] ?? null,
            'uploads/listings',
            'listing',
            3 * 1024 * 1024,
            'Listing photo'
        );
        if (is_array($uploadResult) && isset($uploadResult['__error'])) {
            redirect('/operations.php?edit=' . urlencode($id) . '&error=' . urlencode($uploadResult['__error']));
        }

        $outcome = mutateData(function (&$data) use ($findIndex, $id, $meEmail, $title, $type, $category, $condition, $description, $quantity, $meetup, $price, $status, $uploadResult, $imageUrl, $removeImage) {
            $idx = $findIndex($data['items'] ?? [], $id, $meEmail);
            if ($idx === null) return ['__save' => false, 'result' => ['found' => false]];
            $currentImage = (string)($data['items'][$idx]['image'] ?? '');
            $newImage = $removeImage ? '' : $currentImage;
            if (is_string($uploadResult)) {
                $newImage = $uploadResult;
            } elseif ($imageUrl !== '') {
                $newImage = $imageUrl;
            }

            $currentStatus = $data['items'][$idx]['status'] ?? 'active';
            $effectiveStatus = in_array($currentStatus, ['pending', 'rejected'], true) ? 'pending' : $status;

            $data['items'][$idx]['title'] = $title;
            $data['items'][$idx]['type'] = $type;
            $data['items'][$idx]['category'] = $category;
            $data['items'][$idx]['condition'] = $condition;
            $data['items'][$idx]['description'] = $description;
            $data['items'][$idx]['quantity'] = $quantity;
            $data['items'][$idx]['meetup_location'] = $meetup;
            $data['items'][$idx]['price'] = $price;
            $data['items'][$idx]['status'] = $effectiveStatus;
            $data['items'][$idx]['image'] = $newImage;

            foreach ($data['requests'] as &$req) {
                if ((string)($req['item_id'] ?? '') === $id) {
                    $req['item_title'] = $title;
                    $req['item_type'] = $type;
                }
            }
            unset($req);

            appendActivityToData($data, 'listing_updated_owner', 'Owner updated listing: ' . $title, $id);
            return ['found' => true, 'oldImage' => $currentImage, 'newImage' => $newImage];
        });

        if (empty($outcome['found'])) {
            if (is_string($uploadResult)) deleteLocalUpload($uploadResult, 'uploads/listings');
            redirect('/operations.php?error=Listing+not+found');
        }
        if ($outcome['newImage'] !== $outcome['oldImage']) {
            deleteLocalUpload($outcome['oldImage'], 'uploads/listings');
        }
        redirect('/operations.php?msg=Listing+updated');
    }
}

$data = loadData();
$editId = (string)($_GET['edit'] ?? '');
$editItem = null;
$mine = array_values(array_filter($data['items'] ?? [], fn($i) => strtolower($i['owner'] ?? '') === $meEmailLower));
if ($editId !== '') {
    foreach ($mine as $it) { if ((string)($it['id'] ?? '') === $editId) { $editItem = $it; break; } }
    if (!$editItem) $error = $error ?: 'Listing not found.';
}

$pageTitle = 'Operations';
include __DIR__ . '/header.php';

$incoming = array_values(array_filter($data['requests'] ?? [], fn($r) => strtolower($r['owner_email'] ?? '') === $meEmailLower));
$outgoing = array_values(array_filter($data['requests'] ?? [], fn($r) => strtolower($r['requester_email'] ?? '') === $meEmailLower));
$usersByEmail = [];
foreach (($data['users'] ?? []) as $u) { $usersByEmail[strtolower($u['email'] ?? '')] = $u['name'] ?? ($u['email'] ?? 'User'); }
?>

<section class="section">
  <div class="container">
    <p class="eyebrow">Campus tools</p>
    <h1 class="page-title">Manage campus exchange activity</h1>
    <p class="lead">Share resources, manage your listings, and coordinate claims, sales, or swaps.</p>

    <?php if ($message): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

    <?php if ($editItem): ?>
      <div class="panel admin-panel">
        <div class="section-head"><h2>Edit your listing</h2><p class="muted">Update details, photo, or status for this listing.</p></div>
        <form method="post" class="form admin-edit-form" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_own_listing">
          <input type="hidden" name="id" value="<?= e((string)($editItem['id'] ?? '')) ?>">
          <label>Title <input type="text" name="title" value="<?= e($editItem['title'] ?? '') ?>" required></label>
          <label>Type
            <select name="type" required>
              <?php foreach (['Free','Donate','Reuse','Swap','Sell'] as $t): ?>
                <option <?= (($editItem['type'] ?? '') === $t) ? 'selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Price (₱) <input type="text" name="price" value="<?= e($editItem['price'] ?? '') ?>" placeholder="For Sell listings"></label>
          <label>Category <input type="text" name="category" value="<?= e($editItem['category'] ?? '') ?>" required></label>
          <label>Condition <input type="text" name="condition" value="<?= e($editItem['condition'] ?? 'Good condition') ?>" required></label>
          <label>Quantity <input type="number" name="quantity" value="<?= e($editItem['quantity'] ?? '1') ?>" min="1" max="999"></label>
          <label>Description <textarea name="description" rows="3"><?= e($editItem['description'] ?? '') ?></textarea></label>
          <label>Preferred meetup location <input type="text" name="meetup_location" value="<?= e($editItem['meetup_location'] ?? '') ?>" placeholder="e.g. SCC Main Gate"></label>
          <label>Status
            <select name="status">
              <?php foreach (['active'=>'Active','hidden'=>'Hidden','reserved'=>'Reserved','claimed'=>'Claimed','sold'=>'Sold','completed'=>'Completed'] as $val=>$label): ?>
                <option value="<?= $val ?>" <?= (($editItem['status'] ?? 'active') === $val) ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Current image
            <?php if (!empty($editItem['image'])): ?><img src="<?= e(assetUrl($editItem['image'])) ?>" alt="" style="max-width:180px;border-radius:10px;border:1px solid var(--border);margin-top:0.25rem;"><?php else: ?><span class="muted small">No image currently set.</span><?php endif; ?>
          </label>
          <?php if (!empty($editItem['image'])): ?>
            <label class="checkbox-label"><input type="checkbox" name="remove_listing_image" value="1"> Remove current photo</label>
          <?php endif; ?>
          <label>Upload new photo <input type="file" name="image_file" accept="image/png,image/jpeg,image/gif,image/webp"></label>
          <label>Or image URL <input type="url" name="image_url" value="<?= e((preg_match('#^https?://#i', (string)($editItem['image'] ?? '')) ? $editItem['image'] : '')) ?>" placeholder="https://..."></label>
          <div class="hero-actions"><button type="submit" class="btn btn-primary">Save changes</button> <a href="<?= BASE_URL ?>/operations.php" class="btn btn-ghost">Cancel</a></div>
        </form>
      </div>
    <?php endif; ?>

    <div class="two-col">
      <div class="panel">
        <h2>Share a resource</h2>
        <p class="muted">Add a listing with details, a photo, and a meetup preference to help others coordinate with you.</p>
        <form action="<?= BASE_URL ?>/share.php" method="post" class="form" id="share-form" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <label>Title <input type="text" name="title" placeholder="e.g. College Algebra reviewer set" required></label>
          <label>Type
            <select name="type" id="share-type" required>
              <option>Free</option><option>Donate</option><option>Reuse</option><option>Swap</option><option>Sell</option>
            </select>
          </label>
          <label id="price-field" hidden>Price (₱) <input type="text" name="price" id="share-price" placeholder="e.g. 150"><span class="muted small">Enter the selling price for this item.</span></label>
          <label>Category <input type="text" name="category" placeholder="e.g. Textbooks & reviewers" required></label>
          <label>Condition <input type="text" name="condition" value="Good condition" required></label>
          <label>Quantity <input type="number" name="quantity" value="1" min="1" max="999"></label>
          <label>Description <textarea name="description" rows="3" placeholder="Describe the item, inclusions, or notes for interested students."></textarea></label>
          <label>Preferred meetup location <input type="text" name="meetup_location" placeholder="e.g. SCC Main Gate, Library lobby"></label>
          <label>Upload photo <input type="file" name="image_file" accept="image/png,image/jpeg,image/gif,image/webp"><span class="muted small">Upload a JPG, PNG, GIF, or WEBP image (max 3 MB), or provide an image URL below.</span></label>
          <label>Image URL (optional) <input type="url" name="image_url" placeholder="https://..."></label>
          <button class="btn btn-primary" type="submit">Publish listing</button>
        </form>
      </div>

      <div class="panel">
        <h2>My shares</h2>
        <p class="muted">Manage your listings: edit details, change status, mark as claimed/sold/completed, or remove them.</p>
        <?php if (empty($mine)): ?>
          <div class="empty"><p><strong>No listings yet.</strong></p><p class="muted">Share a useful item to get started and it will appear here.</p></div>
        <?php else: ?>
          <ul class="list my-shares-list">
            <?php foreach (array_reverse($mine) as $item): ?>
              <?php $status = $item['status'] ?? 'active'; $isSell = (($item['type'] ?? '') === 'Sell'); ?>
              <li class="my-share-item">
                <div class="my-share-main">
                  <a class="list-title" href="<?= BASE_URL ?>/listing.php?id=<?= urlencode((string)($item['id'] ?? '')) ?>"><?= e($item['title']) ?></a>
                  <div class="muted small">
                    <span class="tag tag-<?= strtolower(e($item['type'] ?? '')) ?>"><?= e($item['type'] ?? '') ?></span>
                    · <span class="status-badge status-<?= e($status) ?>"><?= e(ucfirst($status)) ?></span>
                    <?php if ($isSell && !empty($item['price'])): ?> · ₱<?= e($item['price']) ?><?php endif; ?>
                    <?php if (!empty($item['quantity'])): ?> · Qty: <?= e($item['quantity']) ?><?php endif; ?>
                  </div>
                </div>
                <div class="actions-cell my-share-actions">
                  <a class="btn btn-ghost btn-small" href="<?= BASE_URL ?>/operations.php?edit=<?= urlencode((string)($item['id'] ?? '')) ?>">Edit</a>
                  <?php if ($status === 'pending'): ?>
                    <span class="muted small">Waiting for admin approval</span>
                  <?php elseif ($status === 'rejected'): ?>
                    <span class="muted small">Declined by admin (edit to resubmit)</span>
                  <?php else: ?>
                    <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="set_own_listing_status"><input type="hidden" name="id" value="<?= e((string)($item['id'] ?? '')) ?>"><input type="hidden" name="status" value="<?= $status === 'active' ? 'hidden' : 'active' ?>"><button type="submit" class="btn btn-ghost btn-small"><?= $status === 'active' ? 'Hide' : 'Activate' ?></button></form>
                    <?php if (!in_array($status, ['claimed','sold','completed'], true)): ?>
                      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="set_own_listing_status"><input type="hidden" name="id" value="<?= e((string)($item['id'] ?? '')) ?>"><input type="hidden" name="status" value="<?= ($item['type'] ?? '') === 'Sell' ? 'sold' : 'claimed' ?>"><button type="submit" class="btn btn-ghost btn-small">Mark <?= ($item['type'] ?? '') === 'Sell' ? 'sold' : 'claimed' ?></button></form>
                    <?php endif; ?>
                  <?php endif; ?>
                  <form method="post" class="inline-form" onsubmit="return confirm('Delete this listing permanently?');"><?= csrf_field() ?><input type="hidden" name="action" value="delete_own_listing"><input type="hidden" name="id" value="<?= e((string)($item['id'] ?? '')) ?>"><button type="submit" class="btn btn-danger btn-small">Delete</button></form>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>

    <div class="two-col" style="margin-top:1.5rem;">
      <div class="panel">
        <h2>Requests for my listings</h2>
        <p class="muted">People who want to claim, buy, or swap your items. Open a conversation to coordinate details.</p>
        <?php if (empty($incoming)): ?>
          <div class="empty"><p><strong>No incoming requests yet.</strong></p></div>
        <?php else: ?>
          <ul class="list">
            <?php foreach (array_reverse($incoming) as $r): ?>
              <?php $rStatus = $r['status'] ?? 'pending'; $requester = $r['requester_name'] ?? ($usersByEmail[strtolower($r['requester_email'] ?? '')] ?? 'Student'); ?>
              <li>
                <span>
                  <span class="list-title"><?= e($r['item_title'] ?? 'Listing') ?></span>
                  <span class="muted small"> · from <?= e($requester) ?> · <span class="status-badge status-<?= e($rStatus) ?>"><?= e(ucfirst($rStatus)) ?></span></span>
                </span>
                <a class="btn btn-ghost btn-small" href="<?= BASE_URL ?>/listing.php?id=<?= urlencode((string)($r['item_id'] ?? '')) ?>">Open</a>
                <?php if (!isAdmin() && !empty($r['id'])): ?>
                  <a class="btn btn-ghost btn-small" href="<?= BASE_URL ?>/report-user.php?request=<?= urlencode((string)$r['id']) ?>">Report user</a>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="panel">
        <h2>My requests</h2>
        <p class="muted">Items you’ve asked to claim, buy, or swap. Use messages to communicate with the owner.</p>
        <?php if (empty($outgoing)): ?>
          <div class="empty"><p><strong>No requests yet.</strong></p><p class="muted">Open a listing in Browse and send a request to start.</p></div>
        <?php else: ?>
          <ul class="list">
            <?php foreach (array_reverse($outgoing) as $r): ?>
              <?php $rStatus = $r['status'] ?? 'pending'; $ownerName = $usersByEmail[strtolower($r['owner_email'] ?? '')] ?? 'Owner'; ?>
              <li>
                <span>
                  <span class="list-title"><?= e($r['item_title'] ?? 'Listing') ?></span>
                  <span class="muted small"> · to <?= e($ownerName) ?> · <span class="status-badge status-<?= e($rStatus) ?>"><?= e(ucfirst($rStatus)) ?></span></span>
                </span>
                <a class="btn btn-ghost btn-small" href="<?= BASE_URL ?>/listing.php?id=<?= urlencode((string)($r['item_id'] ?? '')) ?>">Open</a>
                <?php if (!isAdmin() && !empty($r['id'])): ?>
                  <a class="btn btn-ghost btn-small" href="<?= BASE_URL ?>/report-user.php?request=<?= urlencode((string)$r['id']) ?>">Report user</a>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>