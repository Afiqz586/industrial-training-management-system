<?php
// Log out users who were deleted or deactivated
$check = mysqli_prepare($dbconn, "SELECT role, status FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($check, "i", $_SESSION['user_id']);
mysqli_stmt_execute($check);
$me = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

if (!$me || $me['status'] !== 'Active') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$_SESSION['role'] = $me['role'];

// CSRF protection: every POST must carry the token from this session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        exit("Your form has expired. Go back, refresh the page and try again.");
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
    }
}