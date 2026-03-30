<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
requireLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('index.php');

$stmt = $conn->prepare("UPDATE ads SET status='sold' WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();

setFlash('success', 'Ad marked as sold!');
redirect('ads/view.php?id=' . $id);
