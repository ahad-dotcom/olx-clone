<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$uid = intval($_GET['id'] ?? 0);
if (!$uid) redirect('index.php');

$stmt = $conn->prepare("SELECT id, name, city, profile_image, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) { setFlash('error','User not found.'); redirect('index.php'); }

$pageTitle = sanitize($user['name']) . "'s Ads";

$total_ads  = $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid AND status='active'")->fetch_assoc()['c'];
$total_sold = $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid AND status='sold'")->fetch_assoc()['c'];

$page    = max(1, intval($_GET['page'] ?? 1));
$per     = 12;
$offset  = ($page - 1) * $per;
$total_p = ceil($total_ads / $per);

$ads = $conn->query("
  SELECT a.*, c.name as cat_name FROM ads a
  JOIN categories c ON a.category_id=c.id
  WHERE a.user_id=$uid AND a.status='active'
  ORDER BY a.created_at DESC LIMIT $per OFFSET $offset
")->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once '../includes/header.php'; ?>

<div class="container py-4">
  <div class="row g-4">
    <div class="col-lg-3">
      <div class="seller-card text-center mb-4">
        <?php if (!empty($user['profile_image'])): ?>
        <img src="<?= BASE_URL ?>/uploads/avatars/<?= $user['profile_image'] ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:4px solid var(--yellow);margin-bottom:12px" alt="">
        <?php else: ?>
        <div style="width:90px;height:90px;border-radius:50%;background:var(--primary);color:var(--yellow);display:flex;align-items:center;justify-content:center;font-size:36px;font-weight:700;margin:0 auto 12px;border:4px solid var(--yellow)">
          <?= strtoupper(substr($user['name'],0,1)) ?>
        </div>
        <?php endif; ?>
        <h5 style="font-weight:700;color:var(--primary)"><?= sanitize($user['name']) ?></h5>
        <p style="font-size:12px;color:var(--text-muted)"><i class="fas fa-map-marker-alt me-1"></i><?= sanitize($user['city'] ?? 'Pakistan') ?></p>
        <p style="font-size:12px;color:var(--text-muted)"><i class="fas fa-calendar me-1"></i>Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
        <div class="row g-2 mt-2">
          <div class="col-6">
            <div style="background:var(--bg);border-radius:8px;padding:10px">
              <div style="font-weight:800;color:var(--primary);font-size:1.2rem"><?= $total_ads ?></div>
              <div style="font-size:11px;color:var(--text-muted)">Active Ads</div>
            </div>
          </div>
          <div class="col-6">
            <div style="background:var(--bg);border-radius:8px;padding:10px">
              <div style="font-weight:800;color:#c62828;font-size:1.2rem"><?= $total_sold ?></div>
              <div style="font-size:11px;color:var(--text-muted)">Sold</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-9">
      <h5 style="font-weight:700;color:var(--primary);margin-bottom:20px">
        Ads by <?= sanitize($user['name']) ?> (<?= $total_ads ?>)
      </h5>
      <?php if (empty($ads)): ?>
      <div class="card-plain text-center py-5">
        <i class="fas fa-box-open fa-3x mb-3" style="color:var(--border)"></i>
        <p class="text-muted">This seller has no active ads.</p>
      </div>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($ads as $ad): ?>
        <div class="col-6 col-md-4">
          <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $ad['id'] ?>" class="text-decoration-none">
            <div class="ad-card">
              <div class="ad-card-img">
                <?php $img = getPrimaryImage($conn, $ad['id']); ?>
                <?php if (strpos($img,'no-image') !== false): ?>
                <div class="no-image-placeholder"><i class="fas fa-image fa-2x"></i></div>
                <?php else: ?>
                <img src="<?= $img ?>" alt="<?= sanitize($ad['title']) ?>" loading="lazy">
                <?php endif; ?>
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
      <?php if ($total_p > 1): ?>
      <nav class="mt-4">
        <ul class="pagination justify-content-center">
          <?php for ($p=1;$p<=$total_p;$p++): ?>
          <li class="page-item <?= $p===$page?'active':'' ?>">
            <a class="page-link" href="?id=<?= $uid ?>&page=<?= $p ?>"><?= $p ?></a>
          </li>
          <?php endfor; ?>
        </ul>
      </nav>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
