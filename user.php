<?php
include("dbconn.php");
session_start();
if (($_SESSION['role'] ?? '') !== 'Super Admin') {
    header("Location: login.php");
    exit;
}
include_once("language.php");
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = trim($_GET['search'] ?? '');
$role = $_GET['role'] ?? '';
if (!in_array($role, ['', 'Chief Clerk', 'Super Admin'], true)) {
    $role = '';
}
$like   = "%$search%";

$where = "WHERE CONCAT_WS(' ', user_id, username, worker_id, role) LIKE ?
          AND (? = '' OR role = ?)";

$stmt = mysqli_prepare($dbconn, "SELECT COUNT(*) FROM users $where");
mysqli_stmt_bind_param($stmt, "sss", $like, $role, $role);
mysqli_stmt_execute($stmt);
$total_rows = mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];

$total_pages = max(1, ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

$stmt = mysqli_prepare($dbconn, "SELECT user_id, worker_id, username, role, department, status, photo FROM users $where LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, "sssii", $like, $role, $role, $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$filterUrl = function ($selectedRole) use ($search) {
    return '?' . http_build_query([
        'search' => $search,
        'role' => $selectedRole,
    ]);
};
$pageUrl = function ($selectedPage) use ($search, $role) {
    return '?' . http_build_query([
        'page' => $selectedPage,
        'search' => $search,
        'role' => $role,
    ]);
};
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ITMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="index-page">
     <div class="layout">

    <?php include 'includes/header.php';?>
    <?php include 'includes/adminsidebar.php';?>

    <main class="main-content" id="main" tabindex="-1">
        <div id="liststudents">
        <h1><?= htmlspecialchars($L['user list']) ?></h1>
        </div>
        <div class="toolbar">
            <div class="filter">
            <button class="filter-button" type="button" aria-label="<?= htmlspecialchars($L['filter_label']) ?>" aria-expanded="false" aria-controls="filterDropdown">
            <i class="fa-solid fa-sliders" style="color: #6b6b74;"></i>
            </button>
            <div id="filterDropdown" class="dropdown-content filter-dropdown">
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('')); ?>"><?= htmlspecialchars($L['all role']) ?></a>
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('Chief Clerk')); ?>"><?= htmlspecialchars($L['chief clerk']) ?></a>
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('Super Admin')); ?>"><?= htmlspecialchars($L['super admin']) ?></a>
            </div>
            </div>
            <button type="button" id="modalBtn" class="btnadd" data-modal-target="addUserModal"><?= htmlspecialchars($L['add user']) ?></button>
            <details class="export-menu">
            <summary class="btnadd"><?= htmlspecialchars($L['download excel']) ?> &#9662;</summary>
            <div class="export-list">
            <a href="export.php?type=user"><?= htmlspecialchars($L['all status']) ?></a>
            <a href="export.php?type=user&status=Active"><?= htmlspecialchars($L['active']) ?></a>
            <a href="export.php?type=user&status=Inactive"><?= htmlspecialchars($L['inactive']) ?></a>
            </div>
            </details>
            <form method="get" class="search-bar">
            <input type="hidden" name="role" value="<?php echo htmlspecialchars($role); ?>">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" name="search" aria-label="<?= htmlspecialchars($L['search']) ?>" placeholder="<?= htmlspecialchars($L['search']) ?>"
                value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btnsearch"><?= htmlspecialchars($L['search']) ?></button>
            </form>
        </div>
        
        <div class="table-list" id="studentList">
            <table>
                <caption class="sr-only"><?= htmlspecialchars($L['user list']) ?></caption>
                <thead>
                    <tr>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['worker ID']) ?></th>
                        <th scope="col" class="table_th"><?= htmlspecialchars($L['username']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['role']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['status']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['actions']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows === 0) { ?>
                    <tr><td colspan="5"><?= htmlspecialchars($L['no record found']) ?></td></tr>
                    <?php } ?>
                    <?php while($info = $result->fetch_assoc()) { ?>
                    <tr>
                        <td class="table_td center"><?php echo htmlspecialchars($info['worker_id']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($info['username']); ?></td>
                        <td class="table_td center">
                            <?php
                            $roleLabel = $info['role'] === 'Chief Clerk'
                                ? $L['chief clerk']
                                : ($info['role'] === 'Super Admin' ? $L['super admin'] : $info['role']);
                            echo htmlspecialchars($roleLabel);
                            ?>
                        </td>
                        <td class="table_td center">
                        <?php if ($info['status'] == 'Active'): ?>
                            <span class="status-badge active"><?= htmlspecialchars($L['active']) ?></span>
                        <?php elseif ($info['status'] == 'Inactive'): ?>
                            <span class="status-badge inactive"><?= htmlspecialchars($L['inactive']) ?></span>
                        <?php endif; ?>
                        </td>
                        <td class="center">
                            <div class="action-icons">
                                <a href="#" class="icon-edit open-modal" data-modal-target="userDetailsModal" title="<?= htmlspecialchars($L['view']) ?>" aria-label="<?= htmlspecialchars($L['view']) ?> <?= htmlspecialchars($info['username']) ?>"
                                    data-username="<?php echo htmlspecialchars($info['username']); ?>"
                                    data-worker_id="<?php echo htmlspecialchars((int)$info['worker_id']); ?>"
                                    data-role="<?php echo htmlspecialchars($info['role']); ?>"
                                    data-role_display="<?php echo htmlspecialchars($info['role'] === 'Chief Clerk' ? $L['chief clerk'] : ($info['role'] === 'Super Admin' ? $L['super admin'] : $info['role'])); ?>"
                                    data-department="<?php echo htmlspecialchars($L[trim((string) $info['department'])] ?? $info['department'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-status="<?php echo htmlspecialchars($info['status']); ?>"
                                    data-status_display="<?php echo htmlspecialchars($info['status'] === 'Active' ? $L['active'] : $L['inactive']); ?>"
                                    data-photo="<?php echo htmlspecialchars($info['photo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-eye" style="color: #6b6b74;"></i></a>
                                <a href="#" class="icon-edit open-modal" data-modal-target="userEditModal" title="<?= htmlspecialchars($L['edit']) ?>" aria-label="<?= htmlspecialchars($L['edit']) ?> <?= htmlspecialchars($info['username']) ?>"
                                    data-user_id="<?php echo (int)$info['user_id']; ?>"
                                    data-username="<?php echo htmlspecialchars($info['username']); ?>"
                                    data-worker_id="<?php echo (int)$info['worker_id']; ?>"
                                    data-role="<?php echo htmlspecialchars($info['role']); ?>"
                                    data-department="<?php echo htmlspecialchars($info['department'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-status="<?php echo htmlspecialchars($info['status']); ?>"
                                    data-photo="<?php echo htmlspecialchars($info['photo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                    <i class="fa-solid fa-pencil" style="color: #2563eb;"></i></a>
                                <form method="POST" action="action.php"
                                data-confirm="<?= htmlspecialchars(sprintf($L['confirm delete user'], $info['username'])) ?>"
                                data-yes="<?= htmlspecialchars($L['delete']) ?>"
                                data-no="<?= htmlspecialchars($L['cancel']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_user" value="<?php echo (int)$info['user_id']; ?>">
                                    <button type="submit" class="icon-delete" title="<?= htmlspecialchars($L['delete']) ?>" aria-label="<?= htmlspecialchars($L['delete']) ?> <?= htmlspecialchars($info['username']) ?>"><i class="fa-solid fa-trash" style="color: #dc2626;"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            
            <div id="addUserModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="addUserModalTitle">
                <div class="modal-content">
                <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
                <div class="wrapper">
                    <div class="form-wrapper">
                        <h2 class="dialog-title" id="addUserModalTitle"><?= htmlspecialchars($L['add user']) ?></h2>
                        <form method="POST" action="action.php" enctype="multipart/form-data" autocomplete="off">
                            <?= csrf_field() ?>
                            <button type="button" class="photo-preview-button" aria-label="<?= htmlspecialchars($L['crop_adjust']) ?>" hidden>
                                <img class="photo-preview" alt="<?= htmlspecialchars($L['photo']) ?>">
                                <span><?= htmlspecialchars($L['crop_click']) ?></span>
                            </button>
                            <label class="field">
                                <span><?= htmlspecialchars($L['username']) ?></span>
                                <input type="text" name="username" placeholder="<?= htmlspecialchars($L['username']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['worker ID']) ?></span>
                                <input type="text" name="worker_id" placeholder="<?= htmlspecialchars($L['worker ID']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['password']) ?></span>
                                <input type="password" name="password" autocomplete="new-password" placeholder="<?= htmlspecialchars($L['password']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['department']) ?></span>
                                <select name="department" required>
                                    <option value="" disabled selected><?= htmlspecialchars($L['department']) ?></option>
                                    <?php foreach ($departmentKeys as $departmentKey) { ?>
                                        <option value="<?= htmlspecialchars($lang['en'][$departmentKey], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($L[$departmentKey], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php } ?>
                                </select>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['role']) ?></span>
                                <select name="role" required>
                                    <option value="" disabled selected><?= htmlspecialchars($L['role']) ?></option>
                                    <option value="Chief Clerk"><?= htmlspecialchars($L['chief clerk']) ?></option>
                                    <option value="Super Admin"><?= htmlspecialchars($L['super admin']) ?></option>
                                </select>
                            </label>
                            <div class="field doc-upload" data-too-big="<?= htmlspecialchars($L['file_too_big']) ?>" data-wrong-type="<?= htmlspecialchars($L['photo_wrong_type']) ?>">
                                <span><?= htmlspecialchars($L['photo']) ?></span>
                                <div class="doc-upload-row">
                                    <label class="doc-upload-button">
                                        <i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i>
                                        <?= htmlspecialchars($L['upload']) ?>
                                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" aria-label="<?= htmlspecialchars($L['choose_photo']) ?>">
                                    </label>
                                    <div class="doc-upload-file" hidden>
                                        <i aria-hidden="true"></i>
                                        <b></b>
                                        <small></small>
                                        <button type="button" aria-label="<?= htmlspecialchars($L['remove_file']) ?>">&#10005;</button>
                                    </div>
                                </div>
                                <small class="doc-upload-hint"><?= htmlspecialchars($L['photo_types']) ?>. <?= htmlspecialchars($L['file_max']) ?></small>
                            </div>
                            <div class="form-buttons">
                                <button type="button" class="btncancel" id="cancelModalBtn"><?= htmlspecialchars($L['cancel']) ?></button>
                                <button type="submit" class="btnadd2" name="add_user"><?= htmlspecialchars($L['add']) ?></button>
                            </div>
                        </form>
                </div>
                    </div>
                </div>
            </div>

            <div id="profilePhotoCropModal" class="photo-crop-modal" role="dialog" aria-modal="true" aria-labelledby="profilePhotoCropTitle" hidden>
                <div class="photo-crop-dialog">
                    <h2 id="profilePhotoCropTitle"><?= htmlspecialchars($L['crop_title']) ?></h2>
                    <p><?= htmlspecialchars($L['crop_help']) ?></p>
                    <canvas class="photo-crop-canvas" width="320" height="320" aria-label="<?= htmlspecialchars($L['crop_area']) ?>"></canvas>
                    <label class="photo-crop-zoom" for="profilePhotoZoom">
                        <?= htmlspecialchars($L['crop_zoom']) ?>
                        <input id="profilePhotoZoom" type="range" min="1" max="3" step="0.01" value="1">
                    </label>
                    <div class="photo-crop-actions">
                        <button type="button" class="btncancel" data-crop-cancel><?= htmlspecialchars($L['cancel']) ?></button>
                        <button type="button" class="btnadd2" data-crop-apply><?= htmlspecialchars($L['crop_apply']) ?></button>
                    </div>
                </div>
            </div>

             <div id="userDetailsModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="userDetailsModalTitle">
                <div class="modal-content">
                    <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
                    <div class="wrapper">
                        <div class="form-wrapper">
                            <h2 class="dialog-title" id="userDetailsModalTitle"><?= htmlspecialchars($L['user details']) ?></h2>
                            <div class="user-details-profile">
                                <div class="user-details-avatar" aria-hidden="true">
                                    <img data-field="photo" alt="" hidden>
                                    <i class="fa-solid fa-user"></i>
                                </div>
                                <div class="user-details-identity">
                                    <span class="user-details-label"><?= htmlspecialchars($L['username']) ?></span>
                                    <strong data-field="username"></strong>
                                    <span class="user-details-label"><?= htmlspecialchars($L['worker ID']) ?></span>
                                    <strong data-field="worker_id"></strong>
                                </div>
                            </div>
                            <div class="details">
                                <section class="details-section">
                                    <h2><?= htmlspecialchars($L['account information']) ?></h2>
                                    <div class="details-grid">
                                        <p><b><?= htmlspecialchars($L['role']) ?></b><span data-field="role_display"></span></p>
                                        <p><b><?= htmlspecialchars($L['status']) ?></b><span data-field="status_display"></span></p>
                                    </div>
                                </section>
                                <section class="details-section">
                                    <h2><?= htmlspecialchars($L['organization information']) ?></h2>
                                    <div class="details-grid">
                                        <p><b><?= htmlspecialchars($L['department']) ?></b><span data-field="department"></span></p>
                                    </div>
                                </section>
                            </div>
                            <div class="form-buttons details-actions">
                                <button type="button" class="btncancel" id="cancelModalBtn"><?= htmlspecialchars($L['close']) ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <div id="userEditModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="userEditModalTitle">
            <div class="modal-content">
            <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
            <div class="wrapper">
            <div class="form-wrapper">
                <h2 class="dialog-title" id="userEditModalTitle"><?= htmlspecialchars($L['edit user']) ?></h2>
                    <form method="POST" action="action.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" data-field="user_id">
                     <button type="button" class="photo-preview-button" aria-label="<?= htmlspecialchars($L['crop_adjust']) ?>" hidden>
                        <img class="photo-preview" data-field="photo" alt="<?= htmlspecialchars($L['photo']) ?>">
                        <span><?= htmlspecialchars($L['crop_click']) ?></span>
                    </button>
                    <label class="field">
                        <span><?= htmlspecialchars($L['username']) ?></span>
                        <input type="text" name="username" placeholder="<?= htmlspecialchars($L['username']) ?>" data-field="username" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['new password']) ?></span>
                        <input type="password" name="password" placeholder="<?= htmlspecialchars($L['new password']) ?>">
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['role']) ?></span>
                        <select name="role" data-field="role" required>
                            <option value="Chief Clerk"><?= htmlspecialchars($L['chief clerk']) ?></option>
                            <option value="Super Admin"><?= htmlspecialchars($L['super admin']) ?></option>
                        </select>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['department']) ?></span>
                        <select name="department" data-field="department" required>
                            <option value="" disabled selected><?= htmlspecialchars($L['department']) ?></option>
                            <?php foreach ($departmentKeys as $departmentKey) { ?>
                                <option value="<?= htmlspecialchars($lang['en'][$departmentKey], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($L[$departmentKey], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php } ?>
                        </select>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['status']) ?></span>
                        <select name="status" data-field="status" required>
                            <option value="Active"><?= htmlspecialchars($L['active']) ?></option>
                            <option value="Inactive"><?= htmlspecialchars($L['inactive']) ?></option>
                        </select>
                    </label>
                    <div class="field doc-upload" data-too-big="<?= htmlspecialchars($L['file_too_big']) ?>" data-wrong-type="<?= htmlspecialchars($L['photo_wrong_type']) ?>">
                        <span><?= htmlspecialchars($L['photo']) ?></span>
                        <div class="doc-upload-row">
                            <label class="doc-upload-button">
                                <i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i>
                                <?= htmlspecialchars($L['upload']) ?>
                                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" aria-label="<?= htmlspecialchars($L['choose_photo']) ?>">
                            </label>
                            <div class="doc-upload-file" hidden>
                                <i aria-hidden="true"></i>
                                <b></b>
                                <small></small>
                                <button type="button" aria-label="<?= htmlspecialchars($L['remove_file']) ?>">&#10005;</button>
                            </div>
                        </div>
                        <small class="doc-upload-hint"><?= htmlspecialchars($L['photo_types']) ?>. <?= htmlspecialchars($L['file_max']) ?></small>
                    </div>
                <label class="field">
                    <span><?= htmlspecialchars($L['worker ID']) ?></span>
                    <input type="text" name="worker_id" placeholder="<?= htmlspecialchars($L['worker ID']) ?>" data-field="worker_id" required>
                </label>
            <div class="form-buttons">
                <button type="submit" class="btnedit" name="update_user"><?= htmlspecialchars($L['update']) ?></button>
                <button type="button" onclick="window.location.href='user.php';" class="btncancel"><?= htmlspecialchars($L['cancel']) ?></button>
            </div>
            </form>
        </div>
        </div>
        </div>

            <nav class="pagination" aria-label="Pagination">
                <ul>
                    <?php if ($page > 1) { ?>
                         <li><a href="<?php echo htmlspecialchars($pageUrl($page - 1)); ?>">&laquo; <?= htmlspecialchars($L['previous']) ?></a></li>
                    <?php } ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                        <li class="<?php echo $i == $page ? 'active' : ''; ?>"><a <?= $i == $page ? 'aria-current="page"' : '' ?> href="<?php echo htmlspecialchars($pageUrl($i)); ?>"><?php echo $i; ?></a></li>
                    <?php } ?>
                    <?php if ($page < $total_pages) { ?>
                        <li><a href="<?php echo htmlspecialchars($pageUrl($page + 1)); ?>"><?= htmlspecialchars($L['next']) ?> &raquo;</a></li>
                    <?php } ?>
                </ul>
            </nav>
        </div>
    </main>
    </div>

    <script src="script.js"></script>
</body>
</html>