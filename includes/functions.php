<?php
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: " . BASE_URL . "/" . $url);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function formatPrice($price) {
    return 'Rs ' . number_format($price, 0, '.', ',');
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' min ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 604800) return floor($time/86400) . ' days ago';
    if ($time < 2592000) return floor($time/604800) . ' weeks ago';
    return date('d M Y', strtotime($datetime));
}

function getCategories($conn) {
    $result = $conn->query("SELECT * FROM categories ORDER BY sort_order ASC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getAdImages($conn, $ad_id) {
    $stmt = $conn->prepare("SELECT * FROM ad_images WHERE ad_id = ? ORDER BY is_primary DESC");
    $stmt->bind_param("i", $ad_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getPrimaryImage($conn, $ad_id) {
    $stmt = $conn->prepare("SELECT image_path FROM ad_images WHERE ad_id = ? ORDER BY is_primary DESC LIMIT 1");
    $stmt->bind_param("i", $ad_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? BASE_URL . '/uploads/ads/' . $row['image_path'] : BASE_URL . '/assets/images/no-image.png';
}

function getUnreadCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['cnt'];
}

function uploadImage($file, $folder = 'ads') {
    $allowed = ['jpg','jpeg','png','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false;
    $filename = uniqid('img_', true) . '.' . $ext;
    $dest = __DIR__ . '/../uploads/' . $folder . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) return $filename;
    return false;
}

function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
