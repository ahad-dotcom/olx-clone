<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

$stmt = $conn->prepare("SELECT * FROM ads WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$ad = $stmt->get_result()->fetch_assoc();
if (!$ad) { setFlash('error','Ad not found.'); redirect('profile/my-ads.php'); }

// Delete images from disk
$images = getAdImages($conn, $id);
foreach ($images as $img) {
    @unlink(__DIR__ . '/../uploads/ads/' . $img['image_path']);
}

// Delete ad (cascade deletes images)
$conn->prepare("DELETE FROM ads WHERE id = ? AND user_id = ?")->execute() ||
$conn->query("DELETE FROM ads WHERE id=$id AND user_id={$_SESSION['user_id']}");
$stmt2 = $conn->prepare("DELETE FROM ads WHERE id = ? AND user_id = ?");
$stmt2->bind_param("ii", $id, $_SESSION['user_id']);
$stmt2->execute();

setFlash('success', 'Ad deleted successfully.');
redirect('profile/my-ads.php');
