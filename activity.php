<?php
include("dbconn.php");
session_start();
if (($_SESSION['role'] ?? '') !== 'Super Admin') {
    header("Location: login.php");
    exit;
}
$limit  = 10;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$search = trim($_GET['search'] ?? '');
$role     = $_GET['role'] ?? '';
$activity = $_GET['activity'] ?? '';

if (!in_array($role, ['', 'Chief Clerk', 'Super Admin'], true)) {
    $role = '';
}
if (!in_array($activity, ['', 'Add', 'Update', 'Delete', 'Create'], true)) {
    $activity = '';
}

$like = "%$search%";

$from  = "FROM activity_logs a";
$where = "WHERE CONCAT_WS(' ', a.log_id, a.worker_id, a.username, a.role, a.activity, a.description, DATE_FORMAT(a.created_at, '%d/%m/%Y %H:%i')) LIKE ?
          AND (? = '' OR a.role = ?)
          AND (? = '' OR a.activity LIKE CONCAT('%', ?, '%'))";
// If activity column stores e.g. "Add Student", use this line instead:
// AND (? = '' OR a.activity LIKE CONCAT(?, '%'))

// COUNT
$stmt = mysqli_prepare($dbconn, "SELECT COUNT(*) $from $where");
mysqli_stmt_bind_param($stmt, "sssss", $like, $role, $role, $activity, $activity);
mysqli_stmt_execute($stmt);
$total_rows = mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0];

$total_pages = max(1, ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

// SELECT
$stmt = mysqli_prepare($dbconn, "SELECT a.* $from $where ORDER BY a.log_id DESC LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($stmt, "sssssii", $like, $role, $role, $activity, $activity, $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// One URL helper that keeps search + role + activity together
$url = function (array $changes) use ($search, $role, $activity) {
    return '?' . http_build_query(array_merge([
        'search'   => $search,
        'role'     => $role,
        'activity' => $activity,
        'page'     => 1,
    ], $changes));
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
        <?php include 'includes/adminsidebar.php';?>

    <?php    
    $activityOptions = [
    ''       => $L['all activities'],
    'Add'    => $L['add'],
    'Update' => $L['update'],
    'Delete' => $L['delete'],
    'Create' => $L['create'],
    ];
    $roleOptions = [
    ''            => $L['all roles'] ?? 'All Roles',
    'Chief Clerk' => 'Chief Clerk',
    'Super Admin' => 'Super Admin',
    ];
    ?>
        <main class="main-content" id="main" tabindex="-1">
            <div class="page-heading">
                <h1><?= htmlspecialchars($L['activity logs']) ?></h1>
            </div>
            <div class="toolbar">
                <div class="filter">
                    <button class="filter-button" type="button" aria-label="<?= htmlspecialchars($L['filter_label']) ?>" aria-expanded="false" aria-controls="filterDropdown">
                        <i class="fa-solid fa-sliders" style="color: #6b6b74;"></i>
                    </button>
                    <div id="filterDropdown" class="dropdown-content filter-dropdown">

                        <span class="dropdown-label"><?= htmlspecialchars($L['activity']) ?></span>
                        <?php foreach ($activityOptions as $val => $label) { ?>
                            <a class="dropdown-item <?= $activity === $val ? 'active' : '' ?>"
                               href="<?= htmlspecialchars($url(['activity' => $val])) ?>"><?= htmlspecialchars($label) ?></a>
                        <?php } ?>

                        <span class="dropdown-label"><?= htmlspecialchars($L['role']) ?></span>
                        <?php foreach ($roleOptions as $val => $label) { ?>
                            <a class="dropdown-item <?= $role === $val ? 'active' : '' ?>"
                               href="<?= htmlspecialchars($url(['role' => $val])) ?>"><?= htmlspecialchars($label) ?></a>
                        <?php } ?>
                    </div>
                </div>
                <details class="export-menu">
                <summary class="btnadd"><?= htmlspecialchars($L['download excel']) ?> &#9662;</summary>
                <div class="export-list">
                <a href="export.php?type=activity&range=today"><?= htmlspecialchars($L['today']) ?></a>
                <a href="export.php?type=activity&range=month"><?= htmlspecialchars($L['this month']) ?></a>
                <a href="export.php?type=activity&range=all"><?= htmlspecialchars($L['all activity']) ?></a>
                </div>
                </details>
                <form method="get" class="search-bar">
                    <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
                    <input type="hidden" name="activity" value="<?= htmlspecialchars($activity) ?>">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" name="search" aria-label="<?= htmlspecialchars($L['search']) ?>" placeholder="<?= htmlspecialchars($L['search']) ?>"
                        value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btnsearch"><?= htmlspecialchars($L['search']) ?></button>
                </form>
            </div>
            <div class="table-list" id="activityList">
                <table>
                <caption class="sr-only"><?= htmlspecialchars($L['activity logs']) ?></caption>
                    <thead>
                        <tr>
                            <th scope="col" class="table_th center"><?= htmlspecialchars($L['activity ID']) ?></th>
                            <th scope="col" class="table_th center"><?= htmlspecialchars($L['worker ID']) ?></th>
                            <th scope="col" class="table_th"><?= htmlspecialchars($L['username']) ?></th>
                            <th scope="col" class="table_th center"><?= htmlspecialchars($L['role']) ?></th>
                            <th scope="col" class="table_th"><?= htmlspecialchars($L['description']) ?></th>
                            <th scope="col" class="table_th center"><?= htmlspecialchars($L['date']) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows === 0) { ?>
                        <tr><td colspan="6"><?= htmlspecialchars($L['no record found']) ?></td></tr>
                        <?php } ?>
                        <?php while ($info = $result->fetch_assoc()) { ?>
                        <?php
                        $description = htmlspecialchars($info['description'], ENT_QUOTES, 'UTF-8');
                        $description = preg_replace_callback('/\[\[(.*?)\]\]/', function ($matches) {
                            return '<strong>' . $matches[1] . '</strong>';
                        }, $description);
                        ?>
                        <tr>
                            <td class="table_td center"><?= htmlspecialchars($info['log_id']) ?></td>
                            <td class="table_td center"><?= htmlspecialchars($info['worker_id']) ?></td>
                            <td class="table_td"><?= htmlspecialchars($info['username']) ?></td>
                            <td class="table_td center"><?= htmlspecialchars($info['role']) ?></td>
                            <td class="table_td"><?= $description ?></td>
                            <td class="table_td center"><?= date('d/m/Y H:i', strtotime($info['created_at'])) ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <nav class="pagination" aria-label="Pagination">
                    <ul>
                    <?php if ($page > 1) { ?>
                        <li><a href="<?= htmlspecialchars($url(['page' => $page - 1])) ?>">&laquo; <?= htmlspecialchars($L['previous']) ?></a></li>
                    <?php } ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                        <li class="<?= $i == $page ? 'active' : '' ?>"><a <?= $i == $page ? 'aria-current="page"' : '' ?> href="<?= htmlspecialchars($url(['page' => $i])) ?>"><?= $i ?></a></li>
                    <?php } ?>
                    <?php if ($page < $total_pages) { ?>
                        <li><a href="<?= htmlspecialchars($url(['page' => $page + 1])) ?>"><?= htmlspecialchars($L['next']) ?> &raquo;</a></li>
                    <?php } ?>
                    </ul>
                </nav>
            </div>
        </main>

    </div>
    <script src="script.js"></script>
    </body>
</html>