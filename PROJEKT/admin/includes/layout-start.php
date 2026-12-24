<?php

require_once __DIR__ . "/auth.php";

$adminName = $_SESSION["user_name"] ?? "Administratori";
$adminInitial = strtoupper(substr($adminName, 0, 1));
$activePage = $activePage ?? "dashboard";
$pageTitle = $pageTitle ?? "Paneli kryesor";
$pageSubtitle = $pageSubtitle ?? "Mirë se erdhe në GjejShërbim!";
$pageHeadTitle = $pageHeadTitle ?? "Admin | GjejShërbim";

$pendingServices = 0;
$unreadNotifications = 0;

if (isset($pdo)) {
    try {
        $pendingServices = (int) $pdo->query("SELECT COUNT(*) FROM services WHERE status = 'Në pritje'")->fetchColumn();
    } catch (PDOException $e) {
        $pendingServices = 0;
    }

    try {
        $unreadNotifications = (int) $pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0")->fetchColumn();
    } catch (PDOException $e) {
        $unreadNotifications = 0;
    }
}

function admin_is_active($page, $activePage) {
    return $page === $activePage ? " active" : "";
}

?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageHeadTitle, ENT_QUOTES, "UTF-8") ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="admin-layout">

<aside class="sidebar" id="sidebar">

    <a href="dashboard.php" class="logo">
        GjejShërbim<span>.</span>
    </a>

    <p class="menu-title">MENU KRYESORE</p>

    <nav class="sidebar-menu">
        <a href="dashboard.php" class="menu-link<?= admin_is_active("dashboard", $activePage) ?>">
            <i class="fa-solid fa-chart-pie"></i>
            Paneli kryesor
        </a>

        <a href="perdoruesit.php" class="menu-link<?= admin_is_active("perdoruesit", $activePage) ?>">
            <i class="fa-solid fa-users"></i>
            Përdoruesit
        </a>

        <a href="aktiviteti.php" class="menu-link<?= admin_is_active("aktiviteti", $activePage) ?>">
            <i class="fa-solid fa-clock"></i>
            Aktiviteti i kyçjeve
        </a>

        <a href="sherbimet.php" class="menu-link<?= admin_is_active("sherbimet", $activePage) ?>">
            <i class="fa-solid fa-briefcase"></i>
            Shërbimet
            <?php if ($pendingServices > 0): ?>
                <span class="menu-number"><?= $pendingServices ?></span>
            <?php endif; ?>
        </a>

        <a href="kategorite.php" class="menu-link<?= admin_is_active("kategorite", $activePage) ?>">
            <i class="fa-solid fa-layer-group"></i>
            Kategoritë
        </a>

        <a href="statistikat.php" class="menu-link<?= admin_is_active("statistikat", $activePage) ?>">
            <i class="fa-solid fa-chart-column"></i>
            Statistikat
        </a>
    </nav>

    <p class="menu-title">KOMUNIKIMI</p>

    <nav class="sidebar-menu">
        <a href="njoftimet.php" class="menu-link<?= admin_is_active("njoftimet", $activePage) ?>">
            <i class="fa-solid fa-bell"></i>
            Njoftimet
            <?php if ($unreadNotifications > 0): ?>
                <span class="menu-number"><?= $unreadNotifications ?></span>
            <?php endif; ?>
        </a>

        <a href="mesazhet.php" class="menu-link<?= admin_is_active("mesazhet", $activePage) ?>">
            <i class="fa-solid fa-envelope"></i>
            Mesazhet
        </a>
    </nav>

    <p class="menu-title">LLOGARIA</p>

    <nav class="sidebar-menu">
        <a href="profili.php" class="menu-link<?= admin_is_active("profili", $activePage) ?>">
            <i class="fa-solid fa-user-gear"></i>
            Profili
        </a>

        <a href="../logout.php" class="menu-link">
            <i class="fa-solid fa-right-from-bracket"></i>
            Dil nga paneli
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="admin-avatar"><?= htmlspecialchars($adminInitial, ENT_QUOTES, "UTF-8") ?></div>
        <div>
            <strong><?= htmlspecialchars($adminName, ENT_QUOTES, "UTF-8") ?></strong>
            <small>Administrator</small>
        </div>
    </div>

</aside>

<main class="main-content">

    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle" type="button">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div>
                <h2><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?></h2>
                <p><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, "UTF-8") ?></p>
            </div>
        </div>

        <div class="topbar-right">
            <span class="today-date" id="todayDate"></span>

            <a href="njoftimet.php" class="notification-button">
                <i class="fa-regular fa-bell"></i>
                <?php if ($unreadNotifications > 0): ?>
                    <span></span>
                <?php endif; ?>
            </a>
        </div>
    </header>
