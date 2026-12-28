<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
    require_once 'dbconn.php';
    require_once 'notify.php';
}

if (isset($_POST['lang'])) {
    $_SESSION['lang'] = $_POST['lang'];
}

$currentLang = $_SESSION['lang'] ?? 'en';

include 'language.php';

$L = $lang[$currentLang];

if (!isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

include_once __DIR__ . '/../dbconn.php';
require __DIR__ . '/auth_check.php';

$photoStmt = mysqli_prepare($dbconn, "SELECT photo FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($photoStmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($photoStmt);
$headerPhoto = mysqli_fetch_assoc(mysqli_stmt_get_result($photoStmt))['photo'] ?? null;

$headerUsername = $_SESSION['username'];
$headerRole = $_SESSION['role'];
$notificationStmt = mysqli_prepare(
    $dbconn,
    "SELECT notification_id, message, is_read
     FROM notifications
     WHERE recipient_user_id = ?
     ORDER BY notification_id DESC"
);
if (!$notificationStmt) {
    throw new RuntimeException("Could not prepare notification query: " . mysqli_error($dbconn));
}
mysqli_stmt_bind_param($notificationStmt, "i", $_SESSION['user_id']);
if (!mysqli_stmt_execute($notificationStmt)) {
    throw new RuntimeException("Could not load notifications: " . mysqli_stmt_error($notificationStmt));
}
$notificationResult = mysqli_stmt_get_result($notificationStmt);
$notifications = [];
$unreadNotificationCount = 0;
while ($notification = mysqli_fetch_assoc($notificationResult)) {
    $notifications[] = $notification;
    if (!(int) $notification['is_read']) {
        $unreadNotificationCount++;
    }
}
mysqli_stmt_close($notificationStmt);
?><a class="skip-link" href="#main"><?= htmlspecialchars($L['skip_content']) ?></a>
<script>document.documentElement.lang = "<?= $currentLang === 'bm' ? 'ms' : 'en' ?>";</script>

<?php $current = basename($_SERVER['PHP_SELF']); ?>
<?php
$toastFlash = $_SESSION['toast_flash'] ?? null;
unset($_SESSION['toast_flash']);
?>

        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>const csrfToken = "<?= $_SESSION['csrf_token'] ?>";</script>
        <script>
            window.msgText = <?= json_encode([
                'saved_att' => $L['msg_saved_att'],
                'save_fail' => $L['msg_save_fail'],
                'student_added' => $L['msg_student_added'],
                'record_deleted' => $L['msg_record_deleted'],
                'add_cancel' => $L['msg_add_cancel'],
                'leave_cancel' => $L['msg_leave_cancel'],
                'student_updated' => $L['msg_student_updated'],
                'edit_cancel' => $L['msg_edit_cancel'],
                'notif_fail' => $L['msg_notif_fail'],
                'date_title' => $L['msg_date_title'],
                'date_text' => $L['msg_date_text'],
                'records_title' => $L['msg_records_title'],
                'records_text' => $L['msg_records_text'],
                'photo_fail' => $L['msg_photo_fail'],
                'crop_fail' => $L['msg_crop_fail'],
                'no_file' => $L['no file chosen'],
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        </script>
        <div class="notification">
            <button id="notif-btn" class="notification-button" type="button" aria-label="<?= htmlspecialchars($L['notifications']) ?>" aria-expanded="false" aria-controls="notificationDropdown">
             <i aria-hidden="true" class="fa-regular fa-bell" style="color: #52525b;"></i>
            </button>
            <span id="notif-badge" class="notification-badge" <?= $unreadNotificationCount === 0 ? 'hidden' : '' ?>>
                <?= $unreadNotificationCount ?>
            </span>
            <div id="notificationDropdown" class="dropdown-content notification-dropdown">
                <div class="notification-heading">
                    <strong><?= htmlspecialchars($L['notifications']) ?></strong>
                   <button id="clear-btn" type="button"><?= htmlspecialchars($L['clear all']) ?></button>
                </div>
                <ul id="notif-list" aria-live="polite" data-empty="<?= htmlspecialchars($L['no_notifications']) ?>">
                    <?php foreach ($notifications as $notification): ?>
                        <li data-notification-id="<?= (int) $notification['notification_id'] ?>"
                            class="<?= (int) $notification['is_read'] ? '' : 'unread' ?>">
                            <?= htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8') ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php if ($toastFlash !== null): ?>
            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    switch (<?= json_encode($toastFlash, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>) {
                        case "student_added":
                            showToast(addstudentMsg);
                            break;
                        case "student_updated":
                            showToast(editstudentMsg);
                            break;
                        case "invalid_dates":
                            showDateAlert();
                            break;
                        case "student_has_records":
                            showHasRecordsAlert();
                            break;
                        case "record_deleted":
                            showToast(deleteRecordMsg);
                            break;
                    }
                });
            </script>
        <?php endif; ?>
        <div class="profile">
            <button id="profile-btn" class="drop-btn" type="button" aria-label="<?= htmlspecialchars($L['profile_menu']) ?>" aria-expanded="false" aria-controls="dropDown">
                <span class="profile-avatar">
                    <?php if (!empty($headerPhoto)): ?>
                        <img src="<?= htmlspecialchars($headerPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="">
                    <?php else: ?>
                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                    <?php endif; ?>
                </span>
            </button>
            <div id="dropDown" class="dropdown-content">
                <span class="dropdown-item"><?php echo htmlspecialchars($headerUsername);?></span>
                <span class="dropdown-item"><?php echo htmlspecialchars($headerRole);?></span>
                <a class="dropdown-item" href="logout.php">
                    <i class="fa-solid fa-right-from-bracket" style="color: #dc2626;" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($L['logout']);?>
                </a>
            </div>
        </div>