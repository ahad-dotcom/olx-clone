<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
$pageTitle = 'Messages';
requireLogin();

$uid      = $_SESSION['user_id'];
$ad_id    = intval($_GET['ad_id'] ?? 0);
$other_id = intval($_GET['seller_id'] ?? $_GET['buyer_id'] ?? 0);

// Handle send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Invalid request.');
    } else {
        $msg     = trim($_POST['message'] ?? '');
        $to_id   = intval($_POST['receiver_id'] ?? 0);
        $msg_aid = intval($_POST['ad_id'] ?? 0);
        if ($msg && $to_id && $to_id !== $uid) {
            $stmt = $conn->prepare("INSERT INTO messages (sender_id,receiver_id,ad_id,message) VALUES (?,?,?,?)");
            $stmt->bind_param("iiis", $uid, $to_id, $msg_aid, $msg);
            $stmt->execute();
        }
    }
    header("Location: " . BASE_URL . "/chat/index.php?ad_id=$ad_id&seller_id=$other_id");
    exit();
}

// Mark messages as read
if ($ad_id && $other_id) {
    $conn->query("UPDATE messages SET is_read=1 WHERE receiver_id=$uid AND sender_id=$other_id AND ad_id=$ad_id");
}

// Get conversations (unique threads)
$conversations = $conn->query("
  SELECT
    CASE WHEN m.sender_id = $uid THEN m.receiver_id ELSE m.sender_id END as other_user_id,
    m.ad_id,
    a.title as ad_title,
    MAX(m.created_at) as last_time,
    (SELECT message FROM messages m2
      WHERE ((m2.sender_id=$uid AND m2.receiver_id=CASE WHEN m.sender_id=$uid THEN m.receiver_id ELSE m.sender_id END)
          OR (m2.receiver_id=$uid AND m2.sender_id=CASE WHEN m.sender_id=$uid THEN m.receiver_id ELSE m.sender_id END))
      AND m2.ad_id = m.ad_id
      ORDER BY m2.created_at DESC LIMIT 1) as last_message,
    SUM(CASE WHEN m.receiver_id=$uid AND m.is_read=0 THEN 1 ELSE 0 END) as unread_count
  FROM messages m
  LEFT JOIN ads a ON m.ad_id = a.id
  WHERE m.sender_id=$uid OR m.receiver_id=$uid
  GROUP BY other_user_id, m.ad_id
  ORDER BY last_time DESC
")->fetch_all(MYSQLI_ASSOC);

// Fetch other user details and ad image for each conversation
$conv_data = [];
foreach ($conversations as $cv) {
    $ou = $cv['other_user_id'];
    $user_info = $conn->query("SELECT id, name, profile_image, city FROM users WHERE id=$ou")->fetch_assoc();
    $ad_img = $cv['ad_id'] ? getPrimaryImage($conn, $cv['ad_id']) : '';
    $conv_data[] = array_merge($cv, ['other_user' => $user_info, 'ad_img' => $ad_img]);
}

// Get messages for active conversation
$messages = [];
$active_ad = null;
$active_other = null;
if ($ad_id && $other_id) {
    $stmt = $conn->prepare("
      SELECT m.*, u.name as sender_name, u.profile_image as sender_avatar
      FROM messages m JOIN users u ON m.sender_id=u.id
      WHERE ((m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?))
      AND m.ad_id=?
      ORDER BY m.created_at ASC
    ");
    $stmt->bind_param("iiiii", $uid, $other_id, $other_id, $uid, $ad_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmtAd = $conn->prepare("SELECT * FROM ads WHERE id=?");
    $stmtAd->bind_param("i", $ad_id);
    $stmtAd->execute();
    $active_ad = $stmtAd->get_result()->fetch_assoc();

    $stmtUser = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmtUser->bind_param("i", $other_id);
    $stmtUser->execute();
    $active_other = $stmtUser->get_result()->fetch_assoc();
}
?>
<?php require_once '../includes/header.php'; ?>

<div class="container-fluid px-0">
  <div class="chat-wrapper" style="height:calc(100vh - 130px)">

    <!-- Sidebar: Conversations -->
    <div class="chat-sidebar">
      <div class="chat-sidebar-header">
        <h5 class="mb-0 fw-700"><i class="fas fa-comments me-2"></i>Messages</h5>
        <small class="opacity-75"><?= count($conv_data) ?> conversations</small>
      </div>

      <div class="chat-contact-list">
        <?php if (empty($conv_data)): ?>
        <div class="text-center py-4 px-3">
          <i class="fas fa-comment-slash fa-2x mb-2" style="color:var(--border)"></i>
          <p class="text-muted" style="font-size:13px">No conversations yet. Find an item and chat with the seller!</p>
          <a href="<?= BASE_URL ?>/search.php" class="btn btn-sm btn-primary-custom">Browse Ads</a>
        </div>
        <?php endif; ?>

        <?php foreach ($conv_data as $cv): ?>
        <?php
        $isActive = ($cv['ad_id'] == $ad_id && $cv['other_user_id'] == $other_id);
        $chatUrl  = BASE_URL . '/chat/index.php?ad_id=' . $cv['ad_id'] . '&seller_id=' . $cv['other_user_id'];
        ?>
        <a href="<?= $chatUrl ?>" class="text-decoration-none">
          <div class="chat-contact-item <?= $isActive ? 'active' : '' ?>">
            <?php $ou = $cv['other_user']; ?>
            <?php if (!empty($ou['profile_image'])): ?>
            <img src="<?= BASE_URL ?>/uploads/avatars/<?= $ou['profile_image'] ?>" class="chat-contact-avatar" style="width:48px;height:48px;object-fit:cover;border-radius:50%" alt="">
            <?php else: ?>
            <div class="chat-contact-avatar"><?= strtoupper(substr($ou['name'],0,1)) ?></div>
            <?php endif; ?>
            <div class="chat-contact-info">
              <div class="d-flex justify-content-between">
                <span class="chat-contact-name"><?= sanitize($ou['name']) ?></span>
                <span class="chat-contact-time"><?= timeAgo($cv['last_time']) ?></span>
              </div>
              <?php if (!empty($cv['ad_title'])): ?>
              <div style="font-size:11px;color:var(--primary);font-weight:600;margin-bottom:2px"><i class="fas fa-tag me-1"></i><?= sanitize(substr($cv['ad_title'],0,30)) ?>...</div>
              <?php endif; ?>
              <div class="d-flex justify-content-between align-items-center">
                <span class="chat-contact-preview"><?= sanitize(substr($cv['last_message'],0,35)) ?>...</span>
                <?php if ($cv['unread_count'] > 0): ?>
                <span class="unread-badge"><?= $cv['unread_count'] ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Main Chat Area -->
    <div class="chat-main">
      <?php if ($ad_id && $other_id && $active_other): ?>

      <!-- Chat Header -->
      <div class="chat-main-header">
        <?php if (!empty($active_other['profile_image'])): ?>
        <img src="<?= BASE_URL ?>/uploads/avatars/<?= $active_other['profile_image'] ?>" style="width:44px;height:44px;border-radius:50%;object-fit:cover" alt="">
        <?php else: ?>
        <div style="width:44px;height:44px;border-radius:50%;background:var(--primary);color:var(--yellow);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:18px;flex-shrink:0">
          <?= strtoupper(substr($active_other['name'],0,1)) ?>
        </div>
        <?php endif; ?>
        <div style="flex:1">
          <div style="font-weight:700;font-size:15px"><?= sanitize($active_other['name']) ?></div>
          <?php if ($active_ad): ?>
          <div style="font-size:12px;color:var(--text-muted)">
            <i class="fas fa-tag me-1"></i>
            <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $active_ad['id'] ?>" style="color:var(--primary);font-weight:600">
              <?= sanitize(substr($active_ad['title'],0,40)) ?>...
            </a>
            — <strong style="color:var(--primary)"><?= formatPrice($active_ad['price']) ?></strong>
          </div>
          <?php endif; ?>
        </div>
        <?php if ($active_ad): ?>
        <a href="<?= BASE_URL ?>/ads/view.php?id=<?= $active_ad['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill d-none d-md-inline-flex" style="font-size:12px">
          <i class="fas fa-external-link-alt me-1"></i>View Ad
        </a>
        <?php endif; ?>
      </div>

      <!-- Ad Preview Bar -->
      <?php if ($active_ad): ?>
      <div style="background:#f8f9ff;border-bottom:1px solid var(--border);padding:10px 20px;display:flex;align-items:center;gap:12px">
        <?php $adImg = getPrimaryImage($conn, $active_ad['id']); ?>
        <?php if (strpos($adImg,'no-image') === false): ?>
        <img src="<?= $adImg ?>" style="width:50px;height:45px;object-fit:cover;border-radius:6px" alt="">
        <?php endif; ?>
        <div>
          <div style="font-size:12px;font-weight:700;color:var(--primary)"><?= formatPrice($active_ad['price']) ?></div>
          <div style="font-size:12px;color:var(--text)"><?= sanitize(substr($active_ad['title'],0,50)) ?></div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Messages -->
      <div class="chat-messages">
        <?php if (empty($messages)): ?>
        <div class="chat-empty">
          <i class="fas fa-comment-dots fa-3x mb-3" style="color:var(--border)"></i>
          <p>Start the conversation! Ask about the item or make an offer.</p>
        </div>
        <?php endif; ?>

        <?php foreach ($messages as $msg): ?>
        <?php $isSent = ($msg['sender_id'] == $uid); ?>
        <div class="chat-msg <?= $isSent ? 'sent' : 'received' ?>">
          <?php if (!$isSent): ?>
          <?php if (!empty($msg['sender_avatar'])): ?>
          <img src="<?= BASE_URL ?>/uploads/avatars/<?= $msg['sender_avatar'] ?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover" alt="">
          <?php else: ?>
          <div style="width:32px;height:32px;border-radius:50%;background:var(--primary);color:var(--yellow);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0">
            <?= strtoupper(substr($active_other['name'],0,1)) ?>
          </div>
          <?php endif; ?>
          <?php endif; ?>
          <div>
            <div class="chat-bubble"><?= nl2br(sanitize($msg['message'])) ?></div>
            <div class="chat-msg-time"><?= date('h:i A', strtotime($msg['created_at'])) ?> · <?= timeAgo($msg['created_at']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Input -->
      <form method="POST" class="chat-input-bar" id="chatForm">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
        <input type="hidden" name="receiver_id" value="<?= $other_id ?>">
        <input type="hidden" name="ad_id" value="<?= $ad_id ?>">
        <input type="hidden" name="send_message" value="1">
        <textarea name="message" placeholder="Type a message... (Enter to send)" rows="1" required></textarea>
        <button type="submit" class="chat-send-btn" id="chatSendBtn">
          <i class="fas fa-paper-plane"></i>
        </button>
      </form>

      <?php else: ?>
      <!-- No conversation selected -->
      <div class="chat-empty">
        <i class="fas fa-comments fa-4x mb-3" style="color:var(--border)"></i>
        <h5 style="font-weight:700;color:var(--text-muted)">Select a conversation</h5>
        <p style="font-size:13px">Choose from your messages on the left,<br>or browse ads to start chatting!</p>
        <a href="<?= BASE_URL ?>/search.php" class="btn btn-primary-custom mt-2">Browse Ads</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
