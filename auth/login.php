<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'Login';

if (isLoggedIn()) redirect('index.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $errors[] = 'All fields are required.';
        } else {
            $stmt = $conn->prepare("SELECT id, name, email, password, profile_image FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_avatar'] = $user['profile_image'];
                setFlash('success', 'Welcome back, ' . $user['name'] . '!');
                $redirect = $_GET['redirect'] ?? BASE_URL . '/index.php';
                header("Location: " . $redirect);
                exit();
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}
?>
<?php require_once '../includes/header.php'; ?>

<div class="auth-wrapper">
  <div class="auth-card">
    <div class="auth-logo">
      <span class="brand-logo" style="color:var(--primary);font-size:36px">OLX</span>
      <span class="brand-pk" style="color:var(--text-muted)">Pakistan</span>
    </div>
    <h2 class="auth-title">Welcome Back!</h2>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fas fa-envelope"></i></span>
          <input type="email" name="email" class="form-control" placeholder="you@example.com"
                 value="<?= sanitize($_POST['email'] ?? '') ?>" required>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fas fa-lock"></i></span>
          <input type="password" name="password" id="passInput" class="form-control" placeholder="Your password" required>
          <button type="button" class="btn btn-outline-secondary" onclick="togglePass()">
            <i class="fas fa-eye" id="passIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-primary-full">
        <i class="fas fa-sign-in-alt me-2"></i>Login
      </button>
    </form>

    <div class="auth-divider">or</div>

    <div class="text-center">
      <p class="mb-0" style="font-size:14px;color:var(--text-muted)">
        Don't have an account?
        <a href="<?= BASE_URL ?>/auth/register.php" style="color:var(--primary);font-weight:600">Sign up for free</a>
      </p>
    </div>
  </div>
</div>

<script>
function togglePass() {
  const inp = document.getElementById('passInput');
  const icon = document.getElementById('passIcon');
  inp.type = inp.type === 'password' ? 'text' : 'password';
  icon.className = inp.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>

<?php require_once '../includes/footer.php'; ?>
