<?php
include("dbconn.php");
date_default_timezone_set('Asia/Kuala_Lumpur');
$limit  = 5;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = trim($_GET['search'] ?? '');
$type   = $_GET['type'] ?? '';
if (!in_array($type, ['', 'MC', 'Leave'], true)) {
    $type = '';
}
$like   = "%$search%";

$from  = "FROM leave_mc l JOIN students s ON s.student_id = l.student_id";
$where = "WHERE CONCAT_WS(' ', l.leave_mc_id, s.student_no, s.name, s.department, l.type, DATE_FORMAT(l.start_date, '%d/%m/%Y'), DATE_FORMAT(l.end_date, '%d/%m/%Y'), l.remarks) LIKE ?
          AND (? = '' OR l.type = ?)";

$stmt = mysqli_prepare($dbconn, "SELECT COUNT(*) $from $where");
mysqli_stmt_bind_param($stmt, "sss", $like, $type, $type);
mysqli_stmt_execute($stmt);
$total_rows = mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];

$total_pages = max(1, ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

$stmt = mysqli_prepare($dbconn, "SELECT l.*, s.student_no, s.name, s.department $from $where ORDER BY l.start_date DESC LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, "sssii", $like, $type, $type, $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// dashboard card counts
$counts = mysqli_fetch_assoc(mysqli_query($dbconn,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(type = 'MC'), 0) AS mc,
            COALESCE(SUM(type = 'Leave'), 0) AS leave_count
     FROM leave_mc"));


$students = mysqli_query($dbconn, "SELECT student_id, student_no, name FROM students ORDER BY name");

$filterUrl = function ($selectedType) use ($search) {
    return '?' . http_build_query([
        'search' => $search,
        'type' => $selectedType,
    ]);
};
$pageUrl = function ($selectedPage) use ($search, $type) {
    return '?' . http_build_query([
        'page' => $selectedPage,
        'search' => $search,
        'type' => $type,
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
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="layout">
    <?php include 'includes/header.php';?>
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content" id="main" tabindex="-1">

        <div class="page-heading">
            <h1><?= htmlspecialchars($L['leave_mc record']) ?></h1>
        </div>

        <div class="cards">
            <div class="dash-card total">
                <i class="fa-solid fa-users"></i>
                <h2><?php echo (int)$counts['total']; ?></h2>
                <h5><?= htmlspecialchars($L['total records']) ?></h5>
            </div>
            <div class="dash-card mc">
                <i class="fa-solid fa-user-doctor"></i>
                <h2><?php echo (int)$counts['mc']; ?></h2>
                <h5><?= htmlspecialchars($L['mc']) ?></h5>
            </div>
            <div class="dash-card onleave">
                <i class="fa-solid fa-user-xmark"></i>
                <h2><?php echo (int)$counts['leave_count']; ?></h2>
                <h5><?= htmlspecialchars($L['leave']) ?></h5>
            </div>
        </div>

        <div class="toolbar">
            <div class="filter">
            <button class="filter-button" type="button" aria-label="<?= htmlspecialchars($L['filter_label']) ?>" aria-expanded="false" aria-controls="filterDropdown">
            <i class="fa-solid fa-sliders" style="color: #6b6b74;"></i>
            </button>
            <div id="filterDropdown" class="dropdown-content filter-dropdown">
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('')); ?>"><?= htmlspecialchars($L['all leave types']) ?></a>
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('MC')); ?>"><?= htmlspecialchars($L['mc']) ?></a>
            <a class="dropdown-item" href="<?php echo htmlspecialchars($filterUrl('Leave')); ?>"><?= htmlspecialchars($L['leave']) ?></a>
            </div>
            </div>
            <button type="button" id="modalBtn" class="btnadd"><?= htmlspecialchars($L['add mc_leave']) ?></button>
            <details class="export-menu">
            <summary class="btnadd"><?= htmlspecialchars($L['download excel']) ?> &#9662;</summary>
            <div class="export-list">
            <a href="export.php?type=leave&range=today"><?= htmlspecialchars($L['today']) ?></a>
            <a href="export.php?type=leave&range=month"><?= htmlspecialchars($L['this month']) ?></a>
            </div>
            </details>
            <form method="get" class="search-bar">
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="search" aria-label="<?= htmlspecialchars($L['search']) ?>" placeholder="<?= htmlspecialchars($L['search']) ?>"
                    value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btnsearch"><?= htmlspecialchars($L['search']) ?></button>
            </form>
        </div>


        <div class="table-list" id="studentList">
            <table>
                <caption class="sr-only"><?= htmlspecialchars($L['leave_mc record']) ?></caption>
                <thead>
                    <tr>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['student ID']) ?></th>
                        <th scope="col" class="table_th"><?= htmlspecialchars($L['name']) ?></th>
                        <th scope="col" class="table_th"><?= htmlspecialchars($L['department']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['leave type']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['start date']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['end date']) ?></th>
                        <th scope="col" class="table_th"><?= htmlspecialchars($L['remarks']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['Document']) ?></th>
                        <th scope="col" class="table_th center"><?= htmlspecialchars($L['actions']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows === 0) { ?>
                    <tr><td colspan="9"><?= htmlspecialchars($L['no record found']) ?></td></tr>
                    <?php } ?>
                    <?php while ($info = $result->fetch_assoc()) { ?>
                    <tr>
                        <td class="table_td center"><?php echo htmlspecialchars($info['student_no']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($info['name']); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($L[$info['department']] ?? $info['department']); ?></td>
                        <td class="table_td center">
                        <?php if ($info['type'] == 'MC'): ?>
                            <span class="status-badge mc"><?= htmlspecialchars($L['mc']) ?></span>
                        <?php elseif ($info['type'] == 'Leave'): ?>
                            <span class="status-badge leave"><?= htmlspecialchars($L['leave']) ?></span>
                        <?php endif; ?></td>
                        <td class="table_td center"><?php echo date('d/m/Y', strtotime($info['start_date'])); ?></td>
                        <td class="table_td center"><?php echo date('d/m/Y', strtotime($info['end_date'])); ?></td>
                        <td class="table_td"><?php echo htmlspecialchars($info['remarks']); ?></td>
                        <td class="table_td center">
                        <?php if (!empty($info['document'])): ?>
                           <a href="view_document.php?id=<?= (int)$info['leave_mc_id'] ?>" target="_blank">
                                <i class="fa-solid fa-file"></i> <?= htmlspecialchars($L['view']) ?>
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                        </td>
                        <td class="table_td center">
                            <div class="action-icons">
                                <a href="#" class="icon-edit open-modal" data-modal-target="leaveEditModal" title="<?= htmlspecialchars($L['edit']) ?>" aria-label="<?= htmlspecialchars($L['edit']) ?> <?= htmlspecialchars($info['name']) ?>"
                                    data-leave_mc_id="<?php echo (int)$info['leave_mc_id']; ?>"
                                    data-type="<?php echo htmlspecialchars($info['type']); ?>"
                                    data-start_date="<?php echo htmlspecialchars($info['start_date']); ?>"
                                    data-end_date="<?php echo htmlspecialchars($info['end_date']); ?>"
                                    data-remarks="<?php echo htmlspecialchars($info['remarks'], ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-pencil" style="color: #2563eb;"></i></a>
                                <form method="POST" action="action.php"
                                data-confirm="<?= htmlspecialchars(sprintf($L['confirm delete leave'], $info['name'])) ?>"
                                data-yes="<?= htmlspecialchars($L['delete']) ?>"
                                data-no="<?= htmlspecialchars($L['cancel']) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_leave" value="<?php echo (int)$info['leave_mc_id']; ?>">
                                <button type="submit" class="icon-delete" title="<?= htmlspecialchars($L['delete']) ?>" aria-label="<?= htmlspecialchars($L['delete']) ?> <?= htmlspecialchars($info['name']) ?>"><i class="fa-solid fa-trash" style="color: #dc2626;"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>

            <div id="myModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="myModalTitle">
                <div class="modal-content">
                    <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
                    <div class="wrapper">
                        <div class="form-wrapper">
                            <h2 class="dialog-title" id="myModalTitle"><?= htmlspecialchars($L['add student mc_leave']) ?></h2>
                            <form method="POST" action="action.php" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <div class="field">
                                    <label for="studentSelect"><?= htmlspecialchars($L['student']) ?></label>
                                    <select name="student_id" id="studentSelect" required>
                                        <option value=""><?= htmlspecialchars($L['choose student']) ?></option>
                                        <?php while ($st = mysqli_fetch_assoc($students)) { ?>
                                        <option value="<?php echo (int)$st['student_id']; ?>">
                                            <?php echo htmlspecialchars($st['student_no'] . ' - ' . $st['name']); ?>
                                        </option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <label class="field">
                                    <span><?= htmlspecialchars($L['leave type']) ?></span>
                                    <select name="type" required>
                                        <option value="" disabled selected><?= htmlspecialchars($L['leave type']) ?></option>
                                        <option value="Leave"><?= htmlspecialchars($L['leave']) ?></option>
                                        <option value="MC"><?= htmlspecialchars($L['mc']) ?></option>
                                    </select>
                                </label>
                                <label class="field">
                                    <span><?= htmlspecialchars($L['start date']) ?></span>
                                    <input type="date" name="start_date" required>
                                </label>
                                <label class="field">
                                    <span><?= htmlspecialchars($L['end date']) ?></span>
                                    <input type="date" name="end_date" required>
                                </label>
                                <label class="field">
                                    <span><?= htmlspecialchars($L['remarks']) ?></span>
                                    <input type="text" name="remarks" placeholder="<?= htmlspecialchars($L['remarks']) ?>" required>
                                </label>
                                <div class="field doc-upload" data-too-big="<?= htmlspecialchars($L['file_too_big']) ?>" data-wrong-type="<?= htmlspecialchars($L['file_wrong_type']) ?>">
                                <span><?= htmlspecialchars($L['document']) ?></span>
                                    <div class="doc-upload-row">
                                        <label class="doc-upload-button">
                                            <i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i>
                                            <?= htmlspecialchars($L['upload']) ?>
                                            <input type="file" name="document" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                        </label>
                                        <div class="doc-upload-file" hidden>
                                            <i aria-hidden="true"></i>
                                            <b></b>
                                            <small></small>
                                            <button type="button" aria-label="<?= htmlspecialchars($L['remove_file']) ?>">&#10005;</button>
                                        </div>
                                    </div>
                                    <small class="doc-upload-hint"><?= htmlspecialchars($L['file_types']) ?>. <?= htmlspecialchars($L['file_max']) ?></small>
                                </div>
                                <div class="form-buttons">
                                    <button type="button" class="btncancel" id="cancelModalBtn" onclick="showToast(msgText.leave_cancel)"><?= htmlspecialchars($L['cancel']) ?></button>
                                    <button type="submit" class="btnadd2" name="add_leave"><?= htmlspecialchars($L['add']) ?></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div id="leaveEditModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="leaveEditModalTitle">
                <div class="modal-content">
                    <button type="button" class="close" aria-label="<?= htmlspecialchars($L['close_dialog']) ?>">&times;</button>
                    <div class="wrapper">
                        <div class="form-wrapper">
                            <h2 class="dialog-title" id="leaveEditModalTitle"><?= htmlspecialchars($L['edit leave_mc record']) ?></h2>
                            <form method="POST" action="action.php" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="leave_mc_id" data-field="leave_mc_id">
                                <label class="field">
                                    <span><?= htmlspecialchars($L['leave type']) ?></span>
                                    <select name="type" data-field="type" required>
                                        <option value="Leave"><?= htmlspecialchars($L['leave']) ?></option>
                                        <option value="MC"><?= htmlspecialchars($L['mc']) ?></option>
                                    </select>
                                </label>
                                <label class="field">
                                    <span><?= htmlspecialchars($L['start date']) ?></span>
                                    <input type="date" name="start_date" data-field="start_date" required>
                                </label>
                                <label class="field">
                                    <span><?= htmlspecialchars($L['end date']) ?></span>
                                    <input type="date" name="end_date" data-field="end_date" required>
                                </label>
                                <label class="field">
                                    <span><?= htmlspecialchars($L['remarks']) ?></span>
                                    <input type="text" name="remarks" data-field="remarks" placeholder="<?= htmlspecialchars($L['remarks']) ?>" required>
                                </label>
                                <div class="field doc-upload" data-too-big="<?= htmlspecialchars($L['file_too_big']) ?>" data-wrong-type="<?= htmlspecialchars($L['file_wrong_type']) ?>">
                                <span><?= htmlspecialchars($L['document']) ?></span>
                                    <div class="doc-upload-row">
                                        <label class="doc-upload-button">
                                            <i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i>
                                            <?= htmlspecialchars($L['upload']) ?>
                                            <input type="file" name="document" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                        </label>
                                        <div class="doc-upload-file" hidden>
                                            <i aria-hidden="true"></i>
                                            <b></b>
                                            <small></small>
                                            <button type="button" aria-label="<?= htmlspecialchars($L['remove_file']) ?>">&#10005;</button>
                                        </div>
                                    </div>
                                    <small class="doc-upload-hint"><?= htmlspecialchars($L['file_types']) ?>. <?= htmlspecialchars($L['file_max']) ?></small>
                                </div>
                                <div class="form-buttons">
                                    <button type="button" class="btncancel" id="cancelEditModalBtn" onclick="showToast(editcancelMsg, true)"><?= htmlspecialchars($L['cancel']) ?></button>
                                    <button type="submit" class="btnadd2" name="update_leave"><?= htmlspecialchars($L['save']) ?></button>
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

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="script.js"></script>
<script>
    const tomSelectPlaceholder = <?= json_encode($L['search student'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const tomSelectNoResults = <?= json_encode($L['no results found'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    new TomSelect("#studentSelect", {
        placeholder: tomSelectPlaceholder,
        maxOptions: null,
        render: {
            no_results: function(data, escape) {
                return '<div class="no-results">' + escape(tomSelectNoResults) + '</div>';
            }
        }
    });
</script>
</body>
</html>
