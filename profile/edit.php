<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'Edit Profile';
requireLogin();

$uid = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$errors = [];
$cities = ['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Bahawalpur','Sargodha','Sukkur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $city  = trim($_POST['city'] ?? '');
        $cur_pass   = $_POST['current_password'] ?? '';
        $new_pass   = $_POST['new_password'] ?? '';
        $new_pass2  = $_POST['confirm_password'] ?? '';

        if (empty($name)) $errors[] = 'Name is required.';

        // Handle avatar
        $avatar = $user['profile_image'];
        if (!empty($_FILES['avatar']['name'])) {
            $file = $_FILES['avatar'];
            $new_avatar = uploadImage($file, 'avatars');
            if ($new_avatar) {
                if ($avatar) @unlink(__DIR__ . '/../uploads/avatars/' . $avatar);
                $avatar = $new_avatar;
            } else {
                $errors[] = 'Invalid image. Use JPG/PNG, max 5MB.';
            }
        }

        // Password change
        if (!empty($new_pass)) {
            if (empty($cur_pass)) $errors[] = 'Enter your current password to change it.';
            elseif (!password_verify($cur_pass, $user['password'])) $errors[] = 'Current password is incorrect.';
            elseif (strlen($new_pass) < 6) $errors[] = 'New password must be at least 6 characters.';
            elseif ($new_pass !== $new_pass2) $errors[] = 'New passwords do not match.';
        }

        if (empty($errors)) {
            if (!empty($new_pass)) {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt2 = $conn->prepare("UPDATE users SET name=?,phone=?,city=?,profile_image=?,password=? WHERE id=?");
                $stmt2->bind_param("sssssi", $name, $phone, $city, $avatar, $hash, $uid);
            } else {
                $stmt2 = $conn->prepare("UPDATE users SET name=?,phone=?,city=?,profile_image=? WHERE id=?");
                $stmt2->bind_param("ssssi", $name, $phone, $city, $avatar, $uid);
            }
            $stmt2->execute();
            $_SESSION['user_name'] = $name;
            $_SESSION['user_avatar'] = $avatar;
            setFlash('success', 'Profile updated successfully!');
            redirect('profile/index.php');
        }
    }
    $user = array_merge($user, ['name'=>$_POST['name']??$user['name'], 'phone'=>$_POST['phone']??$user['phone'], 'city'=>$_POST['city']??$user['city']]);
}
?>
<?php require_once '../includes/header.php'; ?>

<div class="container py-4" style="max-width:720px">
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/profile/index.php">My Profile</a></li>
      <li class="breadcrumb-item active">Edit Profile</li>
    </ol>
  </nav>

  <div class="post-ad-card">
    <span class="post-ad-title">👤 Edit Profile</span>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger mt-3">
      <?php foreach ($errors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="mt-4">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

      <!-- Avatar -->
      <div class="text-center mb-4">
        <div class="position-relative d-inline-block">
          <?php if (!empty($user['profile_image'])): ?>
          <img src="<?= BASE_URL ?>/uploads/avatars/<?= $user['profile_image'] ?>" id="avatarPreview"
               style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:4px solid var(--yellow)">
          <?php else: ?>
          <div id="avatarPlaceholder" style="width:100px;height:100px;border-radius:50%;background:var(--primary);color:var(--yellow);display:flex;align-items:center;justify-content:center;font-size:40px;font-weight:700;border:4px solid var(--yellow)">
            <?= strtoupper(substr($user['name'],0,1)) ?>
          </div>
          <img id="avatarPreview" src="" style="display:none;width:100px;height:100px;border-radius:50%;object-fit:cover;border:4px solid var(--yellow)">
          <?php endif; ?>
          <label style="position:absolute;bottom:4px;right:4px;width:30px;height:30px;background:var(--primary);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:12px" data-bs-toggle="tooltip" title="Change Photo">
            <i class="fas fa-camera"></i>
            <input type="file" name="avatar" accept="image/*" style="display:none" onchange="previewAvatar(this)">
          </label>
        </div>
        <div style="font-size:12px;color:var(--text-muted);margin-top:8px">Click camera icon to change photo</div>
      </div>

      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">Phone Number</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-phone"></i></span>
            <input type="tel" name="phone" class="form-control" placeholder="+92 300 0000000" value="<?= sanitize($user['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label">City</label>
          <select name="city" class="form-select">
            <option value="">Select City</option>
            <?php foreach ($cities as $c): ?>
            <option value="<?= $c ?>" <?= $user['city'] === $c ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Change Password -->
      <div class="mt-4 mb-3">
        <span class="post-ad-title" style="font-size:1rem">🔒 Change Password</span>
        <small class="text-muted d-block mt-1">Leave blank to keep your current password</small>
      </div>

      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Current Password</label>
          <input type="password" name="current_password" class="form-control" placeholder="Enter current password">
        </div>
        <div class="col-md-6">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters">
        </div>
        <div class="col-md-6">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
        </div>
      </div>

      <div class="d-flex gap-3 mt-4">
        <button type="submit" class="btn-primary-full" style="max-width:200px">
          <i class="fas fa-save me-2"></i>Save Changes
        </button>
        <a href="<?= BASE_URL ?>/profile/index.php" class="btn btn-outline-secondary rounded-pill">Cancel</a>
      </div>
    </form>
  </div>
</div>

<script>
function previewAvatar(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      const preview = document.getElementById('avatarPreview');
      const placeholder = document.getElementById('avatarPlaceholder');
      preview.src = e.target.result;
      preview.style.display = 'block';
      if (placeholder) placeholder.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
  }
}
</script>

<?php require_once '../includes/footer.php'; ?>
