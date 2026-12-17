<?php
include("dbconn.php");
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require __DIR__ . '/includes/auth_check.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = mysqli_prepare($dbconn, "SELECT document FROM leave_mc WHERE leave_mc_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$path = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['document'] ?? '';

// only serve files that sit directly inside uploads/leave/
$types = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
    'pdf'  => 'application/pdf',
];
$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$file = __DIR__ . '/uploads/leave/' . basename($path);

if ($path === '' || !isset($types[$ext]) || !is_file($file)) {
    http_response_code(404);
    exit("Document not found.");
}

header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="document.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($file);