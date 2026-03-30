<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'ahad_olx');
define('DB_PASS', 't7V#VlcalC!@q#ah');
define('DB_NAME', 'ahad_olx');
define('BASE_URL', 'http://ahad.chowkidar.net/olx');
define('SITE_NAME', 'OLX Pakistan');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

session_start();
