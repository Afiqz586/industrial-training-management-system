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