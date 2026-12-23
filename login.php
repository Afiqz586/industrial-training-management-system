<?php
session_start();
$loginError = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['en', 'bm'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

$currentLang = $_SESSION['lang'] ?? 'en';
include 'language.php';
$L = $lang[$currentLang] ?? $lang['en'];
$languageLabel = $currentLang === 'bm' ? 'BM' : 'EN';
$htmlLang = $currentLang === 'bm' ? 'ms' : 'en';
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($htmlLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($L['log in'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="login">
    <div class="filter login-language-selector">
        <button class="filter-button" type="button" aria-label="Choose language" aria-expanded="false" aria-controls="filterDropdown">
            <i class="fa-solid fa-globe" aria-hidden="true"></i>
            <span><?= htmlspecialchars($languageLabel, ENT_QUOTES, 'UTF-8') ?></span>
            <i class="fa-solid fa-chevron-down language-chevron" aria-hidden="true"></i>
        </button>
        <div id="filterDropdown" class="dropdown-content filter-dropdown">
            <a class="dropdown-item" href="?lang=en" lang="en">English</a>
            <a class="dropdown-item" href="?lang=bm" lang="ms">Malay</a>
        </div>
    </div>
    <div class="wrapper">
        <div class="login-side">
            <img src="images/MPSLogo.png" class="login-logo" alt="MPS Logo">
            <div class="login-side-text">
                <h1><?= htmlspecialchars($L['industrial training management system'], ENT_QUOTES, 'UTF-8') ?></h1>
                <h2><?= htmlspecialchars($L['ITMS'], ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
            <div class="description">
                <p><?= htmlspecialchars($L['system_description'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
        <div class="form-box login-form">
            <h1><?= htmlspecialchars($L['log in'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($L['use the form below to log in'], ENT_QUOTES, 'UTF-8') ?></p>
            <form name="form" method="post" action="loginProcess.php">
                <label class="outer-placeholder" for="username"><?= htmlspecialchars($L['username'], ENT_QUOTES, 'UTF-8') ?></label>
                <div class="input-box">
                    <i class="fa-solid fa-user" style="color: rgb(0, 0, 0)"></i>
                    <input type="text" id="username" name="username" placeholder="" required>
                </div>
                <label class="outer-placeholder" for="myPassword"><?= htmlspecialchars($L['password'], ENT_QUOTES, 'UTF-8') ?></label>
                <div class="input-box">
                    <i class="fa-solid fa-lock" style="color: rgb(0, 0, 0)"></i>
                    <input type="password" id="myPassword" name="password" placeholder="" required>
                    <button type="button" class="toggle-password" onclick="showPassword(this)" aria-label="Show password" aria-pressed="false">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="forgot-pass">
                <button type="button" onclick="Swal.fire({
                icon: 'info',
                title: <?= htmlspecialchars(json_encode($L['forgot password?']), ENT_QUOTES, 'UTF-8') ?>,
                text: <?= htmlspecialchars(json_encode($L['forgot password help']), ENT_QUOTES, 'UTF-8') ?>,
                confirmButtonText: <?= htmlspecialchars(json_encode($L['close']), ENT_QUOTES, 'UTF-8') ?>,
                confirmButtonColor: '#1d4ed8'
                })">
                <?= htmlspecialchars($L['forgot password?'], ENT_QUOTES, 'UTF-8') ?>
                </button>
                </div>
                <button type="submit" name="Submit" class="btnsubmit"><?= htmlspecialchars($L['log in'], ENT_QUOTES, 'UTF-8') ?></button>
            </form>
            <div class="footer-note">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <p><?= htmlspecialchars($L['login security note'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
    </div>
    <footer class="login-footer">
        <p>&copy; 2026 Hak Cipta Terpelihara Majlis Perbandaran Selayang (MPS)</p>
    </footer>
    <script src="script.js"></script>
    <?php if ($loginError !== ''): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: <?= json_encode($L['log in'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                text: <?= json_encode($loginError, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                confirmButtonText: <?= json_encode($L['close'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                confirmButtonColor: '#dc2626'
            });
        </script>
    <?php endif; ?>
</body>
</html>