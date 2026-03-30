<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

// Fetch ad with seller info
$stmt = $conn->prepare("
  SELECT a.*, c.name as cat_name, c.slug as cat_slug, c.id as cat_id,
         u.name as seller_name, u.phone as seller_phone, u.city as seller_city,
         u.profile_image as seller_avatar, u.id as seller_id, u.created_at as member_since
  FROM ads a
  JOIN categories c ON a.category_id = c.id
  JOIN users u ON a.user_id = u.id
  WHERE a.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$ad = $stmt->get_result()->fetch_assoc();
if (!$ad) { setFlash('error','Ad not found.'); redirect('index.php'); }

// Increment views
$conn->query("UPDATE ads SET views = views + 1 WHERE id = $id");

// Get images
$images = getAdImages($conn, $id);

// Seller ad count
$seller_ads = $conn->prepare("SELECT COUNT(*) as c FROM ads WHERE user_id = ? AND status='active'");
$seller_ads->bind_param("i", $ad['seller_id']);
$seller_ads->execute();
$seller_ad_count = $seller_ads->get_result()->fetch_assoc()['c'];

// Related ads
$related = $conn->prepare("
  SELECT a.*, c.name as cat_name
  FROM ads a JOIN categories c ON a.category_id = c.id
  WHERE a.category_id = ? AND a.id != ? AND a.status = 'active'
  ORDER BY a.created_at DESC LIMIT 4
");
$related->bind_param("ii", $ad['cat_id'], $id);
$related->execute();
$related_ads = $related->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = $ad['title'];
?>
<?php require_once '../includes/header.php'; ?>

<div class="container py-4">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/search.php?category=<?= $ad['cat_id'] ?>"><?= sanitize($ad['cat_name']) ?></a></li>
      <li class="breadcrumb-item active"><?= sanitize(substr($ad['title'],0,40)) ?>...</li>
    </ol>
  </nav>

  <?php if ($ad['status'] === 'sold'): ?>
  <div class="alert alert-warning mb-4"><i class="fas fa-check-circle me-2"></i>This item has been marked as <strong>SOLD</strong>.</div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Left: Images + Description -->
    <div class="col-lg-8">
      <!-- Image Gallery -->
      <div class="card-plain p-0 overflow-hidden mb-4">
        <?php if (!empty($images)): ?>
        <div style="background:#000;border-radius:12px 12px 0 0;overflow:hidden">
          <img id="mainAdImg" src="<?= BASE_URL ?>/uploads/ads/<?= $images[0]['image_path'] ?>"
               alt="<?= sanitize($ad['title']) ?>"
               class="ad-view-img-main"
               style="border-radius:12px 12px 0 0;display:block">
        </div>
        <?php if (count($images) > 1): ?>
        <div class="d-flex gap-2 p-3 flex-wrap">
          <?php foreach ($images as $k => $img): ?>
          <img src="<?= BASE_URL ?>/uploads/ads/<?= $img['image_path'] ?>"
               class="ad-thumb <?= $k === 0 ? 'active' : '' ?>"
               data-src="<?= BASE_URL ?>/uploads/ads/<?= $img['image_path'] ?>"
               alt="img <?= $k+1 ?>">
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div style="height:300px;background:#e8eef0;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-direction:column;color:#adb5bd">
          <i class="fas fa-image fa-4x mb-3"></i><p>No images uploaded</p>
        </div>
        <?php endif; ?>
      </div>

      <!-- Ad Details -->
      <div class="card-plain mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h1 style="font-size:1.4rem;font-weight:800;color:var(--primary);margin-bottom:4px"><?= sanitize($ad['title']) ?></h1>
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <span class="badge bg-light text-dark border"><i class="fas fa-tag me-1"></i><?= sanitize($ad['cat_name']) ?></span>
              <span class="badge-condition badge-<?= $ad['condition_type'] === 'new' ? 'new-item' : ($ad['condition_type'] === 'refurbished' ? 'refurbished' : 'used') ?>">
                <?= ucfirst($ad['condition_type']) ?>
              </span>
              <span style="font-size:12px;color:var(--text-muted)"><i class="fas fa-eye me-1"></i><?= number_format($ad['views']) ?> views</span>
            </div>
          </div>
          <?php if (isLoggedIn() && $_SESSION['user_id'] == $ad['seller_id']): ?>
          <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/ads/edit.php?id=<?= $ad['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill">
              <i class="fas fa-edit me-1"></i>Edit
            </a>
            <a href="<?= BASE_URL ?>/ads/delete.php?id=<?= $ad['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill confirm-delete">
              <i class="fas fa-trash me-1"></i>Delete
            </a>
          </div>
          <?php endif; ?>
        </div>

        <div class="ad-detail-price mb-3"><?= formatPrice($ad['price']) ?></div>

        <!-- Info Table -->
        <div class="detail-info-item">
          <i class="fas fa-map-marker-alt"></i>
          <span>Location</span>
          <span><?= sanitize($ad['city'] ?? 'N/A') ?><?= !empty($ad['location_detail']) ? ', ' . sanitize($ad['location_detail']) : '' ?></span>
        </div>
        <div class="detail-info-item">
          <i class="fas fa-box"></i>
          <span>Condition</span>
          <span><?= ucfirst($ad['condition_type']) ?></span>
        </div>
        <div class="detail-info-item">
          <i class="fas fa-calendar-alt"></i>
          <span>Posted</span>
          <span><?= date('d M Y', strtotime($ad['created_at'])) ?> (<?= timeAgo($ad['created_at']) ?>)</span>
        </div>
        <div class="detail-info-item">
          <i class="fas fa-tag"></i>
          <span>Category</span>
          <a href="<?= BASE_URL ?>/search.php?category=<?= $ad['cat_id'] ?>" style="color:var(--primary);font-weight:600"><?= sanitize($ad['cat_name']) ?></a>
        </div>
        <div class="detail-info-item">
          <i class="fas fa-info-circle"></i>
          <span>Status</span>
          <span class="badge <?= $ad['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($ad['status']) ?></span>
        </div>
      </div>

      <!-- Description -->
      <div class="card-plain mb-4">
        <h5 style="font-weight:700;color:var(--primary);border-bottom:3px solid var(--yellow);padding-bottom:8px;margin-bottom:16px;display:inline-block">Description</h5>
        <div style="font-size:14.5px;line-height:1.8;color:var(--text);white-space:pre-line"><?= nl2br(sanitize($ad['description'])) ?></div>
      </div>

      <!-- Related Ads -->
      <?php if (!empty($related_ads)): ?>
      <div class="card-plain">
        <h5 style="font-weight:700;color:var(--primary);margin-bottom:16px">More in <?= sanitize($ad['cat_name']) ?></h5>
        <div class="row g-3">
          <?php foreach ($related_ads as $rel): ?>
          <div class="col-6 col-md-3">
            <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $rel['id'] ?>" class="text-decoration-none">
              <div class="ad-card">
                <div class="ad-card-img">
                  <?php $ri = getPrimaryImage($conn, $rel['id']); ?>
                  <?php if (strpos($ri,'no-image') !== false): ?>
                  <div class="no-image-placeholder"><i class="fas fa-image fa-2x"></i></div>
                  <?php else: ?>
                  <img src="<?= $ri ?>" alt="<?= sanitize($rel['title']) ?>" loading="lazy">
                  <?php endif; ?>
                </div>
                <div class="ad-card-body">
                  <div class="ad-price" style="font-size:.95rem"><?= formatPrice($rel['price']) ?></div>
                  <div class="ad-title" style="font-size:12.5px"><?= sanitize($rel['title']) ?></div>
                </div>
              </div>
            </a>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Right: Seller Card + Contact -->
    <div class="col-lg-4">
      <!-- Price -->
      <div class="seller-card mb-4" style="background:linear-gradient(135deg,var(--primary),var(--primary-light));color:white">
        <div class="text-center">
          <div style="font-size:2.2rem;font-weight:800;color:var(--yellow)"><?= formatPrice($ad['price']) ?></div>
          <div style="font-size:12px;opacity:.7;margin-top:2px">Negotiable</div>
        </div>
        <?php if (isLoggedIn() && $_SESSION['user_id'] != $ad['seller_id'] && $ad['status'] === 'active'): ?>
        <div class="d-grid gap-2 mt-4">
          <a href="<?= BASE_URL ?>/chat/index.php?ad_id=<?= $ad['id'] ?>&seller_id=<?= $ad['seller_id'] ?>" class="btn btn-accent">
            <i class="fas fa-comments me-2"></i>Chat with Seller
          </a>
          <?php if (!empty($ad['seller_phone'])): ?>
          <button onclick="revealPhone(this)" data-phone="<?= sanitize($ad['seller_phone']) ?>" class="btn" style="background:var(--yellow);color:var(--primary);font-weight:700;border-radius:25px;border:none">
            <i class="fas fa-phone me-2"></i>Show Phone Number
          </button>
          <?php endif; ?>
        </div>
        <?php elseif (!isLoggedIn()): ?>
        <div class="d-grid gap-2 mt-4">
          <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-accent">
            <i class="fas fa-sign-in-alt me-2"></i>Login to Contact Seller
          </a>
        </div>
        <?php elseif ($_SESSION['user_id'] == $ad['seller_id']): ?>
        <div class="d-grid gap-2 mt-4">
          <a href="<?= BASE_URL ?>/ads/edit.php?id=<?= $ad['id'] ?>" class="btn btn-yellow">
            <i class="fas fa-edit me-2"></i>Edit Your Ad
          </a>
          <?php if ($ad['status'] === 'active'): ?>
          <a href="<?= BASE_URL ?>/ads/mark-sold.php?id=<?= $ad['id'] ?>" class="btn btn-outline-light" onclick="return confirm('Mark this ad as sold?')">
            <i class="fas fa-check me-2"></i>Mark as Sold
          </a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Seller Info -->
      <div class="seller-card mb-4">
        <h6 style="font-weight:700;color:var(--primary);margin-bottom:16px"><i class="fas fa-user-circle me-2"></i>Seller Information</h6>
        <div class="d-flex align-items-center gap-3 mb-4">
          <?php if (!empty($ad['seller_avatar'])): ?>
          <img src="<?= BASE_URL ?>/uploads/avatars/<?= $ad['seller_avatar'] ?>" class="seller-avatar" alt="seller">
          <?php else: ?>
          <div class="seller-avatar-placeholder"><?= strtoupper(substr($ad['seller_name'],0,1)) ?></div>
          <?php endif; ?>
          <div>
            <div style="font-weight:700;font-size:15px"><?= sanitize($ad['seller_name']) ?></div>
            <div style="font-size:12px;color:var(--text-muted)"><i class="fas fa-map-marker-alt me-1"></i><?= sanitize($ad['seller_city'] ?? 'Pakistan') ?></div>
            <div style="font-size:12px;color:var(--text-muted)"><i class="fas fa-calendar me-1"></i>Member since <?= date('M Y', strtotime($ad['member_since'])) ?></div>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <div style="background:var(--bg);border-radius:8px;padding:12px;text-align:center">
              <div style="font-size:1.2rem;font-weight:800;color:var(--primary)"><?= $seller_ad_count ?></div>
              <div style="font-size:11px;color:var(--text-muted)">Active Ads</div>
            </div>
          </div>
          <div class="col-6">
            <div style="background:var(--bg);border-radius:8px;padding:12px;text-align:center">
              <div style="font-size:1.2rem;font-weight:800;color:#2e7d32"><i class="fas fa-star" style="font-size:14px"></i> 5.0</div>
              <div style="font-size:11px;color:var(--text-muted)">Rating</div>
            </div>
          </div>
        </div>
        <a href="<?= BASE_URL ?>/profile/view.php?id=<?= $ad['seller_id'] ?>" class="btn btn-outline-secondary w-100 rounded-pill" style="font-size:13px">
          <i class="fas fa-list me-2"></i>View All Ads by Seller
        </a>
      </div>

      <!-- Safety Tips -->
      <div class="card-plain" style="background:#fff8e1">
        <h6 style="font-weight:700;color:#e65100;margin-bottom:12px"><i class="fas fa-shield-alt me-2"></i>Safety Tips</h6>
        <ul style="font-size:12px;color:var(--text);line-height:1.9;padding-left:16px;margin:0">
          <li>Meet in a safe, public place</li>
          <li>Don't pay in advance</li>
          <li>Verify item before payment</li>
          <li>Report suspicious listings</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
function revealPhone(btn) {
  const phone = btn.dataset.phone;
  btn.innerHTML = '<i class="fas fa-phone me-2"></i>' + phone;
  btn.onclick = function() { copyPhone(phone); };
}
</script>

<?php require_once '../includes/footer.php'; ?>
