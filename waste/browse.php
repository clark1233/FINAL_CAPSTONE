<?php
require_once __DIR__ . '/config.php';
$data = loadData();
$visibleItems = array_values(array_filter($data['items'] ?? [], function ($item) {
    return ($item['status'] ?? 'active') === 'active';
}));

$q = trim((string)($_GET['q'] ?? ''));
$type = strtolower(trim((string)($_GET['type'] ?? 'all')));
$category = trim((string)($_GET['category'] ?? 'all'));
$sort = (string)($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$shareModes = [
    'all'    => ['label' => 'All',    'dot' => ''],
    'free'   => ['label' => 'Free',   'dot' => '#246b49'],
    'donate' => ['label' => 'Donate', 'dot' => '#b8621b'],
    'reuse'  => ['label' => 'Reuse',  'dot' => '#294f8c'],
    'swap'   => ['label' => 'Swap',   'dot' => '#73396f'],
    'sell'   => ['label' => 'Sell',   'dot' => '#245b8e'],
];

if (!isset($shareModes[$type])) {
    $type = 'all';
}

$typeCounts = ['all' => count($visibleItems), 'free' => 0, 'donate' => 0, 'reuse' => 0, 'swap' => 0, 'sell' => 0];
$categories = [];
foreach ($visibleItems as $it) {
    $itType = strtolower((string)($it['type'] ?? ''));
    if (isset($typeCounts[$itType])) {
        $typeCounts[$itType]++;
    }
    $c = trim((string)($it['category'] ?? ''));
    if ($c !== '') {
        $categories[$c] = true;
    }
}
$categories = array_keys($categories);
sort($categories, SORT_NATURAL | SORT_FLAG_CASE);

$filtered = array_values(array_filter($visibleItems, function ($item) use ($q, $type, $category) {
    $itemType = strtolower((string)($item['type'] ?? ''));
    $itemCat = trim((string)($item['category'] ?? ''));
    $price = trim((string)($item['price'] ?? ''));
    $hay = strtolower(trim(($item['title'] ?? '') . ' ' . ($item['category'] ?? '') . ' ' . ($item['condition'] ?? '') . ' ' . ($item['description'] ?? '') . ' ' . ($item['type'] ?? '') . ' ' . $price . ' ' . ($item['meetup_location'] ?? '')));
    if ($q !== '' && strpos($hay, strtolower($q)) === false) return false;
    if ($type !== 'all' && $itemType !== $type) return false;
    if ($category !== 'all' && strcasecmp($itemCat, $category) !== 0) return false;
    return true;
}));

usort($filtered, function ($a, $b) use ($sort) {
    if ($sort === 'title') return strcasecmp($a['title'] ?? '', $b['title'] ?? '');
    if ($sort === 'type') return strcasecmp($a['type'] ?? '', $b['type'] ?? '');
    $da = (string)($a['created_at'] ?? '');
    $db = (string)($b['created_at'] ?? '');
    return strcmp($db, $da);
});

$total = count($filtered);
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
$itemsPage = array_slice($filtered, $offset, $perPage);
$hasActiveFilters = ($q !== '' || $type !== 'all' || $category !== 'all' || $sort !== 'newest');

function browse_url($overrides = []) {
    $params = array_merge($_GET, $overrides);
    if (isset($params['page']) && (int)$params['page'] <= 1) unset($params['page']);
    if (isset($params['type']) && $params['type'] === 'all') unset($params['type']);
    if (isset($params['category']) && $params['category'] === 'all') unset($params['category']);
    if (isset($params['q']) && trim((string)$params['q']) === '') unset($params['q']);
    return BASE_URL . '/browse.php' . ($params ? ('?' . http_build_query($params)) : '');
}

$pageTitle = 'Resources for our campus';
include __DIR__ . '/header.php';
?>

<section class="section browse-section">
  <div class="container">
    <div class="browse-header-row">
      <div class="section-head">
        <p class="eyebrow">Browse listings</p>
        <h1>Resources for our campus</h1>
        <p class="lead">Find something useful or pass along what you no longer need. Meetups happen on campus for easy exchanges.</p>
      </div>
      <div class="browse-header-cta">
        <?php if (isLoggedIn()): ?>
          <a href="<?= BASE_URL ?>/operations.php#share-form" class="btn btn-primary">+ Share an item</a>
        <?php else: ?>
          <a href="<?= BASE_URL ?>/signup.php" class="btn btn-primary">Join to share</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="browse-type-pills" role="navigation" aria-label="Quick filter by sharing mode">
      <?php foreach ($shareModes as $modeKey => $modeInfo): ?>
        <?php $isActiveMode = ($type === $modeKey); ?>
        <a href="<?= e(browse_url(['type' => $modeKey, 'page' => 1])) ?>" class="browse-pill<?= $isActiveMode ? ' is-active' : '' ?>"<?= $isActiveMode ? ' aria-current="true"' : '' ?>>
          <?php if ($modeInfo['dot'] !== ''): ?>
            <span class="mode-dot" style="background: <?= e($modeInfo['dot']) ?>;" aria-hidden="true"></span>
          <?php endif; ?>
          <span><?= e($modeInfo['label']) ?></span>
          <span class="mode-count"><?= (int)($typeCounts[$modeKey] ?? 0) ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <form class="toolbar browse-toolbar" role="search" aria-label="Filter listings" method="get" action="<?= BASE_URL ?>/browse.php" id="browse-filter-form">
      <label class="toolbar-field toolbar-search">
        <span class="toolbar-label">Search</span>
        <input type="search" id="listing-search" name="q" value="<?= e($q) ?>" placeholder="Search title, category, condition, meetup..." autocomplete="off">
      </label>
      <label class="toolbar-field">
        <span class="toolbar-label">Type</span>
        <select id="listing-type" name="type" data-auto-submit>
          <option value="all" <?= $type==='all'?'selected':'' ?>>All types</option>
          <option value="free" <?= $type==='free'?'selected':'' ?>>Free</option>
          <option value="donate" <?= $type==='donate'?'selected':'' ?>>Donate</option>
          <option value="reuse" <?= $type==='reuse'?'selected':'' ?>>Reuse</option>
          <option value="swap" <?= $type==='swap'?'selected':'' ?>>Swap</option>
          <option value="sell" <?= $type==='sell'?'selected':'' ?>>Sell</option>
        </select>
      </label>
      <label class="toolbar-field">
        <span class="toolbar-label">Category</span>
        <select id="listing-category" name="category" data-auto-submit>
          <option value="all" <?= $category==='all'?'selected':'' ?>>All categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>" <?= strcasecmp($category,$cat)===0?'selected':'' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="toolbar-field">
        <span class="toolbar-label">Sort</span>
        <select id="listing-sort" name="sort" data-auto-submit>
          <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest</option>
          <option value="title" <?= $sort==='title'?'selected':'' ?>>Title A–Z</option>
          <option value="type" <?= $sort==='type'?'selected':'' ?>>Type</option>
        </select>
      </label>
      <div class="toolbar-actions">
        <button type="submit" class="btn btn-primary btn-small">Apply</button>
        <?php if ($hasActiveFilters): ?>
          <a class="btn btn-ghost btn-small" href="<?= BASE_URL ?>/browse.php" id="listing-reset">Clear</a>
        <?php endif; ?>
      </div>
    </form>

    <div class="meta-bar browse-meta-bar">
      <span class="count-chip"><span id="results-count"><?= $total ?></span> <span id="results-label">listing<?= $total === 1 ? '' : 's' ?></span> found</span>
      <?php if ($type !== 'all' || $category !== 'all' || $q !== ''): ?>
        <span class="muted small">
          Filtering<?php if ($type !== 'all'): ?> · Type: <strong><?= e(ucfirst($type)) ?></strong><?php endif; ?><?php if ($category !== 'all'): ?> · Category: <strong><?= e($category) ?></strong><?php endif; ?><?php if ($q !== ''): ?> · Query: <strong>"<?= e($q) ?>"</strong><?php endif; ?>
        </span>
      <?php else: ?>
        <span class="muted small">Free · Donate · Reuse · Swap · Sell</span>
      <?php endif; ?>
    </div>

    <?php if (empty($itemsPage)): ?>
      <div class="empty" id="no-results">
        <p><strong><?= $total === 0 && !empty($visibleItems) ? 'No matching listings.' : 'No listings yet.' ?></strong></p>
        <p class="muted"><?= $total === 0 && !empty($visibleItems) ? 'Try different filters or clear them to see all listings.' : 'Check back soon, or sign in to share the first resource with the community.' ?></p>
        <?php if ($hasActiveFilters): ?>
          <p class="empty-action"><a class="btn btn-ghost btn-small" href="<?= BASE_URL ?>/browse.php">Reset all filters</a></p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="card-grid" id="listing-grid">
        <?php foreach ($itemsPage as $item): ?>
          <?php
            $itype = strtolower($item['type'] ?? '');
            $price = trim((string)($item['price'] ?? ''));
            $cardImg = assetUrl($item['image'] ?? '');
            $searchText = strtolower(trim(($item['title'] ?? '') . ' ' . ($item['category'] ?? '') . ' ' . ($item['condition'] ?? '') . ' ' . ($item['type'] ?? '') . ' ' . $price . ' ' . ($item['description'] ?? '') . ' ' . ($item['meetup_location'] ?? '')));
          ?>
          <a class="card listing-card card-link" href="<?= BASE_URL ?>/listing.php?id=<?= urlencode((string)($item['id'] ?? '')) ?>" data-type="<?= e($itype) ?>" data-search="<?= e($searchText) ?>">
            <?php if ($cardImg !== ''): ?>
              <img class="card-img" src="<?= e($cardImg) ?>" alt="<?= e($item['title']) ?>" loading="lazy" referrerpolicy="no-referrer">
            <?php else: ?>
              <div class="card-img card-img-placeholder" aria-hidden="true">No photo provided</div>
            <?php endif; ?>
            <div class="card-body">
              <div class="card-meta">
                <span class="tag tag-<?= e($itype) ?>"><?= e($item['type']) ?></span>
                <span class="card-category"><?= e($item['category']) ?></span>
              </div>
              <h3><?= e($item['title']) ?></h3>
              <?php if (($item['type'] ?? '') === 'Sell' && $price !== ''): ?>
                <p class="price">₱<?= e($price) ?></p>
              <?php endif; ?>
              <?php if (!empty($item['description'])): ?>
                <p class="card-desc muted small"><?= e(mb_strimwidth((string)$item['description'], 0, 88, '…')) ?></p>
              <?php endif; ?>
              <div class="card-footer-meta">
                <p class="condition"><?= e($item['condition']) ?><?php if (!empty($item['quantity']) && (int)$item['quantity'] > 1): ?> · Qty <?= e($item['quantity']) ?><?php endif; ?></p>
                <?php if (!empty($item['meetup_location'])): ?>
                  <p class="card-meetup muted small">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
                    <?= e($item['meetup_location']) ?>
                  </p>
                <?php endif; ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Browse pages">
          <?php if ($page > 1): ?><a class="btn btn-ghost btn-small" href="<?= e(browse_url(['page'=>$page-1])) ?>">Previous</a><?php endif; ?>
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a class="btn btn-small <?= $p === $page ? 'btn-primary is-active' : 'btn-ghost' ?>" href="<?= e(browse_url(['page'=>$p])) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?><a class="btn btn-ghost btn-small" href="<?= e(browse_url(['page'=>$page+1])) ?>">Next</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
