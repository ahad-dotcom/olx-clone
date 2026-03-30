<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'Post Your Ad';
requireLogin();

$categories = getCategories($conn);
$errors = [];
$cities = ['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Bahawalpur','Sargodha','Sukkur'];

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
        if (!in_array($cond, ['new','used','refurbished'])) $cond = 'used';

        if (empty($errors)) {
            $user_id = $_SESSION['user_id'];
            $stmt = $conn->prepare("INSERT INTO ads (user_id, category_id, title, description, price, condition_type, city, location_detail) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param("iissdsss", $user_id, $cat_id, $title, $desc, $price, $cond, $city, $location);

            if ($stmt->execute()) {
                $ad_id = $conn->insert_id;
                $isPrimary = 1;

                if (!empty($_FILES['images']['name'][0])) {
                    foreach ($_FILES['images']['tmp_name'] as $k => $tmp) {
                        if ($_FILES['images']['error'][$k] === UPLOAD_ERR_OK) {
                            $file = [
                                'name' => $_FILES['images']['name'][$k],
                                'tmp_name' => $tmp,
                                'size' => $_FILES['images']['size'][$k],
                            ];
                            $filename = uploadImage($file);
                            if ($filename) {
                                $istmt = $conn->prepare("INSERT INTO ad_images (ad_id, image_path, is_primary) VALUES (?,?,?)");
                                $istmt->bind_param("isi", $ad_id, $filename, $isPrimary);
                                $istmt->execute();
                                $isPrimary = 0;
                            }
                        }
                    }
                }
                setFlash('success', 'Your ad has been posted successfully!');
                redirect('ads/view.php?id=' . $ad_id);
            } else {
                $errors[] = 'Failed to post ad. Please try again.';
            }
        }
    }
}
?>
<?php require_once '../includes/header.php'; ?>

<div class="container py-4">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Home</a></li>
      <li class="breadcrumb-item active">Post Ad</li>
    </ol>
  </nav>

  <!-- Steps -->
  <div class="step-indicator mb-4">
    <div class="step active">
      <div class="step-num">1</div>
      <div class="step-label">Category</div>
    </div>
    <div class="step-line"></div>
    <div class="step active">
      <div class="step-num">2</div>
      <div class="step-label">Details</div>
    </div>
    <div class="step-line"></div>
    <div class="step active">
      <div class="step-num">3</div>
      <div class="step-label">Photos</div>
    </div>
    <div class="step-line"></div>
    <div class="step">
      <div class="step-num">4</div>
      <div class="step-label">Confirm</div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="post-ad-card">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-4">
          <?php foreach ($errors as $e): ?><div><i class="fas fa-exclamation-circle me-2"></i><?= sanitize($e) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

          <!-- Section: Basic Info -->
          <div class="mb-4">
            <span class="post-ad-title">📋 Ad Details</span>
          </div>

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Ad Title *</label>
              <input type="text" name="title" class="form-control form-control-lg"
                     placeholder="e.g. iPhone 15 Pro Max 256GB - Excellent Condition"
                     value="<?= sanitize($_POST['title'] ?? '') ?>" maxlength="200" required>
              <div class="form-text">Write a clear, descriptive title (min 10 characters)</div>
            </div>

            <div class="col-md-6">
              <label class="form-label">Category *</label>
              <select name="category_id" class="form-select" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                  <?= sanitize($cat['name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Condition *</label>
              <select name="condition_type" class="form-select">
                <option value="used" <?= (($_POST['condition_type'] ?? 'used') === 'used') ? 'selected' : '' ?>>Used</option>
                <option value="new" <?= (($_POST['condition_type'] ?? '') === 'new') ? 'selected' : '' ?>>New</option>
                <option value="refurbished" <?= (($_POST['condition_type'] ?? '') === 'refurbished') ? 'selected' : '' ?>>Refurbished</option>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label">Price (PKR) *</label>
              <div class="input-group">
                <span class="input-group-text fw-700" style="font-weight:600">Rs</span>
                <input type="number" name="price" class="form-control form-control-lg"
                       placeholder="0" min="1" step="1"
                       value="<?= sanitize($_POST['price'] ?? '') ?>" required>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Description *</label>
              <textarea name="description" class="form-control" rows="6"
                        placeholder="Describe your item in detail — features, reason for selling, any defects, etc."
                        required><?= sanitize($_POST['description'] ?? '') ?></textarea>
              <div class="form-text">Minimum 20 characters. More detail = faster sale!</div>
            </div>
          </div>

          <!-- Section: Location -->
          <div class="mt-4 mb-3">
            <span class="post-ad-title">📍 Location</span>
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">City</label>
              <select name="city" class="form-select">
                <option value="">Select City</option>
                <?php foreach ($cities as $c): ?>
                <option value="<?= $c ?>" <?= (($_POST['city'] ?? '') === $c) ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Area/Neighbourhood</label>
              <input type="text" name="location_detail" class="form-control"
                     placeholder="e.g. DHA Phase 5, Gulshan-e-Iqbal"
                     value="<?= sanitize($_POST['location_detail'] ?? '') ?>">
            </div>
          </div>

          <!-- Section: Images -->
          <div class="mt-4 mb-3">
            <span class="post-ad-title">📸 Photos</span>
          </div>

          <div class="image-upload-zone" onclick="document.getElementById('adImages').click()">
            <input type="file" name="images[]" id="adImages" accept="image/*" multiple style="display:none" onchange="previewImages(this)">
            <div class="image-upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
            <h5 style="font-weight:700;color:var(--primary)">Upload Photos</h5>
            <p style="color:var(--text-muted);font-size:13px">Click or drag & drop images here<br>Max 5 images, 5MB each • JPG, PNG, WEBP</p>
          </div>

          <div id="previewGrid" class="preview-grid mt-3"></div>

          <div class="d-grid gap-2 mt-4">
            <button type="submit" class="btn-primary-full" style="font-size:16px;padding:14px">
              <i class="fas fa-paper-plane me-2"></i>Post Ad — It's Free!
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Sidebar Tips -->
    <div class="col-lg-4">
      <div class="card-plain mb-4" style="background:linear-gradient(135deg,#fff8e1,#fffbec)">
        <h6 style="font-weight:700;color:var(--primary);margin-bottom:16px"><i class="fas fa-lightbulb me-2 text-warning"></i>Tips for a Fast Sale</h6>
        <ul style="font-size:13px;color:var(--text);line-height:2;padding-left:16px;margin:0">
          <li>Use a clear, descriptive title</li>
          <li>Upload high-quality photos</li>
          <li>Set a fair, competitive price</li>
          <li>Add your location for local buyers</li>
          <li>Respond to messages quickly</li>
          <li>Be honest about condition</li>
        </ul>
      </div>

      <div class="card-plain" style="background:linear-gradient(135deg,#e8f5e9,#f1f8e9)">
        <h6 style="font-weight:700;color:#2e7d32;margin-bottom:16px"><i class="fas fa-shield-alt me-2"></i>Safety Tips</h6>
        <ul style="font-size:13px;color:var(--text);line-height:2;padding-left:16px;margin:0">
          <li>Meet buyers in public places</li>
          <li>Don't share personal details</li>
          <li>Accept payment in person</li>
          <li>Verify items before exchange</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
function previewImages(input) {
  const grid = document.getElementById('previewGrid');
  grid.innerHTML = '';
  const files = Array.from(input.files).slice(0, 5);
  files.forEach((file, i) => {
    const reader = new FileReader();
    reader.onload = e => {
      const div = document.createElement('div');
      div.className = 'preview-item';
      div.innerHTML = `
        <img src="${e.target.result}" alt="preview">
        ${i === 0 ? '<span style="position:absolute;bottom:4px;left:4px;background:var(--yellow);color:var(--primary);font-size:9px;padding:2px 6px;border-radius:8px;font-weight:700">PRIMARY</span>' : ''}`;
      grid.appendChild(div);
    };
    reader.readAsDataURL(file);
  });
}
</script>

<?php require_once '../includes/footer.php'; ?>
