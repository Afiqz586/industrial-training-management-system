<?php
// CSV download. Add a new "type" below for each page that needs a button.
include("dbconn.php");
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require __DIR__ . '/includes/auth_check.php';
date_default_timezone_set('Asia/Kuala_Lumpur');

include 'language.php';
$L = $lang[$_SESSION['lang'] ?? 'en'] ?? $lang['en'];

$type  = $_GET['type'] ?? '';
$today = date('Y-m-d');

if ($type === 'attendance') {
    $header = [$L['student ID'], $L['name'], $L['department'], $L['attendance']];
    $stmt = mysqli_prepare($dbconn,
        "SELECT s.student_no, s.name, s.department, a.status
         FROM students s
         LEFT JOIN attendance a ON a.student_id = s.student_id AND a.date = ?
         WHERE s.status = 'Ongoing'
         ORDER BY s.student_no ASC");
    mysqli_stmt_bind_param($stmt, "s", $today);
} else {
    http_response_code(404);
    exit("Unknown export type.");
}

if($type === 'leave') {
    $header = [$L['student no'], $L['name'], $L['department'], $L['leave type'], $L['start date'], $L['end date'], $L['remarks'], $L['document'] ];
    $stmt = mysqli_prepare($dbconn,
        "SELECT s.student_no, s.name, s.department, l.type, l.start_date, l.end_date, l.remarks, l.document
        FROM leave_mc l
        INNER JOIN students s ON l.student_id = s.student_id  
        WHERE s.status = 'Ongoing'
        ORDER BY s.student_no ASC");
    mysqli_stmt_bind_param($stmt, "s", $today);
} else {
    http_response_code(404);
    exit("Unknown export type.");
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"{$type}_$today.csv\"");

// stop Excel from running a cell as a formula
function safeCell($value) {
    $value = (string) $value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8
fputcsv($out, $header);

while ($row = mysqli_fetch_assoc($result)) {
    $row['department'] = $L[$row['department']] ?? $row['department'];
    // no record for today shows as Absent, same as the page
    $row['status'] = $row['status'] === 'Present' ? $L['present'] : $L['absent'];
    fputcsv($out, array_map('safeCell', array_values($row)));
}
fclose($out);