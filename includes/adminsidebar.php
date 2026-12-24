<?php /** @var array $L */ ?>
<?php $current = basename($_SERVER['PHP_SELF']); ?>

<aside class="sidebar">
    <div class="sidebar-header">
        <img src="images/MPSLogo.png" class="header-logo" alt="MPS Logo">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="<?= htmlspecialchars($L['toggle_menu']) ?>" aria-expanded="true">
            <i aria-hidden="true" class="fa-solid fa-bars"></i>
        </button>
    </div>

    <nav class="sidebar-content" aria-label="<?= htmlspecialchars($L['main_menu']) ?>">
        <ul class="menu-list">
            <li class="menu-item">
                <a href="adminindex.php" class="menu-link <?= $current == 'adminindex.php' ? 'active' : '' ?>" <?= $current == 'adminindex.php' ? 'aria-current="page"' : '' ?> title="<?= htmlspecialchars($L['dashboard']) ?>">
                    <i aria-hidden="true" class="fa-solid fa-house"></i>
                    <span class="menu-text"><?= htmlspecialchars($L['dashboard']) ?></span>
                </a>
            </li>
            <li class="menu-item">
                <a href="students.php" class="menu-link <?= $current == 'students.php' ? 'active' : '' ?>" <?= $current == 'students.php' ? 'aria-current="page"' : '' ?> title="<?= htmlspecialchars($L['students']) ?>">
                    <i aria-hidden="true" class="fa-solid fa-user-graduate"></i>
                    <span class="menu-text"><?= htmlspecialchars($L['students']) ?></span>
                </a>
            </li>
            <li class="menu-item">
                <a href="user.php" class="menu-link <?= $current == 'user.php' ? 'active' : '' ?>" <?= $current == 'user.php' ? 'aria-current="page"' : '' ?> title="<?= htmlspecialchars($L['users']) ?>">
                    <i aria-hidden="true" class="fa-solid fa-users"></i>
                    <span class="menu-text"><?= htmlspecialchars($L['users']) ?></span>
                </a>
            </li>
            <li class="menu-item">
                <a href="activity.php" class="menu-link <?= $current == 'activity.php' ? 'active' : '' ?>" <?= $current == 'activity.php' ? 'aria-current="page"' : '' ?> title="<?= htmlspecialchars($L['activity logs']) ?>">
                    <i aria-hidden="true" class="fa-solid fa-clipboard-list"></i>
                    <span class="menu-text"><?= htmlspecialchars($L['activity logs']) ?></span>
                </a>
            </li>
        </ul>

        <ul class="menu-list logout-list">
            <li class="menu-item">
                <a href="logout.php" class="menu-link" title="<?= htmlspecialchars($L['logout']) ?>">
                    <i aria-hidden="true" class="fa-solid fa-right-from-bracket" style="color: #dc2626;"></i>
                    <span class="menu-text"><?= htmlspecialchars($L['logout']) ?></span>
                </a>
            </li>
        </ul>
    </nav>
</aside>

<script>
    document.getElementById('sidebarToggle').addEventListener('click', function () {
        const collapsed = document.querySelector('.sidebar').classList.toggle('collapsed');
        this.setAttribute('aria-expanded', String(!collapsed));
    });
</script>