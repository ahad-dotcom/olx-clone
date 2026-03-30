<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'Edit Ad';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

$stmt = $conn->prepare("SELECT * FROM ads WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$ad = $stmt->get_result()->fetch_assoc();
if (!$ad) { setFlash('error','Ad not found or access denied.'); redirect('profile/my-ads.php'); }

$categories = getCategories($conn);
$existing_images = getAdImages($conn, $id);
$cities = ['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Bahawalpur','Sargodha','Sukkur'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $title    = trim($_POST['title'] ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $price    = floatval($_POST['price'] ?? 0);
        $cat_id   = intval($_POST['category_id'] ?? 0);
        $cond     = $_POST['condition_type'] ?? 'used';
        $city     = trim($_POST['city'] ?? '');
        $location = trim($_POST['location_detail'] ?? '');

        if (empty($title)) $errors[] = 'Title is required.';
        if (empty($desc)) $errors[] = 'Description is required.';
        if ($price <= 0) $errors[] = 'Please enter a valid price.';
        if ($cat_id <= 0) $errors[] = 'Please select a category.';

        if (empty($errors)) {
            $ustmt = $conn->prepare("UPDATE ads SET title=?, description=?, price=?, category_id=?, condition_type=?, city=?, location_detail=? WHERE id=? AND user_id=?");
            $ustmt->bind_param("ssdisssi i", $title, $desc, $price, $cat_id, $cond, $city, $location, $id, $_SESSION['user_id']);
            // fix bind
            $ustmt = $conn->prepare("UPDATE ads SET title=?,description=?,price=?,category_id=?,condition_type=?,city=?,location_detail=? WHERE id=? AND user_id=?");
            $ustmt->bind_param("ssdiissii", $title, $desc, $price, $cat_id, $cond, $city, $location, $id, $_SESSION['user_id']);
            $ustmt->execute();

            // Handle new images
            if (!empty($_FILES['images']['name'][0])) {
                foreach ($_FILES['images']['tmp_name'] as $k => $tmp) {
                    if ($_FILES['images']['error'][$k] === UPLOAD_ERR_OK) {
                        $file = ['name'=>$_FILES['images']['name'][$k],'tmp_name'=>$tmp,'size'=>$_FILES['images']['size'][$k]];
                        $filename = uploadImage($file);
                        if ($filename) {
                            $noImages = count($existing_images) === 0;
                            $isPrimary = ($k === 0 && $noImages) ? 1 : 0;
                            $is = $conn->prepare("INSERT INTO ad_images (ad_id,image_path,is_primary) VALUES (?,?,?)");
                            $is->bind_param("isi", $id, $filename, $isPrimary);
                            $is->execute();
                        }
                    }
                }
            }

            // Delete selected images
            if (!empty($_POST['delete_images'])) {
                foreach ($_POST['delete_images'] as $img_id) {
                    $img_id = intval($img_id);
                    $gi = $conn->prepare("SELECT image_path FROM ad_images WHERE id=? AND ad_id=?");
                    $gi->bind_param("ii", $img_id, $id);
                    $gi->execute();
                    $img_row = $gi->get_result()->fetch_assoc();
                    if ($img_row) {
                        @unlink(__DIR__ . '/../uploads/ads/' . $img_row['image_path']);
                        $conn->prepare("DELETE FROM ad_images WHERE id=?")->execute() || $conn->query("DELETE FROM ad_images WHERE id=$img_id");
                    }
                }
            }

            setFlash('success', 'Ad updated successfully!');
            redirect('ads/view.php?id=' . $id);
        }
    }
    // Merge POST with ad
    $ad = array_merge($ad, $_POST);
}
?>
<?php require_once '../includes/header.php'; ?>

<div class="container py-4">
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/profile/my-ads.php">My Ads</a></li>
      <li class="breadcrumb-item active">Edit Ad</li>
    </ol>
  </nav>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="post-ad-card">
        <span class="post-ad-title">✏️ Edit Your Ad</span>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mt-3">
          <?php foreach ($errors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="mt-4">
          <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Ad Title *</label>
              <input type="text" name="title" class="form-control" value="<?= sanitize($ad['title']) ?>" required maxlength="200">
            </div>

            <div class="col-md-6">
              <label class="form-label">Category *</label>
              <select name="category_id" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $ad['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Condition</label>
              <select name="condition_type" class="form-select">
                <option value="used" <?= $ad['condition_type'] === 'used' ? 'selected' : '' ?>>Used</option>
                <option value="new" <?= $ad['condition_type'] === 'new' ? 'selected' : '' ?>>New</option>
                <option value="refurbished" <?= $ad['condition_type'] === 'refurbished' ? 'selected' : '' ?>>Refurbished</option>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label">Price (PKR) *</label>
              <div class="input-group">
                <span class="input-group-text">Rs</span>
                <input type="number" name="price" class="form-control" value="<?= $ad['price'] ?>" required min="1">
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Description *</label>
              <textarea name="description" class="form-control" rows="6" required><?= sanitize($ad['description']) ?></textarea>
            </div>

            <div class="col-md-6">
              <label class="form-label">City</label>
              <select name="city" class="form-select">
                <option value="">Select City</option>
                <?php foreach ($cities as $c): ?>
                <option value="<?= $c ?>" <?= $ad['city'] === $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Area</label>
              <input type="text" name="location_detail" class="form-control" value="<?= sanitize($ad['location_detail'] ?? '') ?>">
            </div>
          </div>

          <!-- Existing Images -->
          <?php if (!empty($existing_images)): ?>
          <div class="mt-4">
            <label class="form-label fw-bold">Current Images <small class="text-muted">(check to delete)</small></label>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($existing_images as $img): ?>
              <div class="position-relative">
                <img src="<?= BASE_URL ?>/uploads/ads/<?= $img['image_path'] ?>" style="width:90px;height:80px;object-fit:cover;border-radius:8px;border:2px solid var(--border)">
                <label style="position:absolute;top:4px;right:4px;cursor:pointer">
                  <input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>" style="width:16px;height:16px;accent-color:#e53935">
                </label>
                <?php if ($img['is_primary']): ?>
                <span style="position:absolute;bottom:4px;left:4px;background:var(--yellow);color:var(--primary);font-size:9px;padding:1px 5px;border-radius:6px;font-weight:700">PRIMARY</span>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <!-- Add New Images -->
          <div class="mt-3">
            <label class="form-label fw-bold">Add New Images</label>
            <div class="image-upload-zone" onclick="document.getElementById('newImages').click()" style="padding:20px">
              <input type="file" name="images[]" id="newImages" accept="image/*" multiple style="display:none" onchange="previewImages(this)">
              <i class="fas fa-plus-circle fa-2x text-muted mb-2"></i>
              <p class="mb-0 text-muted" style="font-size:13px">Click to add more photos</p>
            </div>
            <div id="previewGrid" class="preview-grid mt-2"></div>
          </div>

          <div class="d-flex gap-3 mt-4">
            <button type="submit" class="btn-primary-custom px-4" style="border-radius:8px;padding:12px 28px">
              <i class="fas fa-save me-2"></i>Save Changes
            </button>
            <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $id ?>" class="btn btn-outline-secondary rounded-pill">Cancel</a>
          </div>
        </form>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-plain" style="background:#fff3cd">
        <h6 class="fw-bold" style="color:#856404"><i class="fas fa-info-circle me-2"></i>Edit Tips</h6>
        <ul style="font-size:13px;color:#664d03;line-height:2;padding-left:16px;margin:0">
          <li>Update price to attract buyers</li>
          <li>Add clearer photos</li>
          <li>Improve your description</li>
          <li>Keep location accurate</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
function previewImages(input) {
  const grid = document.getElementById('previewGrid');
  grid.innerHTML = '';
  Array.from(input.files).forEach((file, i) => {
    const reader = new FileReader();
    reader.onload = e => {
      const div = document.createElement('div');
      div.className = 'preview-item';
      div.innerHTML = `<img src="${e.target.result}" alt="preview">`;
      grid.appendChild(div);
    };
    reader.readAsDataURL(file);
  });
}
</script>

<?php require_once '../includes/footer.php'; ?>
