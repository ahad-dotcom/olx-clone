<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'My Profile';
requireLogin();

$uid = $_SESSION['user_id'];
$user = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user->bind_param("i", $uid);
$user->execute();
$user = $user->get_result()->fetch_assoc();

$total_ads   = $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid")->fetch_assoc()['c'];
$active_ads  = $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid AND status='active'")->fetch_assoc()['c'];
$sold_ads    = $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid AND status='sold'")->fetch_assoc()['c'];
$total_views = $conn->query("SELECT SUM(views) as c FROM ads WHERE user_id=$uid")->fetch_assoc()['c'] ?? 0;
?>
<?php require_once '../includes/header.php'; ?>

<div class="container py-4">
  <div class="row g-4">
    <div class="col-lg-4">
      <!-- Profile Header -->
      <div class="profile-header-card mb-4">
        <div class="d-flex align-items-center gap-3 mb-4">
          <?php if (!empty($user['profile_image'])): ?>
          <div class="profile-avatar-wrap">
            <img src="<?= BASE_URL ?>/uploads/avatars/<?= $user['profile_image'] ?>" alt="avatar">
          </div>
          <?php else: ?>
          <div class="profile-avatar-placeholder"><?= strtoupper(substr($user['name'],0,1)) ?></div>
          <?php endif; ?>
          <div>
            <h4 style="font-weight:800;margin:0;color:white"><?= sanitize($user['name']) ?></h4>
            <div style="font-size:12px;opacity:.7"><i class="fas fa-map-marker-alt me-1"></i><?= sanitize($user['city'] ?? 'Pakistan') ?></div>
            <div style="font-size:12px;opacity:.7"><i class="fas fa-calendar me-1"></i>Member since <?= date('M Y', strtotime($user['created_at'])) ?></div>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-3">
            <div class="profile-stat">
              <div class="profile-stat-num"><?= $total_ads ?></div>
              <div class="profile-stat-label">Total</div>
            </div>
          </div>
          <div class="col-3">
            <div class="profile-stat">
              <div class="profile-stat-num"><?= $active_ads ?></div>
              <div class="profile-stat-label">Active</div>
            </div>
          </div>
          <div class="col-3">
            <div class="profile-stat">
              <div class="profile-stat-num"><?= $sold_ads ?></div>
              <div class="profile-stat-label">Sold</div>
            </div>
          </div>
          <div class="col-3">
            <div class="profile-stat">
              <div class="profile-stat-num"><?= number_format($total_views) ?></div>
              <div class="profile-stat-label">Views</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Profile Info -->
      <div class="card-plain mb-4">
        <h6 style="font-weight:700;color:var(--primary);margin-bottom:16px"><i class="fas fa-user me-2"></i>Account Details</h6>
        <div class="detail-info-item">
          <i class="fas fa-envelope"></i>
          <span>Email</span>
          <span><?= sanitize($user['email']) ?></span>
        </div>
        <div class="detail-info-item">
          <i class="fas fa-phone"></i>
          <span>Phone</span>
          <span><?= $user['phone'] ? sanitize($user['phone']) : '<span class="text-muted">Not set</span>' ?></span>
        </div>
        <div class="detail-info-item">
          <i class="fas fa-city"></i>
          <span>City</span>
          <span><?= $user['city'] ? sanitize($user['city']) : '<span class="text-muted">Not set</span>' ?></span>
        </div>
        <div class="mt-3">
          <a href="<?= BASE_URL ?>/profile/edit.php" class="btn btn-primary-custom w-100">
            <i class="fas fa-edit me-2"></i>Edit Profile
          </a>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="card-plain">
        <h6 style="font-weight:700;color:var(--primary);margin-bottom:16px"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
        <div class="d-grid gap-2">
          <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-yellow">
            <i class="fas fa-plus me-2"></i>Post New Ad
          </a>
          <a href="<?= BASE_URL ?>/profile/my-ads.php" class="btn btn-outline-secondary">
            <i class="fas fa-list me-2"></i>Manage My Ads
          </a>
          <a href="<?= BASE_URL ?>/chat/index.php" class="btn btn-outline-secondary">
            <i class="fas fa-comments me-2"></i>My Messages
          </a>
        </div>
      </div>
    </div>

    <!-- Recent Ads -->
    <div class="col-lg-8">
      <div class="card-plain">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h5 style="font-weight:700;color:var(--primary);margin:0"><i class="fas fa-list me-2"></i>My Recent Ads</h5>
          <a href="<?= BASE_URL ?>/profile/my-ads.php" class="btn btn-sm btn-outline-secondary rounded-pill">View All</a>
        </div>

        <?php
        $my_ads = $conn->query("
          SELECT a.*, c.name as cat_name
          FROM ads a JOIN categories c ON a.category_id=c.id
          WHERE a.user_id=$uid ORDER BY a.created_at DESC LIMIT 6
        ")->fetch_all(MYSQLI_ASSOC);
        ?>

        <?php if (empty($my_ads)): ?>
        <div class="text-center py-4">
          <i class="fas fa-box-open fa-3x mb-3" style="color:var(--border)"></i>
          <p class="text-muted">You haven't posted any ads yet.</p>
          <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-primary-custom">Post Your First Ad</a>
        </div>
        <?php else: ?>
        <div class="row g-3">
          <?php foreach ($my_ads as $ad): ?>
          <div class="col-md-6">
            <div class="d-flex gap-3 p-3 rounded-3 border" style="background:var(--bg)">
              <?php $img = getPrimaryImage($conn, $ad['id']); ?>
              <div style="width:70px;height:65px;border-radius:8px;overflow:hidden;flex-shrink:0;background:#e8eef0">
                <?php if (strpos($img,'no-image') === false): ?>
                <img src="<?= $img ?>" style="width:100%;height:100%;object-fit:cover" alt="">
                <?php else: ?>
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#adb5bd"><i class="fas fa-image"></i></div>
                <?php endif; ?>
              </div>
              <div style="flex:1;min-width:0">
                <div style="font-weight:700;font-size:13px;color:var(--primary)"><?= formatPrice($ad['price']) ?></div>
                <div style="font-size:12.5px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= sanitize($ad['title']) ?></div>
                <div style="font-size:11px;color:var(--text-muted)"><?= timeAgo($ad['created_at']) ?> • <?= sanitize($ad['cat_name']) ?></div>
                <div class="d-flex gap-1 mt-1">
                  <span class="badge <?= $ad['status']==='active'?'bg-success':($ad['status']==='sold'?'bg-danger':'bg-secondary') ?>" style="font-size:10px"><?= ucfirst($ad['status']) ?></span>
                  <span class="badge bg-light text-muted border" style="font-size:10px"><i class="fas fa-eye me-1"></i><?= $ad['views'] ?></span>
                </div>
              </div>
              <div class="d-flex flex-column gap-1">
                <a href="<?= BASE_URL ?>/ads/edit.php?id=<?= $ad['id'] ?>" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:3px 8px"><i class="fas fa-edit"></i></a>
                <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $ad['id'] ?>" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:3px 8px"><i class="fas fa-eye"></i></a>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
