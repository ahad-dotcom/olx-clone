<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'Create Account';

if (isLoggedIn()) redirect('index.php');

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $name  = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $city  = trim($_POST['city'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $pass2 = $_POST['confirm_password'] ?? '';

        if (empty($name) || empty($email) || empty($pass)) $errors[] = 'Name, email and password are required.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        elseif (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
        elseif ($pass !== $pass2) $errors[] = 'Passwords do not match.';
        else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Email already registered. Please login.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt2 = $conn->prepare("INSERT INTO users (name, email, password, phone, city) VALUES (?,?,?,?,?)");
                $stmt2->bind_param("sssss", $name, $email, $hash, $phone, $city);
                if ($stmt2->execute()) {
                    $uid = $conn->insert_id;
                    $_SESSION['user_id'] = $uid;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_avatar'] = null;
                    setFlash('success', 'Account created! Welcome to OLX Pakistan, ' . $name . '!');
                    redirect('index.php');
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>
<?php require_once '../includes/header.php'; ?>

<div class="auth-wrapper" style="padding: 40px 16px">
  <div class="auth-card" style="max-width:500px">
    <div class="auth-logo">
      <span class="brand-logo" style="color:var(--primary);font-size:36px">OLX</span>
      <span class="brand-pk" style="color:var(--text-muted)">Pakistan</span>
    </div>
    <h2 class="auth-title">Create Free Account</h2>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Full Name *</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-user"></i></span>
            <input type="text" name="name" class="form-control" placeholder="Your full name"
                   value="<?= sanitize($_POST['name'] ?? '') ?>" required>
          </div>
        </div>

        <div class="col-12">
          <label class="form-label">Email Address *</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
            <input type="email" name="email" class="form-control" placeholder="you@example.com"
                   value="<?= sanitize($_POST['email'] ?? '') ?>" required>
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Phone Number</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-phone"></i></span>
            <input type="tel" name="phone" class="form-control" placeholder="+92 300 0000000"
                   value="<?= sanitize($_POST['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label">City</label>
          <select name="city" class="form-select">
            <option value="">Select City</option>
            <?php $cities = ['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Bahawalpur','Sargodha','Sukkur'];
            foreach ($cities as $c): ?>
            <option value="<?= $c ?>" <?= (($_POST['city'] ?? '') === $c) ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Password *</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-lock"></i></span>
            <input type="password" name="password" id="passInput" class="form-control" placeholder="Min 6 characters" required>
            <button type="button" class="btn btn-outline-secondary" onclick="togglePass('passInput','passIcon')">
              <i class="fas fa-eye" id="passIcon"></i>
            </button>
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Confirm Password *</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-lock"></i></span>
            <input type="password" name="confirm_password" id="passInput2" class="form-control" placeholder="Repeat password" required>
            <button type="button" class="btn btn-outline-secondary" onclick="togglePass('passInput2','passIcon2')">
              <i class="fas fa-eye" id="passIcon2"></i>
            </button>
          </div>
        </div>

        <div class="col-12">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="termsCheck" required>
            <label class="form-check-label" for="termsCheck" style="font-size:13px">
              I agree to the <a href="#" style="color:var(--primary)">Terms of Use</a> and <a href="#" style="color:var(--primary)">Privacy Policy</a>
            </label>
          </div>
        </div>

        <div class="col-12">
          <button type="submit" class="btn-primary-full">
            <i class="fas fa-user-plus me-2"></i>Create Account — It's Free!
          </button>
        </div>
      </div>
    </form>

    <div class="auth-divider">already have an account?</div>
    <div class="text-center">
      <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-secondary w-100 rounded-pill">
        <i class="fas fa-sign-in-alt me-2"></i>Login
      </a>
    </div>
  </div>
</div>

<script>
function togglePass(id, iconId) {
  const inp = document.getElementById(id);
  const icon = document.getElementById(iconId);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  icon.className = inp.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>

<?php require_once '../includes/footer.php'; ?>
