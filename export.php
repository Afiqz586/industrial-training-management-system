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
$range = ($_GET['range'] ?? '') === 'month' ? 'month' : 'today';

// first and last day to export
$from = $range === 'month' ? date('Y-m-01') : date('Y-m-d');
$to   = $range === 'month' ? date('Y-m-t')  : date('Y-m-d');

if ($type === 'attendance' && $range === 'today') {
    $header = [$L['student ID'], $L['name'], $L['department'], $L['attendance']];
    $stmt = mysqli_prepare($dbconn,
        "SELECT s.student_no, s.name, s.department, a.status,
        (SELECT LOWER(l.type) FROM leave_mc l
         WHERE l.student_id = s.student_id AND ? BETWEEN l.start_date AND l.end_date LIMIT 1) AS leave_type
         FROM students s
         LEFT JOIN attendance a ON a.student_id = s.student_id AND a.date = ?
         WHERE s.status = 'Ongoing'
         ORDER BY s.student_no ASC");
        mysqli_stmt_bind_param($stmt, "ss", $from, $from);
} elseif ($type === 'attendance') {
    $header = [$L['student ID'], $L['name'], $L['department'], $L['present'], $L['absent'], $L['percentage']];
    $stmt = mysqli_prepare($dbconn,
        "SELECT s.student_no, s.name, s.department,
                SUM(a.status = 'Present') AS present,
                SUM(a.status = 'Absent' AND NOT EXISTS (SELECT 1 FROM leave_mc l
                WHERE l.student_id = s.student_id AND l.type = 'MC' AND a.date BETWEEN l.start_date AND l.end_date)) AS absent
         FROM students s
         INNER JOIN attendance a ON a.student_id = s.student_id
         WHERE a.date BETWEEN ? AND ?
         GROUP BY s.student_id, s.student_no, s.name, s.department
         ORDER BY s.student_no ASC");
    mysqli_stmt_bind_param($stmt, "ss", $from, $to);
} elseif ($type === 'leave') {
    $header = [$L['student no'], $L['name'], $L['department'], $L['leave type'], $L['start date'], $L['end date'], $L['remarks']];
    // every leave/MC that falls on any day in the range
    $stmt = mysqli_prepare($dbconn,
        "SELECT s.student_no, s.name, s.department, l.type, l.start_date, l.end_date, l.remarks
         FROM leave_mc l
         INNER JOIN students s ON l.student_id = s.student_id
         WHERE l.start_date <= ? AND l.end_date >= ?
         ORDER BY l.start_date ASC, s.student_no ASC");
    mysqli_stmt_bind_param($stmt, "ss", $to, $from);
} elseif ($type === 'student') {
    $status = $_GET['status'] ?? '';
    if (!in_array($status, ['Ongoing', 'Completed'], true)) {
        $status = '';
    }
    $header = [$L['student no'], $L['name'], $L['institution'], $L['department'], $L['start date'], $L['end date'], $L['status']];
    $stmt = mysqli_prepare($dbconn,
        "SELECT student_no, name, institution, department, start_date, end_date, status
         FROM students
         WHERE (? = '' OR status = ?)
         ORDER BY student_no ASC");
    mysqli_stmt_bind_param($stmt, "ss", $status, $status);
} elseif ($type === 'user') {
    if ($_SESSION['role'] !== 'Super Admin') {
    http_response_code(403);
    exit("Not allowed.");
    }
    $status = $_GET['status'] ?? '';
    if (!in_array($status, ['Active', 'Inactive'], true)) {
        $status = '';
    }
    $header = [$L['worker ID'], $L['name'], $L['role'], $L['department'], $L['status']];
    $stmt = mysqli_prepare($dbconn,
        "SELECT worker_id, username, role, department, status
        FROM users
        WHERE (? = '' OR status =?)
        ORDER BY worker_id ASC");
    mysqli_stmt_bind_param($stmt, "ss", $status, $status);
} elseif ($type === 'activity') {
    if ($_SESSION['role'] !== 'Super Admin') {
        http_response_code(403);
        exit("Not Allowed.");
    }
    $all = ($_GET['range'] ?? '') === 'all' ? 1 : 0;
    $header = [$L['activity ID'], $L['worker ID'], $L['username'], $L['role'], $L['activity'], $L['description'], $L['date']];
    $stmt = mysqli_prepare($dbconn,
        "SELECT log_id, worker_id, username, role, activity, description, created_at
         FROM activity_logs
         WHERE (? = 1 OR DATE(created_at) BETWEEN ? AND ?)
         ORDER BY log_id DESC");
    mysqli_stmt_bind_param($stmt, "iss", $all, $from, $to);
} else {
    http_response_code(404);
    exit("Unknown export type.");
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$period = $range === 'month' ? date('Y-m') : $from;
header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"{$type}_$period.csv\"");

// stop Excel from running a cell as a formula
function safeCell($value) {
    $value = (string) $value;
    return $value !== '-' && preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8
fputcsv($out, $header);

while ($row = mysqli_fetch_assoc($result)) {
    if (isset($row['department'])) {
        $row['department'] = $L[$row['department']] ?? $row['department'];
    }

    if ($type === 'student' || $type === 'user') {
        $row['status'] = $L[strtolower($row['status'])] ?? $row['status'];
    } elseif ($type === 'attendance' && $range === 'today') {
        // MC or leave shows unless the student is Present
        $leave = $row['leave_type'];
        unset($row['leave_type']);
        $key = $row['status'] !== 'Present' && $leave !== null ? $leave : ($row['status'] ?? 'not marked');
        $row['status'] = $L[strtolower($key)];
    } elseif ($type === 'attendance') {
        // percentage = Present out of recorded days
        $days = $row['present'] + $row['absent'];
        $row['percentage'] = $days ? round($row['present'] / $days * 100) . '%' : '-';
    }

    fputcsv($out, array_map('safeCell', array_values($row)));
}
fclose($out);