<?php

require_once __DIR__ . "/auth.php";

$providerName = $_SESSION["user_name"] ?? "Ofrues";
$providerInitial = strtoupper(substr($providerName, 0, 1));
$activePage = $activePage ?? "dashboard";
$pageTitle = $pageTitle ?? "Paneli i ofruesit";
$pageSubtitle = $pageSubtitle ?? "Menaxho shërbimet e tua";
$pageHeadTitle = $pageHeadTitle ?? "Ofrues | GjejShërbim";
$providerId = (int) $_SESSION["user_id"];

$myPending = 0;
$unreadMessages = 0;

if (isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM services WHERE user_id = ? AND status = 'Në pritje'");
        $stmt->execute([$providerId]);
        $myPending = (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        $myPending = 0;
    }

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE user_id = ? AND status = 'I palexuar' AND deleted_by_receiver = 0");
        $stmt->execute([$providerId]);
        $unreadMessages = (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        $unreadMessages = 0;
    }
}

function ofrues_is_active($page, $activePage) {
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

    <link rel="stylesheet" href="../admin/admin.css">
    <link rel="stylesheet" href="ofrues.css">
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
        <a href="dashboard.php" class="menu-link<?= ofrues_is_active("dashboard", $activePage) ?>">
            <i class="fa-solid fa-chart-pie"></i>
            Paneli kryesor
        </a>

        <a href="sherbimet.php" class="menu-link<?= ofrues_is_active("sherbimet", $activePage) ?>">
            <i class="fa-solid fa-briefcase"></i>
            Shërbimet e mia
            <?php if ($myPending > 0): ?>
                <span class="menu-number"><?= $myPending ?></span>
            <?php endif; ?>
        </a>

        <a href="shto-sherbim.php" class="menu-link<?= ofrues_is_active("shto-sherbim", $activePage) ?>">
            <i class="fa-solid fa-plus"></i>
            Shto shërbim
        </a>
    </nav>

    <p class="menu-title">KOMUNIKIMI</p>

    <nav class="sidebar-menu">
        <a href="mesazhet.php" class="menu-link<?= ofrues_is_active("mesazhet", $activePage) ?>">
            <i class="fa-solid fa-envelope"></i>
            Mesazhet
            <?php if ($unreadMessages > 0): ?>
                <span class="menu-number"><?= $unreadMessages ?></span>
            <?php endif; ?>
        </a>
        <a href="../chat.php" class="menu-link">
            <i class="fa-regular fa-comments"></i>
            Chat me klientët
        </a>
    </nav>

    <p class="menu-title">LLOGARIA</p>

    <nav class="sidebar-menu">
        <a href="profili.php" class="menu-link<?= ofrues_is_active("profili", $activePage) ?>">
            <i class="fa-solid fa-user-gear"></i>
            Profili
        </a>

        <a href="../logout.php" class="menu-link">
            <i class="fa-solid fa-right-from-bracket"></i>
            Dil nga paneli
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="admin-avatar"><?= htmlspecialchars($providerInitial, ENT_QUOTES, "UTF-8") ?></div>
        <div>
            <strong><?= htmlspecialchars($providerName, ENT_QUOTES, "UTF-8") ?></strong>
            <small>Ofrues shërbimi</small>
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

            <a href="mesazhet.php" class="notification-button">
                <i class="fa-regular fa-envelope"></i>
                <?php if ($unreadMessages > 0): ?>
                    <span></span>
                <?php endif; ?>
            </a>
        </div>
    </header>
