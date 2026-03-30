<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'My Ads';
requireLogin();

$uid    = $_SESSION['user_id'];
$status = $_GET['status'] ?? 'all';
$page   = max(1, intval($_GET['page'] ?? 1));
$per    = 12;

$where = "WHERE a.user_id = $uid";
if ($status === 'active') $where .= " AND a.status='active'";
elseif ($status === 'sold') $where .= " AND a.status='sold'";

$total = $conn->query("SELECT COUNT(*) as c FROM ads a $where")->fetch_assoc()['c'];
$total_pages = ceil($total / $per);
$offset = ($page - 1) * $per;

$ads = $conn->query("
  SELECT a.*, c.name as cat_name
  FROM ads a JOIN categories c ON a.category_id=c.id
  $where ORDER BY a.created_at DESC LIMIT $per OFFSET $offset
")->fetch_all(MYSQLI_ASSOC);

$counts = [
  'all'    => $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid")->fetch_assoc()['c'],
  'active' => $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid AND status='active'")->fetch_assoc()['c'],
  'sold'   => $conn->query("SELECT COUNT(*) as c FROM ads WHERE user_id=$uid AND status='sold'")->fetch_assoc()['c'],
];
?>
<?php require_once '../includes/header.php'; ?>

<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
      <h4 style="font-weight:800;color:var(--primary);margin:0">My Ads</h4>
      <p class="text-muted mb-0" style="font-size:13px"><?= $counts['all'] ?> total ads</p>
    </div>
    <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-post-ad">
      <i class="fas fa-plus me-2"></i>Post New Ad
    </a>
  </div>

  <!-- Status Tabs -->
  <ul class="nav nav-pills mb-4 gap-1">
    <li class="nav-item">
      <a href="?status=all" class="nav-link <?= $status==='all'?'active':'' ?>" style="<?= $status==='all'?'background:var(--primary)':'' ?>">
        All <span class="badge bg-white text-dark ms-1"><?= $counts['all'] ?></span>
      </a>
    </li>
    <li class="nav-item">
      <a href="?status=active" class="nav-link <?= $status==='active'?'active':'' ?>" style="<?= $status==='active'?'background:var(--primary)':'' ?>">
        Active <span class="badge bg-white text-dark ms-1"><?= $counts['active'] ?></span>
      </a>
    </li>
    <li class="nav-item">
      <a href="?status=sold" class="nav-link <?= $status==='sold'?'active':'' ?>" style="<?= $status==='sold'?'background:var(--primary)':'' ?>">
        Sold <span class="badge bg-white text-dark ms-1"><?= $counts['sold'] ?></span>
      </a>
    </li>
  </ul>

  <?php if (empty($ads)): ?>
  <div class="card-plain text-center py-5">
    <i class="fas fa-box-open fa-4x mb-3" style="color:var(--border)"></i>
    <h5 style="font-weight:700;color:var(--text-muted)">No ads found</h5>
    <p class="text-muted">Start selling by posting your first ad!</p>
    <a href="<?= BASE_URL ?>/ads/post.php" class="btn btn-primary-custom mt-2">Post Free Ad</a>
  </div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($ads as $ad): ?>
    <div class="col-12">
      <div class="card-plain p-0 overflow-hidden">
        <div class="d-flex gap-0">
          <!-- Image -->
          <div style="width:140px;height:110px;flex-shrink:0;background:#e8eef0;overflow:hidden">
            <?php $img = getPrimaryImage($conn, $ad['id']); ?>
            <?php if (strpos($img,'no-image') === false): ?>
            <img src="<?= $img ?>" style="width:100%;height:100%;object-fit:cover" alt="">
            <?php else: ?>
            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#adb5bd;flex-direction:column">
              <i class="fas fa-image fa-lg"></i>
              <small style="font-size:10px">No image</small>
            </div>
            <?php endif; ?>
          </div>
          <!-- Content -->
          <div class="d-flex flex-column justify-content-between p-3 flex-grow-1">
            <div>
              <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                <div>
                  <div style="font-weight:700;font-size:14px;color:var(--primary)"><?= formatPrice($ad['price']) ?></div>
                  <div style="font-weight:600;font-size:14px"><?= sanitize($ad['title']) ?></div>
                  <div style="font-size:12px;color:var(--text-muted)"><?= sanitize($ad['cat_name']) ?> • <?= sanitize($ad['city'] ?? 'Pakistan') ?> • <?= timeAgo($ad['created_at']) ?></div>
                </div>
                <div class="d-flex gap-2 align-items-center flex-wrap">
                  <span class="badge <?= $ad['status']==='active'?'bg-success':($ad['status']==='sold'?'bg-danger':'bg-secondary') ?>">
                    <?= ucfirst($ad['status']) ?>
                  </span>
                  <span style="font-size:12px;color:var(--text-muted)"><i class="fas fa-eye me-1"></i><?= number_format($ad['views']) ?> views</span>
                </div>
              </div>
            </div>
            <div class="d-flex gap-2 mt-2 flex-wrap">
              <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $ad['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill" style="font-size:12px">
                <i class="fas fa-eye me-1"></i>View
              </a>
              <a href="<?= BASE_URL ?>/ads/edit.php?id=<?= $ad['id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill" style="font-size:12px">
                <i class="fas fa-edit me-1"></i>Edit
              </a>
              <?php if ($ad['status'] === 'active'): ?>
              <a href="<?= BASE_URL ?>/ads/mark-sold.php?id=<?= $ad['id'] ?>" class="btn btn-sm btn-outline-success rounded-pill confirm-delete" style="font-size:12px"
                 onclick="return confirm('Mark this ad as sold?')">
                <i class="fas fa-check me-1"></i>Mark Sold
              </a>
              <?php endif; ?>
              <a href="<?= BASE_URL ?>/ads/delete.php?id=<?= $ad['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill confirm-delete" style="font-size:12px">
                <i class="fas fa-trash me-1"></i>Delete
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if ($total_pages > 1): ?>
  <nav class="mt-4">
    <ul class="pagination justify-content-center">
      <?php for ($p = 1; $p <= $total_pages; $p++): ?>
      <li class="page-item <?= $p === $page ? 'active' : '' ?>">
        <a class="page-link" href="?status=<?= $status ?>&page=<?= $p ?>"><?= $p ?></a>
      </li>
      <?php endfor; ?>
    </ul>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
