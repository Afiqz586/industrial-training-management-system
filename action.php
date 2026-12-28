<?php

require_once __DIR__ . '/dbconn.php';
require_once __DIR__ . '/notify.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

ini_set('display_errors', 0);
error_reporting(E_ALL);

// only logged-in users can make changes
if (!isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

require __DIR__ . '/includes/auth_check.php';

require_once __DIR__ . DIRECTORY_SEPARATOR . 'language.php';

$allowedDepartments = [];
foreach ($departmentKeys as $departmentKey) {
    $allowedDepartments[] = $lang['en'][$departmentKey];
}
function logActivity($dbconn, $user_id, $activity, $description) {
    // copy the user's details into the log, so they stay after the user is deleted
    $stmt = mysqli_prepare($dbconn,
        "INSERT INTO activity_logs (user_id, activity, description, worker_id, username, role)
         SELECT user_id, ?, ?, worker_id, username, role FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $activity, $description, $user_id);
    mysqli_stmt_execute($stmt);
}
// Look up a single name by ID (returns escaped text, safe for the activity log)
function getName($dbconn, $sql, $id) {
    $stmt = mysqli_prepare($dbconn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return htmlspecialchars($row[0] ?? 'Unknown', ENT_QUOTES, 'UTF-8');
}

const SQL_STUDENT_NAME = "SELECT name FROM students WHERE student_id = ?";
const SQL_LEAVE_NAME   = "SELECT s.name FROM leave_mc l JOIN students s ON s.student_id = l.student_id WHERE l.leave_mc_id = ?";
const SQL_USER_NAME    = "SELECT username FROM users WHERE user_id = ?";

function savePhotoUpload(?array $upload, string $folder): ?string
{
    if (!in_array($folder, ['student_photos', 'user_photos'], true)) {
        throw new InvalidArgumentException("Invalid photo folder.");
    }

    if ($upload === null || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($upload['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        exit("The photo upload failed. Please try again.");
    }

    if ($upload['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        exit("The photo must be 5 MB or smaller.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $imageInfo = getimagesize($upload['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if ($imageInfo === false || $imageInfo['mime'] !== $mime || !isset($extensions[$mime])) {
        http_response_code(400);
        exit("Choose a valid JPG, PNG, or WebP photo.");
    }

    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        http_response_code(500);
        exit("The photo upload folder could not be created.");
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        http_response_code(500);
        exit("The photo could not be saved.");
    }

    return 'uploads/' . $folder . '/' . $filename;
}

function removeUploadedPhoto(?string $photoPath, string $folder): void
{
    if (!in_array($folder, ['student_photos', 'user_photos'], true)) {
        throw new InvalidArgumentException("Invalid photo folder.");
    }

    $pattern = '~\Auploads/' . preg_quote($folder, '~') . '/[a-f0-9]{32}\.(?:jpg|png|webp)\z~';
    if ($photoPath === null || !preg_match($pattern, $photoPath)) {
        return;
    }

    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoPath);
    if (is_file($fullPath) && !unlink($fullPath)) {
        throw new RuntimeException("The old student photo could not be removed.");
    }
}

// ===== Leave/MC document upload (image or PDF) =====
function saveLeaveDocument(?array $upload): ?string
{
    if ($upload === null || $upload['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($upload['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        exit("The document upload failed (error code {$upload['error']}). Please try again.");
    }

    if ($upload['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        exit("The document must be 5 MB or smaller.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $extensions = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    if (!isset($extensions[$mime])) {
        http_response_code(400);
        exit("Choose a JPG, PNG, WebP or PDF file.");
    }

    // creates C:\xampp\htdocs\ITMS\uploads\leave automatically if missing
    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'leave';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        http_response_code(500);
        exit("The document upload folder could not be created.");
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        http_response_code(500);
        exit("The document could not be saved.");
    }

    return 'uploads/leave/' . $filename;
}

function removeLeaveDocument(?string $docPath): void
{
    if ($docPath === null || !preg_match('~\Auploads/leave/[A-Za-z0-9_.]+\.(?:jpg|jpeg|png|webp|pdf)\z~', $docPath)) {
        return;
    }

    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $docPath);
    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

function getOppositeAccountRole(string $role): ?string
{
    if ($role === 'Super Admin') {
        return 'Chief Clerk';
    }

    if ($role === 'Chief Clerk') {
        return 'Super Admin';
    }

    return null;
}

function createAccountNotification(mysqli $dbconn, int $recipientUserId, string $message): void
{
    $stmt = mysqli_prepare($dbconn,
        "INSERT INTO notifications (recipient_user_id, message) VALUES (?, ?)");
    if (!$stmt) {
        throw new RuntimeException("Could not prepare notification insert: " . mysqli_error($dbconn));
    }

    mysqli_stmt_bind_param($stmt, "is", $recipientUserId, $message);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException("Could not save notification: " . $error);
    }

    mysqli_stmt_close($stmt);
}

// ===== Add User =====
if (isset($_POST['add_user'])) {
    // 1. Check the logged-in user's role FIRST
    $currentUserRole = $_SESSION['role'] ?? '';
    $allowedCreators = ['Super Admin']; // Add other authorized roles here if needed

    if (!in_array($currentUserRole, $allowedCreators, true)) {
        http_response_code(403); // 403 Forbidden
        exit("Access denied: You do not have permission to add users.");
    }

    $username  = trim($_POST['username'] ?? '');
    $worker_id = filter_var($_POST['worker_id'] ?? '', FILTER_VALIDATE_INT);
    $password  = $_POST['password'] ?? '';
    $department = trim($_POST['department'] ?? '');
    $role      = $_POST['role'] ?? '';

    $check = mysqli_prepare($dbconn, "SELECT user_id FROM users WHERE worker_id = ?");
    mysqli_stmt_bind_param($check, "i", $worker_id);
    mysqli_stmt_execute($check);
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($check))) {
        http_response_code(409);
        exit("That Worker ID is already in use.");
    }

    if ($username === '' || $worker_id === false || $worker_id < 1 || $password === '' ||
        !in_array($department, $allowedDepartments, true) ||
        !in_array($role, ['Chief Clerk', 'Super Admin'], true)) {
        http_response_code(400);
        exit("Enter valid user details.");
    }

    $photoPath = savePhotoUpload($_FILES['photo'] ?? null, 'user_photos');
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($dbconn,
        "INSERT INTO users (username, worker_id, password, role, department, photo) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sissss", $username, $worker_id, $passwordHash, $role, $department, $photoPath);

    if (mysqli_stmt_execute($stmt)) {
        $recipientRole = getOppositeAccountRole($_SESSION['role'] ?? '');
        $recipientUserId = mysqli_insert_id($dbconn);
        if ($recipientRole !== null && $role === $recipientRole && $recipientUserId > 0) {
            $recipientStmt = mysqli_prepare($dbconn, "SELECT status FROM users WHERE user_id = ?");
            if (!$recipientStmt) {
                throw new RuntimeException("Could not prepare recipient account lookup: " . mysqli_error($dbconn));
            }
            mysqli_stmt_bind_param($recipientStmt, "i", $recipientUserId);
            if (!mysqli_stmt_execute($recipientStmt)) {
                throw new RuntimeException("Could not check recipient account status: " . mysqli_stmt_error($recipientStmt));
            }
            $newRecipient = mysqli_fetch_assoc(mysqli_stmt_get_result($recipientStmt));
            mysqli_stmt_close($recipientStmt);

            if (($newRecipient['status'] ?? '') === 'Active') {
                $actorUsername = $_SESSION['username'] ?? 'Another account';
                createAccountNotification(
                    $dbconn,
                    $recipientUserId,
                    "Your account was created by {$actorUsername}."
                );
            }
        }
        logActivity($dbconn, $_SESSION['user_id'] ?? null, "User Created", "A new user account [[{$username}]] was created.");
        header("Location: user.php");
        exit;
    } else {
        removeUploadedPhoto($photoPath, 'user_photos');
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Edit User =====
if (isset($_POST['update_user'])) {
        if ($_SESSION['role'] !== 'Super Admin') {
        http_response_code(403);
        exit("Access denied.");
    }
    $username  = trim($_POST['username'] ?? '');
    $worker_id = filter_var($_POST['worker_id'] ?? '', FILTER_VALIDATE_INT);
    $user_id = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT);
    $password  = $_POST['password'] ?? '';
    $department = trim($_POST['department'] ?? '');
    $role      = $_POST['role'] ?? '';
    $status    = $_POST['status'] ?? '';

    if ($username === '' || $worker_id === false || $worker_id < 1 ||
        $user_id === false || $user_id < 1 ||
        !in_array($department, $allowedDepartments, true) ||
        !in_array($role, ['Chief Clerk', 'Super Admin'], true) ||
        !in_array($status, ['Active', 'Inactive'], true)) {
        http_response_code(400);
        exit("Enter valid user details.");
    }
        if ($user_id === (int) $_SESSION['user_id'] && ($status !== 'Active' || $role !== $_SESSION['role'])) {
        http_response_code(400);
        exit("You cannot deactivate or change the role of your own account.");
    }

    $currentStmt = mysqli_prepare($dbconn, "SELECT user_id, photo FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($currentStmt, "i", $user_id);
    mysqli_stmt_execute($currentStmt);
    $currentUser = mysqli_fetch_assoc(mysqli_stmt_get_result($currentStmt));
    if (!$currentUser) {
        http_response_code(404);
        exit("User not found.");
    }

    $duplicateStmt = mysqli_prepare($dbconn,
        "SELECT user_id FROM users WHERE worker_id = ? AND user_id <> ?");
    $currentUserId = (int) $currentUser['user_id'];
    mysqli_stmt_bind_param($duplicateStmt, "ii", $worker_id, $currentUserId);
    mysqli_stmt_execute($duplicateStmt);
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateStmt))) {
        http_response_code(409);
        exit("That Worker ID is already in use.");
    }

    $newPhotoPath = savePhotoUpload($_FILES['photo'] ?? null, 'user_photos');
    $photoPath = $newPhotoPath ?? $currentUser['photo'];

    if ($password === '') {
        $stmt = mysqli_prepare($dbconn,
            "UPDATE users SET username = ?, worker_id = ?, role = ?, department = ?, status = ?, photo = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "sissssi", $username, $worker_id, $role, $department, $status, $photoPath, $user_id);
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($dbconn,
            "UPDATE users SET username = ?, password = ?, worker_id = ?, role = ?, department = ?, status = ?, photo = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "ssissssi", $username, $passwordHash, $worker_id, $role, $department, $status, $photoPath, $user_id);
    }

    if (mysqli_stmt_execute($stmt)) {
        if ($newPhotoPath !== null) {
            removeUploadedPhoto($currentUser['photo'], 'user_photos');
        }
        $recipientRole = getOppositeAccountRole($_SESSION['role'] ?? '');
        $recipientUserId = (int) $currentUser['user_id'];
        $actorUserId = (int) ($_SESSION['user_id'] ?? 0);
        if ($recipientRole !== null && $role === $recipientRole &&
            $status === 'Active' && $recipientUserId !== $actorUserId) {
            $actorUsername = $_SESSION['username'] ?? 'Another account';
            createAccountNotification(
                $dbconn,
                $recipientUserId,
                "Your account was updated by {$actorUsername}."
            );
        }
        logActivity($dbconn, $_SESSION['user_id'], "User Updated", "User account [[{$username}]] was updated.");
            header("Location: user.php");
        exit;
    } else {
        removeUploadedPhoto($newPhotoPath, 'user_photos');
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Delete User =====
if (isset($_POST['delete_user'])) {
        if ($_SESSION['role'] !== 'Super Admin') {
        http_response_code(403);
        exit("Access denied.");
    }
    $user_id = filter_var($_POST['delete_user'], FILTER_VALIDATE_INT);
    if ($user_id === false || $user_id < 1) {
        http_response_code(400);
        exit("Invalid user ID.");
    }
    if ($user_id === (int) $_SESSION['user_id']) {
        http_response_code(400);
        exit("You cannot delete your own account.");
    }

    $photoStmt = mysqli_prepare($dbconn, "SELECT photo FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($photoStmt, "i", $user_id);
    mysqli_stmt_execute($photoStmt);
    $userPhoto = mysqli_fetch_assoc(mysqli_stmt_get_result($photoStmt));

    $deletedName = getName($dbconn, SQL_USER_NAME, $user_id);
    $stmt = mysqli_prepare($dbconn, "DELETE FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);

    if (mysqli_stmt_execute($stmt)) {
        if ($userPhoto) {
            removeUploadedPhoto($userPhoto['photo'], 'user_photos');
        }
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            logActivity($dbconn, $_SESSION['user_id'], "User Deleted", "User account {$deletedName} was deleted.");
            $_SESSION['toast_flash'] = 'record_deleted';
            sendCrossNotification($dbconn, $_SESSION['role'], $_SESSION['username'], "deleted a user account");
        }
        header("Location: user.php");
        exit;
    } else {
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Update Leave/MC =====
if (isset($_POST['update_leave'])) {
    $leave_mc_id = filter_var($_POST['leave_mc_id'] ?? '', FILTER_VALIDATE_INT);
    $type        = $_POST['type'] ?? '';
    $start_date  = $_POST['start_date'] ?? '';
    $end_date    = $_POST['end_date'] ?? '';
    $remarks     = trim($_POST['remarks'] ?? '');

    if ($leave_mc_id === false || $leave_mc_id < 1 || !in_array($type, ['Leave', 'MC'], true)) {
        http_response_code(400);
        exit("Invalid leave record or type.");
    }

    if ($start_date === '' || $end_date === '' || $end_date < $start_date || $remarks === '') {
        http_response_code(400);
        exit("Enter valid dates and remarks.");
    }

    // get the current document so we can keep or replace it
    $currentStmt = mysqli_prepare($dbconn, "SELECT document FROM leave_mc WHERE leave_mc_id = ?");
    mysqli_stmt_bind_param($currentStmt, "i", $leave_mc_id);
    mysqli_stmt_execute($currentStmt);
    $currentLeave = mysqli_fetch_assoc(mysqli_stmt_get_result($currentStmt));
    if (!$currentLeave) {
        http_response_code(404);
        exit("Leave record not found.");
    }

    $newDocPath = saveLeaveDocument($_FILES['document'] ?? null);
    $docPath = $newDocPath ?? $currentLeave['document'];

    $stmt = mysqli_prepare($dbconn,
        "UPDATE leave_mc SET type = ?, start_date = ?, end_date = ?, remarks = ?, document = ?
         WHERE leave_mc_id = ?");
    mysqli_stmt_bind_param($stmt, "sssssi", $type, $start_date, $end_date, $remarks, $docPath, $leave_mc_id);

    if (mysqli_stmt_execute($stmt)) {
        if ($newDocPath !== null) {
            removeLeaveDocument($currentLeave['document']);
        }
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $studentName = getName($dbconn, SQL_LEAVE_NAME, $leave_mc_id);
            logActivity($dbconn, $_SESSION['user_id'], 'Update Leave', "Updated a leave/MC record [$studentName]");
            sendCrossNotification($dbconn, $_SESSION['role'], $_SESSION['username'], "updated a leave/MC record");
        }
        header("Location: leave.php");
        exit;
    } else {
        removeLeaveDocument($newDocPath);
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Add Leave/MC =====
if (isset($_POST['add_leave'])) {
    $student_id = filter_var($_POST['student_id'] ?? '', FILTER_VALIDATE_INT);
    $type       = $_POST['type'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date   = $_POST['end_date'] ?? '';
    $remarks    = trim($_POST['remarks'] ?? '');

    if ($student_id === false || $student_id < 1 || !in_array($type, ['Leave', 'MC'], true)) {
        http_response_code(400);
        exit("Invalid student or leave type.");
    }

    if ($start_date === '' || $end_date === '' || $end_date < $start_date || $remarks === '') {
        http_response_code(400);
        exit("Enter valid dates and remarks.");
    }

    $docPath = saveLeaveDocument($_FILES['document'] ?? null);

    $stmt = mysqli_prepare($dbconn,
        "INSERT INTO leave_mc (student_id, type, start_date, end_date, remarks, document)
         VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isssss", $student_id, $type, $start_date, $end_date, $remarks, $docPath);

    if (mysqli_stmt_execute($stmt)) {
        $studentName = getName($dbconn, SQL_STUDENT_NAME, $student_id);
        logActivity($dbconn, $_SESSION['user_id'], 'Add Leave', "Added a leave/MC record [$studentName]");
        sendCrossNotification($dbconn, $_SESSION['role'], $_SESSION['username'], "added a leave/MC record");
        header("Location: leave.php");
        exit;
    } else {
        removeLeaveDocument($docPath);
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Delete Leave/MC =====
if (isset($_POST['delete_leave'])) {
    $leave_mc_id = filter_var($_POST['delete_leave'], FILTER_VALIDATE_INT);
    if ($leave_mc_id === false || $leave_mc_id < 1) {
        http_response_code(400);
        exit("Invalid leave record ID.");
    }

    // get the document before deleting the row
    $docStmt = mysqli_prepare($dbconn, "SELECT document FROM leave_mc WHERE leave_mc_id = ?");
    mysqli_stmt_bind_param($docStmt, "i", $leave_mc_id);
    mysqli_stmt_execute($docStmt);
    $leaveDoc = mysqli_fetch_assoc(mysqli_stmt_get_result($docStmt));

    $studentName = getName($dbconn, SQL_LEAVE_NAME, $leave_mc_id);
    $stmt = mysqli_prepare($dbconn, "DELETE FROM leave_mc WHERE leave_mc_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $leave_mc_id);

    if (mysqli_stmt_execute($stmt)) {
        if ($leaveDoc) {
            removeLeaveDocument($leaveDoc['document']);
        }
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            logActivity($dbconn, $_SESSION['user_id'], 'Delete Leave', "Deleted a leave/MC record [$studentName]");
            $_SESSION['toast_flash'] = 'record_deleted';
            sendCrossNotification($dbconn, $_SESSION['role'], $_SESSION['username'], "deleted a leave/MC record");
        }
        header("Location: leave.php");
        exit;
    } else {
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Add Student =====
if (isset($_POST['add'])) {
    $start = $_POST['start_date'] ?? '';
    $end   = $_POST['end_date'] ?? '';
    if ($start === '' || $end === '' || $end < $start) {
        $_SESSION['toast_flash'] = 'invalid_dates';
        header("Location: students.php");
        exit;
    }
    $photoPath = savePhotoUpload($_FILES['photo'] ?? null, 'student_photos');
    $stmt = mysqli_prepare($dbconn,
        "INSERT INTO students (name, ic_no, student_no, course, institution, department, phone, email, supervisor, start_date, end_date, status, photo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    mysqli_stmt_bind_param($stmt, "sssssssssssss",
        $_POST['name'], $_POST['ic_no'], $_POST['student_no'], $_POST['course'],
        $_POST['institution'], $_POST['department'], $_POST['phone'], $_POST['email'], $_POST['supervisor'],
        $_POST['start_date'], $_POST['end_date'], $_POST['status'], $photoPath);

    if (mysqli_stmt_execute($stmt)) {
        $studentName = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        logActivity($dbconn, $_SESSION['user_id'], 'Add Student', "Added a new student [$studentName]");

        $_SESSION['toast_flash'] = 'student_added';
        sendCrossNotification($dbconn, $_SESSION['role'], $_SESSION['username'], "added a new student");
        header("Location: students.php");
        exit;
    } else {
        removeUploadedPhoto($photoPath, 'student_photos');
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Edit Student =====
if (isset($_POST['update'])) {
    $start = $_POST['start_date'] ?? '';
    $end   = $_POST['end_date'] ?? '';
    if ($start === '' || $end === '' || $end < $start) {
        $_SESSION['toast_flash'] = 'invalid_dates';
        header("Location: students.php");
        exit;
    }
    $studentId = filter_var($_POST['student_id'] ?? '', FILTER_VALIDATE_INT);
    if ($studentId === false || $studentId < 1) {
        http_response_code(400);
        exit("Invalid student ID.");
    }

    $currentStmt = mysqli_prepare($dbconn, "SELECT photo FROM students WHERE student_id = ?");
    mysqli_stmt_bind_param($currentStmt, "i", $studentId);
    mysqli_stmt_execute($currentStmt);
    $currentStudent = mysqli_fetch_assoc(mysqli_stmt_get_result($currentStmt));
    if (!$currentStudent) {
        http_response_code(404);
        exit("Student not found.");
    }

    $newPhotoPath = savePhotoUpload($_FILES['photo'] ?? null, 'student_photos');
    $photoPath = $newPhotoPath ?? $currentStudent['photo'];
    $stmt = mysqli_prepare($dbconn,
        "UPDATE students SET name=?, ic_no=?, student_no=?, course=?, institution=?, department=?,
         phone=?, email=?, supervisor=?, start_date=?, end_date=?, status=?, photo=?
         WHERE student_id=?");

    mysqli_stmt_bind_param($stmt, "sssssssssssssi",
        $_POST['name'], $_POST['ic_no'], $_POST['student_no'], $_POST['course'],
        $_POST['institution'], $_POST['department'], $_POST['phone'], $_POST['email'], $_POST['supervisor'],
        $_POST['start_date'], $_POST['end_date'], $_POST['status'], $photoPath, $studentId);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $studentName = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $_SESSION['toast_flash'] = 'student_updated';
            logActivity($dbconn, $_SESSION['user_id'], 'Update Student', "Updated student details [$studentName]");
            sendCrossNotification($dbconn, $_SESSION['role'], $_SESSION['username'], "updated student details");
        }
        if ($newPhotoPath !== null) {
            removeUploadedPhoto($currentStudent['photo'], 'student_photos');
        }
        header("Location: students.php");
        exit;
    } else {
        removeUploadedPhoto($newPhotoPath, 'student_photos');
        die("Error: " . mysqli_stmt_error($stmt));
    }
}

// ===== Delete Student =====
if (isset($_POST['delete'])) {
    $student_id = filter_var($_POST['delete'], FILTER_VALIDATE_INT);
    if ($student_id === false || $student_id < 1) {
        http_response_code(400);
        exit("Invalid student ID.");
    }

       $studentName = getName($dbconn, SQL_STUDENT_NAME, $student_id);

    // block delete when the student has leave/MC or attendance records
    $check = mysqli_prepare($dbconn,
        "SELECT (SELECT COUNT(*) FROM leave_mc WHERE student_id = ?)
              + (SELECT COUNT(*) FROM attendance WHERE student_id = ?)");
    mysqli_stmt_bind_param($check, "ii", $student_id, $student_id);
    mysqli_stmt_execute($check);
    if (mysqli_fetch_row(mysqli_stmt_get_result($check))[0] > 0) {
        $_SESSION['toast_flash'] = 'student_has_records';
        header("Location: students.php");
        exit;
    }

    $stmt = mysqli_prepare($dbconn, "DELETE FROM students WHERE student_id=?");
    $photoStmt = mysqli_prepare($dbconn, "SELECT photo FROM students WHERE student_id = ?");
    mysqli_stmt_bind_param($photoStmt, "i", $student_id);
    mysqli_stmt_execute($photoStmt);
    $studentPhoto = mysqli_fetch_assoc(mysqli_stmt_get_result($photoStmt));
    mysqli_stmt_bind_param($stmt, "i", $student_id);

    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            logActivity($dbconn, $_SESSION['user_id'], 'Delete Student', "Deleted a student [$studentName]");
            removeUploadedPhoto($studentPhoto['photo'] ?? null, 'student_photos');

            $_SESSION['toast_flash'] = 'record_deleted';
            sendCrossNotification($dbconn, $_SESSION['role'], $_SESSION['username'], "deleted a student record");
        }
        header("Location: students.php");
        exit;
    } else {
        die("Error: " . mysqli_stmt_error($stmt));
    }
}