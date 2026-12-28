<?php
include("dbconn.php");
require_once __DIR__ . '/language.php';

$limit  = 10;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, ['', 'Ongoing', 'Completed'], true)) {
    $status = '';
}
$like   = "%$search%";

$where = "WHERE CONCAT_WS(' ', student_no, name, course, institution, department, DATE_FORMAT(start_date, '%d/%m/%Y'), DATE_FORMAT(end_date, '%d/%m/%Y'), status) LIKE ?
          AND (? = '' OR status = ?)";

$stmt = mysqli_prepare($dbconn, "SELECT COUNT(*) FROM students $where");
mysqli_stmt_bind_param($stmt, "sss", $like, $status, $status);
mysqli_stmt_execute($stmt);
$total_rows = mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];

$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

$stmt = mysqli_prepare($dbconn, "SELECT * FROM students $where ORDER BY student_id ASC LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, "sssii", $like, $status, $status, $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$filterUrl = function ($selectedStatus) use ($search) {
    return '?' . http_build_query([
        'search' => $search,
        'status' => $selectedStatus,
    ]);
};
$pageUrl = function ($selectedPage) use ($search, $status) {
    return '?' . http_build_query([
        'page' => $selectedPage,
        'search' => $search,
        'status' => $status,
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

    <?php if($_SESSION['role'] == 'Super Admin'){
        include 'includes/adminsidebar.php';
    } else if($_SESSION['role'] == 'Chief Clerk')
        include 'includes/sidebar.php';?>

    <main class="main-content" id="main" tabindex="-1">
        <div id="liststudents">
        <h1><?= htmlspecialchars($L['student list']) ?></h1>
        </div>
        <div class="toolbar">
            <div class="filter">
            <button class="filter-button" type="button" aria-label="<?= htmlspecialchars($L['filter_label']) ?>" aria-expanded="false" aria-controls="filterDropdown">
            <i class="fa-solid fa-sliders" style="color: #6b6b74;"></i>
            </button>
            <div id="filterDropdown" class="dropdown-content filter-dropdown">
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('')); ?>"><?= htmlspecialchars($L['all status']) ?></a>
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('Ongoing')); ?>"><?= htmlspecialchars($L['ongoing']) ?></a>
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('Completed')); ?>"><?= htmlspecialchars($L['completed']) ?></a>
            </div>
            </div>
            <button type="button" id="modalBtn" class="btnadd" data-modal-target="addStudentModal"><?= htmlspecialchars($L['add student']) ?></button>
            <details class="export-menu">
            <summary class="btnadd"><?= htmlspecialchars($L['download excel']) ?> &#9662;</summary>
            <div class="export-list">
            <a href="export.php?type=student"><?= htmlspecialchars($L['all status']) ?></a>
            <a href="export.php?type=student&status=Ongoing"><?= htmlspecialchars($L['ongoing']) ?></a>
            <a href="export.php?type=student&status=Completed"><?= htmlspecialchars($L['completed']) ?></a>
            </div>
            </details>
                <form method="get" class="search-bar">
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" name="search" aria-label="<?= htmlspecialchars($L['search']) ?>" placeholder="<?= htmlspecialchars($L['search']) ?>"
                        value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btnsearch"><?= htmlspecialchars($L['search']) ?></button>
                </form>
        </div>
        
        <div class="table-list" id="studentList">
            <table>
                <caption class="sr-only"><?= htmlspecialchars($L['student list']) ?></caption>
                <thead>
                    <tr>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['student no']) ?></th>
                        <th scope="col" class="table_th"><?= htmlspecialchars($L['name']) ?></th>
                        <th scope="col" class="table_th"><?= htmlspecialchars($L['institution']) ?></th>
                        <th scope="col" class="table_th"><?= htmlspecialchars($L['department']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['start date']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['end date']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['status']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['actions']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows === 0) { ?>
                    <tr><td colspan="8"><?= htmlspecialchars($L['no record found']) ?></td></tr>
                    <?php } ?>
                    <?php while($info = $result->fetch_assoc()) { ?>
                    <tr>
                        <td class="table_td center"><?php echo htmlspecialchars($info['student_no']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($info['name']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($info['institution']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($L[$info['department']] ?? $info['department']); ?></td>
                        <td class="table_td nowrap center"><?php echo date('d/m/Y', strtotime($info['start_date'])); ?></td>
                        <td class="table_td nowrap center"><?php echo date('d/m/Y', strtotime($info['end_date'])); ?></td>
                        <td class="table_td center">
                        <?php if ($info['status'] == 'Ongoing'): ?>
                            <span class="status-badge ongoing"><?= htmlspecialchars($L['ongoing']) ?></span>
                        <?php elseif ($info['status'] == 'Completed'): ?>
                            <span class="status-badge completed"><?= htmlspecialchars($L['completed']) ?></span>
                        <?php endif; ?>
                        </td>
                        <td class="center">
                            <div class="action-icons">
                                <a href="#" class="icon-edit open-modal" data-modal-target="studentDetailsModal" title="<?= htmlspecialchars($L['view']) ?>" aria-label="<?= htmlspecialchars($L['view']) ?> <?= htmlspecialchars($info['name']) ?>"
                                    data-name="<?php echo htmlspecialchars($info['name']); ?>"
                                    data-student_no="<?php echo htmlspecialchars($info['student_no']); ?>"
                                    data-ic_no="<?php echo htmlspecialchars($info['ic_no']); ?>"
                                    data-course="<?php echo htmlspecialchars($info['course']); ?>"
                                    data-institution="<?php echo htmlspecialchars($info['institution']); ?>"
                                    data-department="<?php echo htmlspecialchars($L[$info['department']] ?? $info['department']); ?>"
                                    data-phone="<?php echo htmlspecialchars($info['phone']); ?>"
                                    data-email="<?php echo htmlspecialchars($info['email']); ?>"
                                    data-supervisor="<?php echo htmlspecialchars($info['supervisor']); ?>"
                                    data-start_date="<?php echo htmlspecialchars($info['start_date']); ?>"
                                    data-end_date="<?php echo htmlspecialchars($info['end_date']); ?>"
                                    data-status="<?php echo htmlspecialchars($info['status']); ?>"
                                    data-photo="<?php echo htmlspecialchars($info['photo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-eye" style="color: #6b6b74;"></i></a>
                                <a href="#" class="icon-edit open-modal" data-modal-target="studentEditModal" title="<?= htmlspecialchars($L['edit']) ?>" aria-label="<?= htmlspecialchars($L['edit']) ?> <?= htmlspecialchars($info['name']) ?>"
                                    data-student_id="<?php echo (int)$info['student_id']; ?>"
                                    data-name="<?php echo htmlspecialchars($info['name']); ?>"
                                    data-ic_no="<?php echo htmlspecialchars($info['ic_no']); ?>"
                                    data-student_no="<?php echo htmlspecialchars($info['student_no']); ?>"
                                    data-phone="<?php echo htmlspecialchars($info['phone']); ?>"
                                    data-institution="<?php echo htmlspecialchars($info['institution']); ?>"
                                    data-email="<?php echo htmlspecialchars($info['email']); ?>"
                                    data-course="<?php echo htmlspecialchars($info['course']); ?>"
                                    data-supervisor="<?php echo htmlspecialchars($info['supervisor']); ?>"
                                    data-start_date="<?php echo htmlspecialchars($info['start_date']); ?>"
                                    data-end_date="<?php echo htmlspecialchars($info['end_date']); ?>"
                                    data-status="<?php echo htmlspecialchars($info['status']); ?>"
                                    data-photo="<?php echo htmlspecialchars($info['photo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-department="<?php echo htmlspecialchars($info['department']); ?>"><i class="fa-solid fa-pencil" style="color: #2563eb;"></i></a>
                                <form method="POST" action="action.php"
                                data-confirm="<?= htmlspecialchars(sprintf($L['confirm delete student'], $info['name'])) ?>"
                                data-yes="<?= htmlspecialchars($L['delete']) ?>"
                                data-no="<?= htmlspecialchars($L['cancel']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete" value="<?php echo $info['student_id']; ?>">
                                    <button type="submit" class="icon-delete" title="<?= htmlspecialchars($L['delete']) ?>" aria-label="<?= htmlspecialchars($L['delete']) ?> <?= htmlspecialchars($info['name']) ?>"><i class="fa-solid fa-trash" style="color: #dc2626;"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            
            <div id="addStudentModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="addStudentModalTitle">
                <div class="modal-content">
                <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
                <div class="wrapper">
                    <div class="form-wrapper">
                        <h2 class="dialog-title" id="addStudentModalTitle"><?= htmlspecialchars($L['add student']) ?></h2>
                        <form method="POST" action="action.php" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                                <button type="button" class="photo-preview-button" aria-label="<?= htmlspecialchars($L['crop_adjust']) ?>" hidden>
                                <img class="photo-preview" alt="<?= htmlspecialchars($L['photo']) ?>">
                                <span><?= htmlspecialchars($L['crop_click']) ?></span>
                            </button>
                            <label class="field">
                                <span><?= htmlspecialchars($L['name']) ?></span>
                                <input type="text" name="name" placeholder="<?= htmlspecialchars($L['name']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['ic no']) ?></span>
                                <input type="text" name="ic_no" placeholder="YYMMDD-PB-####"  maxlength="14" oninput="formatIC(this)" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['student no']) ?></span>
                                <input type="text" name="student_no" placeholder="<?= htmlspecialchars($L['student no']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['phone']) ?></span>
                                <input type="text" name="phone" placeholder="XXX-XXXX XXXX" maxlength="13" oninput="formatPhone(this)" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['institution']) ?></span>
                                <input type="text" name="institution" placeholder="<?= htmlspecialchars($L['institution']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['email']) ?></span>
                                <input type="email" name="email" placeholder="<?= htmlspecialchars($L['email']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['course']) ?></span>
                                <input type="text" name="course" placeholder="<?= htmlspecialchars($L['course']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['supervisor']) ?></span>
                                <input type="text" name="supervisor" placeholder="<?= htmlspecialchars($L['supervisor']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['start date']) ?></span>
                                <input type="date" name="start_date" placeholder="<?= htmlspecialchars($L['start date']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['end date']) ?></span>
                                <input type="date" name="end_date" placeholder="<?= htmlspecialchars($L['end date']) ?>" required>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['status']) ?></span>
                                <select name="status" required>
                                    <option value="" disabled selected><?= htmlspecialchars($L['status']) ?></option>
                                    <option value="Ongoing"><?= htmlspecialchars($L['ongoing']) ?></option>
                                    <option value="Completed"><?= htmlspecialchars($L['completed']) ?></option>
                                </select>
                            </label>
                            <label class="field">
                                <span><?= htmlspecialchars($L['department']) ?></span>
                                <select name="department" required>
                                    <option value="" disabled selected><?= htmlspecialchars($L['department']) ?></option>
                                    <?php foreach ($departmentKeys as $departmentKey) { ?>
                                        <option value="<?= htmlspecialchars($departmentKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($L[$departmentKey] ?? $departmentKey, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php } ?>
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
                                <button type="button" onclick="showToast(addcancelMsg)" class="btncancel" id="cancelModalBtn"><?= htmlspecialchars($L['cancel']) ?></button>
                                <button type="submit" class="btnadd2" name="add"><?= htmlspecialchars($L['add']) ?></button>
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

             <div id="studentDetailsModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="studentDetailsModalTitle">
                <div class="modal-content">
                    <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
                    <div class="wrapper">
                        <div class="form-wrapper">
                            <h2 class="dialog-title" id="studentDetailsModalTitle"><?= htmlspecialchars($L['student details']) ?></h2>
                            <div class="student-details-profile">
                                <div class="student-details-photo">
                                    <img data-field="photo" alt="Student photo" hidden>
                                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                                </div>
                                <div class="student-details-identity">
                                    <span class="student-details-label"><?= htmlspecialchars($L['student number']) ?></span>
                                    <strong data-field="student_no"></strong>
                                    <span class="student-details-label"><?= htmlspecialchars($L['full name']) ?></span>
                                    <strong data-field="name"></strong>
                                </div>
                            </div>
                            <div class="details">
                                <section class="details-section">
                                    <h2><?= htmlspecialchars($L['personal information']) ?></h2>
                                    <div class="details-grid">
                                        <p><b><?= htmlspecialchars($L['ic no']) ?></b><span data-field="ic_no"></span></p>
                                    </div>
                                </section>
                                <section class="details-section">
                                    <h2><?= htmlspecialchars($L['placement details']) ?></h2>
                                    <div class="details-grid">
                                        <p><b><?= htmlspecialchars($L['course']) ?></b><span data-field="course"></span></p>
                                        <p><b><?= htmlspecialchars($L['institution']) ?></b><span data-field="institution"></span></p>
                                        <p><b><?= htmlspecialchars($L['department']) ?></b><span data-field="department"></span></p>
                                    </div>
                                </section>
                                <section class="details-section">
                                    <h2><?= htmlspecialchars($L['contact details']) ?></h2>
                                    <div class="details-grid">
                                        <p><b><?= htmlspecialchars($L['phone']) ?></b><span data-field="phone"></span></p>
                                        <p><b><?= htmlspecialchars($L['email']) ?></b><span data-field="email"></span></p>
                                        <p><b><?= htmlspecialchars($L['supervisor']) ?></b><span data-field="supervisor"></span></p>
                                    </div>
                                </section>
                                <section class="details-section">
                                    <h2><?= htmlspecialchars($L['internship period']) ?></h2>
                                    <div class="details-grid">
                                        <p><b><?= htmlspecialchars($L['start date']) ?></b><span data-field="start_date"></span></p>
                                        <p><b><?= htmlspecialchars($L['end date']) ?></b><span data-field="end_date"></span></p>
                                        <p><b><?= htmlspecialchars($L['status']) ?></b><span data-field="status"></span></p>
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

        <div id="studentEditModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="studentEditModalTitle">
            <div class="modal-content">
            <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
            <div class="wrapper">
            <div class="form-wrapper">
                <h2 class="dialog-title" id="studentEditModalTitle"><?= htmlspecialchars($L['edit student']) ?></h2>
                    <form method="POST" action="action.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="student_id" data-field="student_id">
                        <button type="button" class="photo-preview-button" aria-label="<?= htmlspecialchars($L['crop_adjust']) ?>" hidden>
                        <img class="photo-preview" alt="<?= htmlspecialchars($L['photo']) ?>">
                        <span><?= htmlspecialchars($L['crop_click']) ?></span>
                    </button>
                    <label class="field">
                        <span><?= htmlspecialchars($L['name']) ?></span>
                        <input type="text" name="name" placeholder="<?= htmlspecialchars($L['name']) ?>" data-field="name" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['ic no']) ?></span>
                        <input type="text" name="ic_no" placeholder="YYMMDD-PB-####"  maxlength="14" oninput="formatIC(this)" data-field="ic_no" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['student no']) ?></span>
                        <input type="text" name="student_no" placeholder="<?= htmlspecialchars($L['student no']) ?>" data-field="student_no" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['phone']) ?></span>
                        <input type="text" name="phone" placeholder="XXX-XXXX XXXX" maxlength="13" oninput="formatPhone(this)" data-field="phone" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['institution']) ?></span>
                        <input type="text" name="institution" placeholder="<?= htmlspecialchars($L['institution']) ?>" data-field="institution" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['email']) ?></span>
                        <input type="email" name="email" placeholder="<?= htmlspecialchars($L['email']) ?>" data-field="email" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['course']) ?></span>
                        <input type="text" name="course" placeholder="<?= htmlspecialchars($L['course']) ?>" data-field="course" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['supervisor']) ?></span>
                        <input type="text" name="supervisor" placeholder="<?= htmlspecialchars($L['supervisor']) ?>" data-field="supervisor" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['start date']) ?></span>
                        <input type="date" name="start_date" placeholder="<?= htmlspecialchars($L['start date']) ?>" data-field="start_date" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['end date']) ?></span>
                        <input type="date" name="end_date" placeholder="<?= htmlspecialchars($L['end date']) ?>" data-field="end_date" required>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['status']) ?></span>
                        <select name="status" data-field="status" required>
                            <option value="" disabled><?= htmlspecialchars($L['status']) ?></option>
                            <option value="Ongoing"><?= htmlspecialchars($L['ongoing']) ?></option>
                            <option value="Completed"><?= htmlspecialchars($L['completed']) ?></option>
                        </select>
                    </label>
                    <label class="field">
                        <span><?= htmlspecialchars($L['department']) ?></span>
                        <select name="department" data-field="department" required>
                            <option value="" disabled selected><?= htmlspecialchars($L['department']) ?></option>
                            <?php foreach ($departmentKeys as $departmentKey) { ?>
                            <option value="<?= htmlspecialchars($departmentKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($L[$departmentKey] ?? $departmentKey, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php } ?>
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
                <button type="submit" class="btnedit" name="update"><?= htmlspecialchars($L['update']) ?></button>
                <button type="button" onclick="showToast(editcancelMsg, true)" class="btncancel" id="cancelEditModalBtn"><?= htmlspecialchars($L['cancel']) ?></button>
        </div>
            </form>
        </div>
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