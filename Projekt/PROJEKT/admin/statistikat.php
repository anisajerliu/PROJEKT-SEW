<?php

require_once "../config/database.php";

$activePage = "statistikat";
$pageTitle = "Statistikat";
$pageSubtitle = "Përmbledhja e të dhënave të platformës";
$pageHeadTitle = "Statistikat | Admin";

require_once "includes/layout-start.php";

function admin_count($pdo, $sql) {
    try {
        return (int) $pdo->query($sql)->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

$totalUsers = admin_count($pdo, "SELECT COUNT(*) FROM users");
$totalClients = admin_count($pdo, "SELECT COUNT(*) FROM users WHERE role = 'klient'");
$totalProviders = admin_count($pdo, "SELECT COUNT(*) FROM users WHERE role = 'ofrues'");
$totalServices = admin_count($pdo, "SELECT COUNT(*) FROM services");
$pending = admin_count($pdo, "SELECT COUNT(*) FROM services WHERE status = 'Në pritje'");
$approved = admin_count($pdo, "SELECT COUNT(*) FROM services WHERE status = 'Aprovuar'");
$rejected = admin_count($pdo, "SELECT COUNT(*) FROM services WHERE status = 'Refuzuar'");
$totalCategories = admin_count($pdo, "SELECT COUNT(*) FROM categories");
$totalLogins = admin_count($pdo, "SELECT COUNT(*) FROM login_activity");
$totalMessages = admin_count($pdo, "SELECT COUNT(*) FROM messages");
$serviceTotal = max($totalServices, 1);

?>

        <div class="page-heading">
            <div>
                <h1>Statistikat</h1>
                <p>Numrat kryesorë të GjejShërbim në një vend.</p>
            </div>
        </div>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fa-solid fa-users"></i></div>
                <p>Përdorues</p>
                <h2><?= $totalUsers ?></h2>
                <small><?= $totalClients ?> klientë / <?= $totalProviders ?> ofrues</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-briefcase"></i></div>
                <p>Shërbime</p>
                <h2><?= $totalServices ?></h2>
                <small><?= $approved ?> të aprovuara</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon pink"><i class="fa-solid fa-layer-group"></i></div>
                <p>Kategori</p>
                <h2><?= $totalCategories ?></h2>
                <small>Kategori aktive</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="fa-solid fa-clock"></i></div>
                <p>Kyçje</p>
                <h2><?= $totalLogins ?></h2>
                <small>Hyrje të regjistruara</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-envelope"></i></div>
                <p>Mesazhe</p>
                <h2><?= $totalMessages ?></h2>
                <small>Mesazhe të pranuara</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fa-solid fa-hourglass-half"></i></div>
                <p>Në pritje</p>
                <h2><?= $pending ?></h2>
                <small>Shërbime pa aprovim</small>
            </div>
        </section>

        <div class="panel-card">
            <div class="panel-heading">
                <div>
                    <h3>Shërbimet sipas statusit</h3>
                    <p>Raporti i aprovimeve në platformë</p>
                </div>
            </div>

            <div class="simple-bars">
                <div>
                    <span>Aprovuar: <?= $approved ?></span>
                    <div class="progress"><i style="width:<?= round($approved / $serviceTotal * 100) ?>%"></i></div>
                </div>
                <div>
                    <span>Në pritje: <?= $pending ?></span>
                    <div class="progress"><i style="width:<?= round($pending / $serviceTotal * 100) ?>%"></i></div>
                </div>
                <div>
                    <span>Refuzuar: <?= $rejected ?></span>
                    <div class="progress"><i style="width:<?= round($rejected / $serviceTotal * 100) ?>%"></i></div>
                </div>
            </div>
        </div>

<?php require "includes/layout-end.php"; ?>
