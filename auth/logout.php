<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
session_destroy();
header('Location: ' . BASE_URL . '/index.php');
exit();
