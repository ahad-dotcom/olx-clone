<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = 'Buy & Sell Anything in Pakistan';

// Fetch featured ads
$featured = $conn->query("
  SELECT a.*, c.name as cat_name, u.name as seller_name, u.city as seller_city
  FROM ads a
  JOIN categories c ON a.category_id = c.id
  JOIN users u ON a.user_id = u.id
  WHERE a.status = 'active' AND a.is_featured = 1
  ORDER BY a.created_at DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

// Fetch recent ads
$recent = $conn->query("
  SELECT a.*, c.name as cat_name, u.name as seller_name
  FROM ads a
  JOIN categories c ON a.category_id = c.id
  JOIN users u ON a.user_id = u.id
  WHERE a.status = 'active'
  ORDER BY a.created_at DESC LIMIT 12
")->fetch_all(MYSQLI_ASSOC);

// Stats
$total_ads = $conn->query("SELECT COUNT(*) as c FROM ads WHERE status='active'")->fetch_assoc()['c'];
$total_users = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$total_cats = $conn->query("SELECT COUNT(*) as c FROM categories")->fetch_assoc()['c'];

// Categories with ad count
$cats_with_count = $conn->query("
  SELECT c.*, COUNT(a.id) as ad_count
  FROM categories c
  LEFT JOIN ads a ON a.category_id = c.id AND a.status='active'
  GROUP BY c.id ORDER BY c.sort_order ASC
")->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once 'includes/header.php'; ?>

<!-- HERO -->
<section class="hero-section">
  <div class="container position-relative" style="z-index:2">
    <div class="text-center">
      <h1 class="hero-title">Pakistan's #1 Free <span>Classifieds</span><br>Buy &amp; Sell Anything</h1>
      <p class="hero-subtitle">Post a free ad and reach millions of buyers across Pakistan</p>
    </div>

    <div class="hero-search">
      <form action="<?= BASE_URL ?>/search.php" method="GET" id="heroSearchForm">
        <div class="hero-search-box">
          <select name="category" aria-label="Category">
            <option value="">All Categories</option>
            <?php foreach ($cats_with_count as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= sanitize($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="q" placeholder="What are you looking for?" autocomplete="off">
          <button type="submit"><i class="fas fa-search me-2"></i>Search</button>
        </div>
      </form>
    </div>

    <div class="hero-stats">
      <div class="hero-stat">
        <div class="hero-stat-num"><?= number_format($total_ads) ?>+</div>
        <div class="hero-stat-label">Active Listings</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-num"><?= number_format($total_users) ?>+</div>
        <div class="hero-stat-label">Registered Users</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-num"><?= $total_cats ?>+</div>
        <div class="hero-stat-label">Categories</div>
      </div>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="section-pad">
  <div class="container">
    <h2 class="section-title">Browse by Category</h2>
    <p class="section-subtitle">Find exactly what you're looking for</p>

    <div class="row g-3">
      <?php foreach ($cats_with_count as $i => $cat): ?>
      <div class="col-6 col-md-3 col-lg-2 animate-on-scroll">
        <a href="<?= BASE_URL ?>/search.php?category=<?= $cat['id'] ?>" class="category-card">
          <div class="category-icon cat-icon-<?= $i % 10 ?>">
            <i class="<?= $cat['icon'] ?>"></i>
          </div>
          <div class="category-name"><?= sanitize($cat['name']) ?></div>
          <div class="category-count"><?= number_format($cat['ad_count']) ?> ads</div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FEATURED ADS -->
<?php if (!empty($featured)): ?>
<section class="section-pad pt-0">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2 class="section-title mb-0">⭐ Featured Ads</h2>
        <p class="section-subtitle mb-0">Top picks for you</p>
      </div>
      <a href="<?= BASE_URL ?>/search.php?featured=1" class="btn btn-outline-secondary btn-sm rounded-pill">View All <i class="fas fa-chevron-right ms-1"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($featured as $ad): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $ad['id'] ?>" class="text-decoration-none">
          <div class="ad-card">
            <div class="ad-card-img">
              <?php $img = getPrimaryImage($conn, $ad['id']); ?>
              <?php if (strpos($img, 'no-image') !== false): ?>
              <div class="no-image-placeholder">
                <i class="fas fa-image fa-2x mb-2"></i>
                <span style="font-size:12px">No Image</span>
              </div>
              <?php else: ?>
              <img src="<?= $img ?>" alt="<?= sanitize($ad['title']) ?>" loading="lazy">
              <?php endif; ?>
              <span class="ad-badge badge-featured"><i class="fas fa-star me-1"></i>Featured</span>
              <button class="ad-favorite"><i class="far fa-heart"></i></button>
            </div>
            <div class="ad-card-body">
              <div class="ad-price"><?= formatPrice($ad['price']) ?></div>
              <div class="ad-title"><?= sanitize($ad['title']) ?></div>
              <div class="ad-meta">
                <span class="ad-location"><i class="fas fa-map-marker-alt me-1"></i><?= sanitize($ad['city'] ?? 'Pakistan') ?></span>
                <span class="ad-time"><?= timeAgo($ad['created_at']) ?></span>
              </div>
            </div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- HOW IT WORKS -->
<section class="how-section">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="section-title">How OLX Works</h2>
      <p class="section-subtitle">Simple steps to buy or sell</p>
    </div>
    <div class="row g-0">
      <div class="col-md-3 animate-on-scroll">
        <div class="how-step">
          <div class="how-icon"><i class="fas fa-user-plus"></i></div>
          <h5>Create Account</h5>
          <p>Sign up for free in seconds. No hidden charges.</p>
        </div>
      </div>
      <div class="col-md-3 animate-on-scroll">
        <div class="how-step">
          <div class="how-icon"><i class="fas fa-camera"></i></div>
          <h5>Post Your Ad</h5>
          <p>Add photos, description and price. Go live instantly.</p>
        </div>
      </div>
      <div class="col-md-3 animate-on-scroll">
        <div class="how-step">
          <div class="how-icon"><i class="fas fa-comments"></i></div>
          <h5>Get Responses</h5>
          <p>Buyers contact you directly via chat or phone.</p>
        </div>
      </div>
      <div class="col-md-3 animate-on-scroll">
        <div class="how-step">
          <div class="how-icon"><i class="fas fa-handshake"></i></div>
          <h5>Close the Deal</h5>
          <p>Meet the buyer, hand over the item, get paid.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- RECENT ADS -->
<section class="section-pad">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2 class="section-title mb-0">🆕 Fresh Listings</h2>
        <p class="section-subtitle mb-0">Recently posted ads</p>
      </div>
      <a href="<?= BASE_URL ?>/search.php" class="btn btn-outline-secondary btn-sm rounded-pill">View All <i class="fas fa-chevron-right ms-1"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($recent as $ad): ?>
      <div class="col-6 col-md-4 col-lg-3 animate-on-scroll">
        <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $ad['id'] ?>" class="text-decoration-none">
          <div class="ad-card">
            <div class="ad-card-img">
              <?php $img = getPrimaryImage($conn, $ad['id']); ?>
              <?php if (strpos($img, 'no-image') !== false): ?>
              <div class="no-image-placeholder">
                <i class="fas fa-image fa-2x mb-2"></i>
                <span style="font-size:12px">No Image</span>
              </div>
              <?php else: ?>
              <img src="<?= $img ?>" alt="<?= sanitize($ad['title']) ?>" loading="lazy">
              <?php endif; ?>
              <?php if ($ad['condition_type'] === 'new'): ?>
              <span class="ad-badge badge-new">New</span>
              <?php endif; ?>
              <button class="ad-favorite"><i class="far fa-heart"></i></button>
            </div>
            <div class="ad-card-body">
              <div class="ad-price"><?= formatPrice($ad['price']) ?></div>
              <div class="ad-title"><?= sanitize($ad['title']) ?></div>
              <div class="ad-meta">
                <span class="ad-location"><i class="fas fa-map-marker-alt me-1"></i><?= sanitize($ad['city'] ?? 'Pakistan') ?></span>
                <span class="ad-time"><?= timeAgo($ad['created_at']) ?></span>
              </div>
            </div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA BANNER -->
<section class="pb-5">
  <div class="container">
    <div class="cta-banner">
      <div>
        <h3><i class="fas fa-bullhorn me-2"></i>Ready to sell something?</h3>
        <p>It's free! Post your ad and reach millions of buyers today.</p>
      </div>
      <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-primary-custom" style="background:#002F34;color:white;font-size:16px;padding:14px 36px">
        <i class="fas fa-plus me-2"></i>Post Free Ad
      </a>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
