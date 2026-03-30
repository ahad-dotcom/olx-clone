<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = 'Search Results';

$q         = trim($_GET['q'] ?? '');
$cat_id    = intval($_GET['category'] ?? 0);
$min_price = intval($_GET['min_price'] ?? 0);
$max_price = intval($_GET['max_price'] ?? 0);
$city      = trim($_GET['city'] ?? '');
$condition = trim($_GET['condition'] ?? '');
$sort      = trim($_GET['sort'] ?? 'newest');
$featured  = intval($_GET['featured'] ?? 0);
$page      = max(1, intval($_GET['page'] ?? 1));
$per_page  = 12;

// Build WHERE
$where = ["a.status = 'active'"];
$params = [];
$types  = '';

if ($q) {
    $where[] = "(a.title LIKE ? OR a.description LIKE ?)";
    $like = "%$q%";
    $params[] = $like; $params[] = $like;
    $types .= 'ss';
}
if ($cat_id) {
    $where[] = "a.category_id = ?";
    $params[] = $cat_id; $types .= 'i';
}
if ($min_price > 0) {
    $where[] = "a.price >= ?";
    $params[] = $min_price; $types .= 'i';
}
if ($max_price > 0) {
    $where[] = "a.price <= ?";
    $params[] = $max_price; $types .= 'i';
}
if ($city) {
    $where[] = "a.city = ?";
    $params[] = $city; $types .= 's';
}
if ($condition) {
    $where[] = "a.condition_type = ?";
    $params[] = $condition; $types .= 's';
}
if ($featured) {
    $where[] = "a.is_featured = 1";
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$orderSQL = match($sort) {
    'price_asc'  => 'ORDER BY a.price ASC',
    'price_desc' => 'ORDER BY a.price DESC',
    'oldest'     => 'ORDER BY a.created_at ASC',
    default      => 'ORDER BY a.is_featured DESC, a.created_at DESC',
};

// Count total
$countSQL = "SELECT COUNT(*) as total FROM ads a JOIN categories c ON a.category_id=c.id $whereSQL";
$cstmt = $conn->prepare($countSQL);
if (!empty($params)) $cstmt->bind_param($types, ...$params);
$cstmt->execute();
$total = $cstmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $per_page);
$offset = ($page - 1) * $per_page;

// Fetch ads
$sql = "SELECT a.*, c.name as cat_name, u.name as seller_name, u.city as seller_city
        FROM ads a
        JOIN categories c ON a.category_id = c.id
        JOIN users u ON a.user_id = u.id
        $whereSQL $orderSQL LIMIT $per_page OFFSET $offset";
$astmt = $conn->prepare($sql);
if (!empty($params)) $astmt->bind_param($types, ...$params);
$astmt->execute();
$ads = $astmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categories = $conn->query("SELECT c.*, COUNT(a.id) as cnt FROM categories c LEFT JOIN ads a ON a.category_id=c.id AND a.status='active' GROUP BY c.id ORDER BY sort_order")->fetch_all(MYSQLI_ASSOC);
$cities = ['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Bahawalpur','Sargodha','Sukkur'];

$selected_cat = $cat_id ? $conn->query("SELECT name FROM categories WHERE id=$cat_id")->fetch_assoc()['name'] ?? '' : '';

// Build URL helper
function buildUrl($overrides = []) {
    $params = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null) unset($params[$k]);
        else $params[$k] = $v;
    }
    unset($params['page']);
    return '?' . http_build_query($params);
}
?>
<?php require_once 'includes/header.php'; ?>

<div class="container py-4">
  <div class="row g-4">

    <!-- Filters Sidebar -->
    <div class="col-lg-3">
      <div class="filter-card">
        <div class="filter-title"><i class="fas fa-filter me-2"></i>Filters</div>
        <form method="GET" id="filterForm">
          <?php if ($q): ?><input type="hidden" name="q" value="<?= sanitize($q) ?>"><?php endif; ?>

          <!-- Categories -->
          <div class="mb-4">
            <div class="filter-title" style="font-size:12px;border:none;padding:0;margin-bottom:10px">CATEGORIES</div>
            <div class="filter-category-item <?= !$cat_id ? 'active' : '' ?>" onclick="window.location='<?= buildUrl(['category'=>null]) ?>'">
              <span>All Categories</span>
              <span style="font-size:11px;color:var(--text-muted)"><?= number_format($total) ?></span>
            </div>
            <?php foreach ($categories as $cat): ?>
            <div class="filter-category-item <?= $cat_id == $cat['id'] ? 'active' : '' ?>"
                 onclick="window.location='<?= buildUrl(['category' => $cat['id']]) ?>'">
              <span><i class="<?= $cat['icon'] ?> me-2" style="font-size:12px"></i><?= sanitize($cat['name']) ?></span>
              <span style="font-size:11px;color:var(--text-muted)"><?= $cat['cnt'] ?></span>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- Price Range -->
          <div class="mb-4">
            <div class="filter-title" style="font-size:12px;border:none;padding:0;margin-bottom:10px">PRICE RANGE (PKR)</div>
            <div class="price-range-inputs">
              <input type="number" name="min_price" class="form-control form-control-sm" placeholder="Min" value="<?= $min_price ?: '' ?>">
              <span style="color:var(--text-muted)">—</span>
              <input type="number" name="max_price" class="form-control form-control-sm" placeholder="Max" value="<?= $max_price ?: '' ?>">
            </div>
          </div>

          <!-- City -->
          <div class="mb-4">
            <div class="filter-title" style="font-size:12px;border:none;padding:0;margin-bottom:10px">CITY</div>
            <select name="city" class="form-select form-select-sm">
              <option value="">All Cities</option>
              <?php foreach ($cities as $c): ?>
              <option value="<?= $c ?>" <?= $city === $c ? 'selected' : '' ?>><?= $c ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Condition -->
          <div class="mb-4">
            <div class="filter-title" style="font-size:12px;border:none;padding:0;margin-bottom:10px">CONDITION</div>
            <?php foreach ([''=>'All','new'=>'New','used'=>'Used','refurbished'=>'Refurbished'] as $val => $label): ?>
            <div class="form-check mb-1">
              <input class="form-check-input" type="radio" name="condition" value="<?= $val ?>"
                     id="cond_<?= $val ?: 'all' ?>" <?= $condition === $val ? 'checked' : '' ?>>
              <label class="form-check-label" for="cond_<?= $val ?: 'all' ?>" style="font-size:13px"><?= $label ?></label>
            </div>
            <?php endforeach; ?>
          </div>

          <?php if ($cat_id): ?><input type="hidden" name="category" value="<?= $cat_id ?>"><?php endif; ?>

          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-sm" style="background:var(--primary);color:white;border-radius:8px">Apply Filters</button>
            <a href="<?= BASE_URL ?>/search.php" class="btn btn-sm btn-outline-secondary" style="border-radius:8px">Clear All</a>
          </div>
        </form>
      </div>
    </div>

    <!-- Results -->
    <div class="col-lg-9">
      <!-- Search Results Header -->
      <div class="search-results-header">
        <div>
          <?php if ($q || $selected_cat): ?>
          <h5 style="font-weight:700;margin:0;color:var(--primary)">
            <?= $q ? '"' . sanitize($q) . '"' : sanitize($selected_cat) ?>
          </h5>
          <?php endif; ?>
          <p class="mb-0 text-muted" style="font-size:13px">
            <strong><?= number_format($total) ?></strong> ads found
            <?php if ($city): ?> in <strong><?= sanitize($city) ?></strong><?php endif; ?>
          </p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <label style="font-size:13px;color:var(--text-muted);white-space:nowrap">Sort by:</label>
          <select class="form-select sort-select" onchange="
            var url = new URL(window.location);
            url.searchParams.set('sort', this.value);
            url.searchParams.delete('page');
            window.location = url;">
            <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest First</option>
            <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>>Price: Low to High</option>
            <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High to Low</option>
            <option value="oldest" <?= $sort==='oldest'?'selected':'' ?>>Oldest First</option>
          </select>
        </div>
      </div>

      <!-- Active Filters Tags -->
      <?php if ($q || $cat_id || $min_price || $max_price || $city || $condition): ?>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?php if ($q): ?><span class="badge bg-primary rounded-pill"><?= sanitize($q) ?> <a href="<?= buildUrl(['q'=>null]) ?>" style="color:white;margin-left:4px">×</a></span><?php endif; ?>
        <?php if ($selected_cat): ?><span class="badge bg-secondary rounded-pill"><?= sanitize($selected_cat) ?> <a href="<?= buildUrl(['category'=>null]) ?>" style="color:white;margin-left:4px">×</a></span><?php endif; ?>
        <?php if ($city): ?><span class="badge bg-info rounded-pill"><?= sanitize($city) ?> <a href="<?= buildUrl(['city'=>null]) ?>" style="color:white;margin-left:4px">×</a></span><?php endif; ?>
        <?php if ($condition): ?><span class="badge bg-warning text-dark rounded-pill"><?= ucfirst($condition) ?> <a href="<?= buildUrl(['condition'=>null]) ?>" style="color:inherit;margin-left:4px">×</a></span><?php endif; ?>
        <?php if ($min_price || $max_price): ?><span class="badge bg-success rounded-pill">Rs <?= $min_price ?>–<?= $max_price ?: '∞' ?> <a href="<?= buildUrl(['min_price'=>null,'max_price'=>null]) ?>" style="color:white;margin-left:4px">×</a></span><?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Ads Grid -->
      <?php if (!empty($ads)): ?>
      <div class="row g-3">
        <?php foreach ($ads as $ad): ?>
        <div class="col-6 col-md-4">
          <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $ad['id'] ?>" class="text-decoration-none">
            <div class="ad-card">
              <div class="ad-card-img">
                <?php $img = getPrimaryImage($conn, $ad['id']); ?>
                <?php if (strpos($img,'no-image') !== false): ?>
                <div class="no-image-placeholder"><i class="fas fa-image fa-2x mb-1"></i><small>No Image</small></div>
                <?php else: ?>
                <img src="<?= $img ?>" alt="<?= sanitize($ad['title']) ?>" loading="lazy">
                <?php endif; ?>
                <?php if ($ad['is_featured']): ?><span class="ad-badge badge-featured"><i class="fas fa-star me-1"></i>Featured</span><?php endif; ?>
                <?php if ($ad['condition_type'] === 'new'): ?><span class="ad-badge badge-new" style="left:auto;right:10px">New</span><?php endif; ?>
                <button class="ad-favorite"><i class="far fa-heart"></i></button>
              </div>
              <div class="ad-card-body">
                <div class="ad-price"><?= formatPrice($ad['price']) ?></div>
                <div class="ad-title"><?= sanitize($ad['title']) ?></div>
                <div class="ad-meta">
                  <span><i class="fas fa-map-marker-alt me-1" style="color:var(--accent)"></i><?= sanitize($ad['city'] ?? 'Pakistan') ?></span>
                  <span><?= timeAgo($ad['created_at']) ?></span>
                </div>
              </div>
            </div>
          </a>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <nav class="mt-4">
        <ul class="pagination justify-content-center flex-wrap">
          <?php if ($page > 1): ?>
          <li class="page-item">
            <a class="page-link" href="<?= buildUrl(['page' => $page - 1]) ?>"><i class="fas fa-chevron-left"></i></a>
          </li>
          <?php endif; ?>
          <?php
          $start = max(1, $page - 2);
          $end = min($total_pages, $page + 2);
          for ($p = $start; $p <= $end; $p++):
          ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= buildUrl(['page' => $p]) ?>"><?= $p ?></a>
          </li>
          <?php endfor; ?>
          <?php if ($page < $total_pages): ?>
          <li class="page-item">
            <a class="page-link" href="<?= buildUrl(['page' => $page + 1]) ?>"><i class="fas fa-chevron-right"></i></a>
          </li>
          <?php endif; ?>
        </ul>
      </nav>
      <?php endif; ?>

      <?php else: ?>
      <!-- No Results -->
      <div class="card-plain text-center py-5">
        <i class="fas fa-search fa-4x mb-3" style="color:var(--border)"></i>
        <h4 style="font-weight:700;color:var(--text-muted)">No ads found</h4>
        <p class="text-muted mb-4">Try different keywords, remove filters, or browse all categories.</p>
        <a href="<?= BASE_URL ?>/search.php" class="btn btn-primary-custom">Browse All Ads</a>
        <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-yellow ms-2">Post an Ad</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
