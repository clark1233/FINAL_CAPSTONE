<?php
require_once __DIR__ . '/config.php';
$data = loadData();

$allItems = $data['items'] ?? [];
$activeItems = array_values(array_filter($allItems, function ($it) {
    return ($it['status'] ?? 'active') === 'active';
}));

// Show newest dated items first while preserving natural order for seeded items
usort($activeItems, function ($a, $b) {
    $da = (string)($a['created_at'] ?? '');
    $db = (string)($b['created_at'] ?? '');
    if ($da === $db) {
        return 0;
    }
    if ($da === '') {
        return 1;
    }
    if ($db === '') {
        return -1;
    }
    return strcmp($db, $da);
});

$itemCount = count($activeItems);
$completedItemsCount = count(array_filter($allItems, function ($it) {
    return in_array($it['status'] ?? '', ['claimed', 'sold', 'completed'], true);
}));
$totalSharedCount = $itemCount + $completedItemsCount;
$activeMembersCount = count(array_filter($data['users'] ?? [], function ($u) {
    return ($u['status'] ?? 'active') === 'active';
}));

$shareModes = [
    'free'   => ['label' => 'Free',   'dot' => '#246b49', 'desc' => 'Give away supplies you no longer need'],
    'donate' => ['label' => 'Donate', 'dot' => '#b8621b', 'desc' => 'Pass essentials directly to fellow students'],
    'reuse'  => ['label' => 'Reuse',  'dot' => '#294f8c', 'desc' => 'Keep books, umbrellas, and gear in circulation'],
    'swap'   => ['label' => 'Swap',   'dot' => '#73396f', 'desc' => 'Trade tools or reviewers for what you need'],
    'sell'   => ['label' => 'Sell',   'dot' => '#245b8e', 'desc' => 'Offer student-friendly prices on campus'],
];

$typeCounts = array_fill_keys(array_keys($shareModes), 0);
$categoryCounts = [];
$meetupSpots = [];

foreach ($activeItems as $it) {
    $t = strtolower((string)($it['type'] ?? ''));
    if (isset($typeCounts[$t])) {
        $typeCounts[$t]++;
    }
    $cat = trim((string)($it['category'] ?? ''));
    if ($cat !== '') {
        $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
    }
    $spot = trim((string)($it['meetup_location'] ?? ''));
    if ($spot !== '') {
        $meetupSpots[$spot] = true;
    }
}

arsort($categoryCounts);
$topCategories = array_slice($categoryCounts, 0, 6, true);
$heroPreviewItems = array_slice($activeItems, 0, 3);
$featuredItems = array_slice($activeItems, 0, 6);
$meetupList = array_slice(array_keys($meetupSpots), 0, 4);
if (empty($meetupList)) {
    $meetupList = ['SCC Library lobby', 'SCC Main Gate', 'Canteen area', 'SCC Covered Walk'];
}

$pageTitle = SITE_NAME . ' — Waste less. Share more.';
include __DIR__ . '/header.php';
?>

<section class="hero landing-hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="pill landing-pill">
        <span class="pill-dot" aria-hidden="true"></span>
        <?= SCHOOL_NAME ?> · <?= $itemCount ?> active resource<?= $itemCount === 1 ? '' : 's' ?>
      </span>
      <h1>Good resources deserve <span class="hero-highlight">another life.</span></h1>
      <p class="lead">Share, donate, reuse, swap, or sell useful campus items with fellow students, faculty, and staff—with simple, safe meetups right inside campus.</p>

      <form class="hero-search" role="search" aria-label="Search campus listings" method="get" action="<?= BASE_URL ?>/browse.php">
        <span class="hero-search-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        </span>
        <input type="search" name="q" placeholder="Search reviewers, calculators, PE gear, pads..." autocomplete="off" aria-label="Search campus resources">
        <button type="submit" class="btn btn-primary">Find items</button>
      </form>

      <div class="tags landing-mode-pills" aria-label="Filter by sharing mode">
        <?php foreach ($shareModes as $modeKey => $modeInfo): ?>
          <a href="<?= BASE_URL ?>/browse.php?type=<?= e($modeKey) ?>" title="<?= e($modeInfo['desc']) ?>">
            <span class="mode-dot" style="background: <?= e($modeInfo['dot']) ?>;" aria-hidden="true"></span>
            <span><?= e($modeInfo['label']) ?></span>
            <?php if ($typeCounts[$modeKey] > 0): ?>
              <span class="mode-count"><?= $typeCounts[$modeKey] ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="hero-actions">
        <a class="btn btn-primary" href="<?= BASE_URL ?>/browse.php">
          Browse all resources
          <svg class="btn-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
        <?php if (isLoggedIn()): ?>
          <a class="btn btn-ghost" href="<?= BASE_URL ?>/operations.php">Share an item</a>
        <?php else: ?>
          <a class="btn btn-ghost" href="<?= BASE_URL ?>/signup.php">Create free account</a>
        <?php endif; ?>
      </div>
    </div>

    <aside class="hero-showcase" aria-label="Recent campus shares">
      <div class="showcase-card">
        <div class="showcase-head">
          <div>
            <span class="showcase-eyebrow">Fresh on campus</span>
            <h2>Ready for pickup</h2>
          </div>
          <a href="<?= BASE_URL ?>/browse.php" class="showcase-more">See all</a>
        </div>

        <?php if (!empty($heroPreviewItems)): ?>
          <div class="showcase-list">
            <?php foreach ($heroPreviewItems as $preview): ?>
              <?php
                $pType = strtolower((string)($preview['type'] ?? 'free'));
                $pImg = assetUrl($preview['image'] ?? '');
                $pSpot = trim((string)($preview['meetup_location'] ?? 'On campus'));
                $pPrice = trim((string)($preview['price'] ?? ''));
              ?>
              <a class="showcase-item" href="<?= BASE_URL ?>/listing.php?id=<?= urlencode((string)($preview['id'] ?? '')) ?>">
                <div class="showcase-thumb">
                  <?php if ($pImg !== ''): ?>
                    <img src="<?= e($pImg) ?>" alt="<?= e($preview['title'] ?? 'Item') ?>" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                  <?php else: ?>
                    <span aria-hidden="true">✦</span>
                  <?php endif; ?>
                </div>
                <div class="showcase-item-info">
                  <div class="showcase-item-top">
                    <span class="tag tag-<?= e($pType) ?>"><?= e($preview['type'] ?? 'Share') ?></span>
                    <?php if (($preview['type'] ?? '') === 'Sell' && $pPrice !== ''): ?>
                      <span class="showcase-price">₱<?= e($pPrice) ?></span>
                    <?php endif; ?>
                  </div>
                  <strong><?= e($preview['title'] ?? '') ?></strong>
                  <small>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
                    <?= e($pSpot) ?>
                  </small>
                </div>
                <span class="showcase-chevron" aria-hidden="true">›</span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="showcase-empty">
            <p>No active listings yet. Be the first Cecilian to share a helpful campus item.</p>
          </div>
        <?php endif; ?>

        <div class="showcase-footer">
          <span class="showcase-footer-label">Popular meetup spots</span>
          <div class="showcase-spots">
            <?php foreach ($meetupList as $spot): ?>
              <span><?= e($spot) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </aside>
  </div>
</section>

<?php if (!empty($featuredItems)): ?>
<section class="section landing-featured">
  <div class="container">
    <div class="landing-section-header">
      <div>
        <p class="eyebrow">Recently shared</p>
        <h2>Available on campus right now</h2>
        <p class="lead">Browse items listed by fellow Cecilians—ready for easy pickup between classes.</p>
      </div>
      <a class="btn btn-ghost" href="<?= BASE_URL ?>/browse.php">View all <?= $itemCount ?> listings</a>
    </div>

    <div class="card-grid landing-card-grid">
      <?php foreach ($featuredItems as $item): ?>
        <?php
          $itype = strtolower((string)($item['type'] ?? 'free'));
          $price = trim((string)($item['price'] ?? ''));
          $cardImg = assetUrl($item['image'] ?? '');
        ?>
        <a class="card listing-card card-link" href="<?= BASE_URL ?>/listing.php?id=<?= urlencode((string)($item['id'] ?? '')) ?>">
          <?php if ($cardImg !== ''): ?>
            <img class="card-img" src="<?= e($cardImg) ?>" alt="<?= e($item['title'] ?? 'Resource') ?>" loading="lazy" referrerpolicy="no-referrer">
          <?php else: ?>
            <div class="card-img card-img-placeholder" aria-hidden="true">No photo provided</div>
          <?php endif; ?>
          <div class="card-body">
            <div class="card-meta">
              <span class="tag tag-<?= e($itype) ?>"><?= e($item['type'] ?? 'Share') ?></span>
              <span class="card-category"><?= e($item['category'] ?? '') ?></span>
            </div>
            <h3><?= e($item['title'] ?? '') ?></h3>
            <?php if (($item['type'] ?? '') === 'Sell' && $price !== ''): ?>
              <p class="price">₱<?= e($price) ?></p>
            <?php endif; ?>
            <div class="card-footer-meta">
              <p class="condition">
                <?= e($item['condition'] ?? '') ?>
                <?php if (!empty($item['quantity']) && (int)$item['quantity'] > 1): ?> · Qty <?= e($item['quantity']) ?><?php endif; ?>
              </p>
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
  </div>
</section>
<?php endif; ?>

<?php if (!empty($topCategories)): ?>
<section class="section section-alt landing-categories">
  <div class="container">
    <div class="landing-section-header">
      <div>
        <p class="eyebrow">Explore categories</p>
        <h2>Find what your semester needs</h2>
      </div>
      <a class="landing-text-link" href="<?= BASE_URL ?>/browse.php">All categories →</a>
    </div>

    <div class="category-grid">
      <?php foreach ($topCategories as $catName => $catCount): ?>
        <a class="category-tile" href="<?= BASE_URL ?>/browse.php?category=<?= urlencode($catName) ?>">
          <span class="category-icon" aria-hidden="true">
            <?php if (stripos($catName, 'textbook') !== false || stripos($catName, 'reviewer') !== false): ?>
              <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            <?php elseif (stripos($catName, 'electronic') !== false): ?>
              <svg viewBox="0 0 24 24"><rect x="6" y="3" width="12" height="18" rx="2"/><path d="M10 7h4M10 12h4M10 16h1"/></svg>
            <?php elseif (stripos($catName, 'uniform') !== false || stripos($catName, 'gear') !== false): ?>
              <svg viewBox="0 0 24 24"><path d="M16 3l4 3-2 4-2-1v12H8V9l-2 1-2-4 4-3a4 4 0 0 0 8 0z"/></svg>
            <?php elseif (stripos($catName, 'suppl') !== false): ?>
              <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            <?php else: ?>
              <svg viewBox="0 0 24 24"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
            <?php endif; ?>
          </span>
          <div class="category-info">
            <strong><?= e($catName) ?></strong>
            <span><?= $catCount ?> item<?= $catCount === 1 ? '' : 's' ?> available</span>
          </div>
          <span class="category-arrow" aria-hidden="true">→</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section landing-steps">
  <div class="container">
    <p class="eyebrow">How it works</p>
    <h2>Useful things belong in the hands of the next student.</h2>
    <p class="lead">Pass on reviewers, yellow pads, PE gear, umbrellas, and everyday essentials in three simple steps.</p>

    <div class="steps-grid">
      <div class="step-card">
        <div class="step-top">
          <span class="step-num">01</span>
          <span class="step-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
          </span>
        </div>
        <h3>Discover</h3>
        <p>Browse available resources shared by the St. Cecilia's community and filter by category or sharing mode.</p>
      </div>

      <div class="step-card">
        <div class="step-top">
          <span class="step-num">02</span>
          <span class="step-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </span>
        </div>
        <h3>Connect</h3>
        <p>Send a quick request and coordinate a safe, convenient meetup at familiar spots like the library or canteen.</p>
      </div>

      <div class="step-card">
        <div class="step-top">
          <span class="step-num">03</span>
          <span class="step-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
          </span>
        </div>
        <h3>Contribute</h3>
        <p>List items you have outgrown as free, donation, reuse, swap, or student-friendly sale in under a minute.</p>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt landing-trust">
  <div class="container">
    <div class="trust-shell">
      <div class="trust-intro">
        <p class="eyebrow">Safe campus exchanges</p>
        <h2>Built around St. Cecilia's community trust.</h2>
        <p class="lead">Every listing and pickup stays within our school community—verified before posting and coordinated in familiar campus spaces.</p>
      </div>
      <div class="trust-pillars">
        <div class="trust-item">
          <span class="trust-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
          </span>
          <div>
            <h3>Verified School IDs</h3>
            <p>Accounts require a valid St. Cecilia's ID (<code>SCC-XX-XXXXXXXX</code>) and admin approval before sharing or claiming.</p>
          </div>
        </div>
        <div class="trust-item">
          <span class="trust-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
          </span>
          <div>
            <h3>Open Campus Meetups</h3>
            <p>Meet in busy, daytime school locations like the Library lobby, Main Gate, Canteen, or Covered Walk.</p>
          </div>
        </div>
        <div class="trust-item">
          <span class="trust-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
          </span>
          <div>
            <h3>In-App Coordination</h3>
            <p>Send requests, reserve item quantities, and confirm meetup times in one thread—no external phone numbers needed.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section landing-impact">
  <div class="container">
    <p class="eyebrow">Campus impact</p>
    <h2>Verified activity across the exchange.</h2>

    <div class="impact-grid">
      <div class="impact-highlight">
        <span class="impact-badge">Live Exchange Totals</span>
        <span class="impact-big-num"><?= $totalSharedCount ?> item<?= $totalSharedCount === 1 ? '' : 's' ?></span>
        <p>Total resources shared across St. Cecilia's—<?= $itemCount ?> active right now and <?= $completedItemsCount ?> already passed on.</p>
      </div>

      <div class="stat-card">
        <span class="stat-num"><?= count($categoryCounts) ?></span>
        <p>Active resource categories ranging from textbooks and supplies to PE gear.</p>
      </div>

      <div class="stat-card">
        <span class="stat-num"><?= $activeMembersCount ?></span>
        <p>Verified campus accounts approved to share, swap, and request items.</p>
      </div>

      <div class="stat-card">
        <span class="stat-num">5 ways</span>
        <p>Flexible sharing options: Free, Donate, Reuse, Swap, or affordable Sell.</p>
      </div>
    </div>
  </div>
</section>

<section class="section landing-cta-section">
  <div class="container">
    <div class="landing-cta">
      <div class="landing-cta-copy">
        <p class="landing-cta-eyebrow">Join the exchange</p>
        <h2>Have reviewers, uniforms, or supplies sitting idle?</h2>
        <p>Turn unused items into help for another Cecilian—list something today or browse what is already waiting on campus.</p>
      </div>
      <div class="landing-cta-actions">
        <?php if (isLoggedIn()): ?>
          <a class="btn landing-cta-primary" href="<?= BASE_URL ?>/operations.php">Share an item</a>
        <?php else: ?>
          <a class="btn landing-cta-primary" href="<?= BASE_URL ?>/signup.php">Create account</a>
        <?php endif; ?>
        <a class="btn landing-cta-secondary" href="<?= BASE_URL ?>/browse.php">Browse resources</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
