<?php
session_start();
if (!isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

include("dbconn.php");
date_default_timezone_set('Asia/Kuala_Lumpur');
$today = date('Y-m-d');

$username = $_SESSION['username'];

$limit  = 5;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;
$search = trim($_GET['search'] ?? '');
$like   = "%$search%";

// dashboard card counts
$counts = mysqli_fetch_assoc(mysqli_query($dbconn,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(type = 'MC'), 0) AS mc,
            COALESCE(SUM(type = 'Leave'), 0) AS leave_count
     FROM leave_mc"));

$studentCountResult = mysqli_query($dbconn, "SELECT COUNT(*) AS total_students FROM students WHERE status = 'Ongoing'");
$totalStudents = (int) mysqli_fetch_assoc($studentCountResult)['total_students'];

// today's attendance for ongoing students only (not marked is counted in neither)
$stmt = mysqli_prepare($dbconn,
        "SELECT COALESCE(SUM(t.state = 'Present'), 0) AS present,
            COALESCE(SUM(t.state = 'Absent'), 0) AS absent,
            COALESCE(SUM(t.state = 'MC'), 0) AS mc,
            COALESCE(SUM(t.state = 'Leave'), 0) AS on_leave,
            COALESCE(SUM(t.state = 'NotMarked'), 0) AS not_marked
     FROM (SELECT CASE WHEN a.status = 'Present' THEN 'Present'
                  ELSE COALESCE((SELECT l.type FROM leave_mc l
                       WHERE l.student_id = s.student_id AND ? BETWEEN l.start_date AND l.end_date LIMIT 1),
                       a.status, 'NotMarked') END AS state
           FROM students s
           LEFT JOIN attendance a ON a.student_id = s.student_id AND a.date = ?
           WHERE s.status = 'Ongoing') t");
mysqli_stmt_bind_param($stmt, "ss", $today, $today);
mysqli_stmt_execute($stmt);
$attendanceToday = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$studentPresentCount   = (int) $attendanceToday['present'];
$studentAbsentCount    = (int) $attendanceToday['absent'];
$studentMcCount        = (int) $attendanceToday['mc'];
$studentLeaveCount     = (int) $attendanceToday['on_leave'];
$studentNotMarkedCount = (int) $attendanceToday['not_marked'];

$from  = "FROM leave_mc l JOIN students s ON s.student_id = l.student_id";
$where = "WHERE CONCAT_WS(' ', l.leave_mc_id, s.student_no, s.name, s.department, l.type, DATE_FORMAT(l.start_date, '%d/%m/%Y'), DATE_FORMAT(l.end_date, '%d/%m/%Y'), l.remarks) LIKE ?";

$stmt = mysqli_prepare($dbconn, "SELECT COUNT(*) $from $where");
mysqli_stmt_bind_param($stmt, "s", $like);
mysqli_stmt_execute($stmt);
$total_rows = mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];


$stmt = mysqli_prepare($dbconn, "SELECT l.*, s.student_no, s.name, s.department $from $where ORDER BY l.start_date DESC LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, "sii", $like, $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ITMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="layout">
    <?php include 'includes/header.php';?>
     <?php include 'includes/sidebar.php';?>
     
    <main class="main-content">
        
        
        <div class="welcome page-heading">
            <h1><?= htmlspecialchars($L['welcome']) ?>, <?php echo htmlspecialchars($username); ?>!</h1>
        </div>
    
        
        <h1><?= htmlspecialchars($L['dashboard']) ?></h1>
        <p class="dash-date"><?= htmlspecialchars($L['today']) ?>: <?= date('d/m/Y') ?></p>

        <div class="cards">
            <div class="dash-card total">
                <i class="fa-solid fa-users"></i>
                <h2><?= $totalStudents ?></h2>
                <h5><?= htmlspecialchars($L['total students']) ?></h5>
            </div>
            <div class="dash-card present">
                <i class="fa-solid fa-user-check"></i>
                <h2><?= $studentPresentCount ?></h2>
                <h5><?= htmlspecialchars($L['present']) ?></h5>
            </div>
            <div class="dash-card absent">
                <i class="fa-solid fa-user-xmark"></i>
                <h2><?= $studentAbsentCount ?></h2>
                <h5><?= htmlspecialchars($L['absent']) ?></h5>
            </div>
            <div class="dash-card mc">
                <i class="fa-solid fa-notes-medical"></i>
                <h2><?= $studentMcCount ?></h2>
                <h5><?= htmlspecialchars($L['mc']) ?></h5>
            </div>
            <div class="dash-card onleave">
                <i class="fa-solid fa-calendar-minus"></i>
                <h2><?= $studentLeaveCount ?></h2>
                <h5><?= htmlspecialchars($L['leave']) ?></h5>
            </div>
            <div class="dash-card notmarked">
                <i class="fa-solid fa-circle-question"></i>
                <h2><?= $studentNotMarkedCount ?></h2>
                <h5><?= htmlspecialchars($L['not marked']) ?></h5>
            </div>
        </div>
        <h2 class="table-title"><?= htmlspecialchars($L['recent leave mc']) ?></h2>
        <a href="leave.php" class="view-all"><?= htmlspecialchars($L['view all']) ?> <i class="fa-solid fa-arrow-right-long"></i></a>
        <div class="table-list" id="studentList">
            <table border="1">
                <thead>
                    <tr>
                        <th class="table_th"><?= htmlspecialchars($L['student ID']) ?></th>
                        <th class="table_th"><?= htmlspecialchars($L['name']) ?></th>
                        <th class="table_th"><?= htmlspecialchars($L['department']) ?></th>
                        <th class="table_th"><?= htmlspecialchars($L['leave type']) ?></th>
                        <th class="table_th"><?= htmlspecialchars($L['start date']) ?></th>
                        <th class="table_th"><?= htmlspecialchars($L['end date']) ?></th>
                        <th class="table_th"><?= htmlspecialchars($L['remarks']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows === 0) { ?>
                    <tr><td colspan="7"><?= htmlspecialchars($L['no record found']) ?></td></tr>
                    <?php } ?>
                    <?php while ($info = $result->fetch_assoc()) { ?>
                    <tr>
                        <td class="table_td"><?php echo htmlspecialchars($info['student_no']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($info['name']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($L[$info['department']] ?? $info['department']); ?></td>
                        <td class="table_td">
                        <?php if ($info['type'] == 'MC'): ?>
                            <span class="status-badge mc"><?= htmlspecialchars($L['mc']) ?></span>
                        <?php elseif ($info['type'] == 'Leave'): ?>
                            <span class="status-badge leave"><?= htmlspecialchars($L['leave']) ?></span>
                        <?php endif; ?></td>
                        <td class="table_td"><?php echo date('d/m/Y', strtotime($info['start_date'])); ?></td>
                        <td class="table_td"><?php echo date('d/m/Y', strtotime($info['end_date'])); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($info['remarks']); ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </main>
</div>


<script src="script.js"></script>
</body>
</html>