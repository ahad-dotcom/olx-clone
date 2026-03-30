<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
requireLogin();
header('Content-Type: application/json');

$action   = $_GET['action'] ?? '';
$uid      = $_SESSION['user_id'];
$ad_id    = intval($_GET['ad_id'] ?? 0);
$other_id = intval($_GET['other_id'] ?? 0);

if ($action === 'fetch' && $ad_id && $other_id) {
    // Mark as read
    $conn->query("UPDATE messages SET is_read=1 WHERE receiver_id=$uid AND sender_id=$other_id AND ad_id=$ad_id");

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

    $html = '';
    foreach ($messages as $msg) {
        $isSent = ($msg['sender_id'] == $uid);
        $bubble = $isSent ? 'sent' : 'received';
        $text   = nl2br(htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8'));
        $time   = date('h:i A', strtotime($msg['created_at']));

        $avatar = '';
        if (!$isSent) {
            if (!empty($msg['sender_avatar'])) {
                $avatar = '<img src="' . BASE_URL . '/uploads/avatars/' . htmlspecialchars($msg['sender_avatar']) . '" style="width:32px;height:32px;border-radius:50%;object-fit:cover">';
            } else {
                $initial = strtoupper(substr($msg['sender_name'], 0, 1));
                $avatar  = "<div style='width:32px;height:32px;border-radius:50%;background:var(--primary);color:var(--yellow);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0'>$initial</div>";
            }
        }

        $html .= "<div class='chat-msg $bubble'>";
        if (!$isSent) $html .= $avatar;
        $html .= "<div><div class='chat-bubble'>$text</div><div class='chat-msg-time'>$time</div></div>";
        $html .= "</div>";
    }

    echo json_encode(['html' => $html]);
    exit();
}

if ($action === 'unread_count') {
    $count = getUnreadCount($conn, $uid);
    echo json_encode(['count' => $count]);
    exit();
}

echo json_encode(['error' => 'Invalid action']);
