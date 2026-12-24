<?php

require_once "../config/database.php";

$activePage = "dashboard";
$pageTitle = "Paneli kryesor";
$pageSubtitle = "Mirë se erdhe në GjejShërbim!";
$pageHeadTitle = "Admin Dashboard | GjejShërbim";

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
$pendingServicesCount = admin_count($pdo, "SELECT COUNT(*) FROM services WHERE status = 'Në pritje'");
$totalCategories = admin_count($pdo, "SELECT COUNT(*) FROM categories");

$recentNotifications = [];
try {
    $recentNotifications = $pdo->query("SELECT title, message, created_at FROM notifications ORDER BY created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentNotifications = [];
}

$recentActivities = [];
try {
    $recentActivities = $pdo->query("
        SELECT users.name, services.name AS activity, services.created_at, services.status
        FROM services
        INNER JOIN users ON services.user_id = users.id
        ORDER BY services.created_at DESC
        LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentActivities = [];
}

$welcomeName = $_SESSION["user_name"] ?? "Administrator";

?>

        <section class="welcome-card">
            <div>
                <span class="welcome-label">PANELI ADMINISTRATIV</span>
                <h1>Përshëndetje, <?= htmlspecialchars($welcomeName, ENT_QUOTES, "UTF-8") ?>!</h1>
                <p>Menaxho platformën dhe aktivitetet e GjejShërbim nga një vend i vetëm.</p>
            </div>

            <div class="welcome-icon">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </section>

        <section class="stats-grid">
            <a class="stat-card" href="perdoruesit.php" style="display:block;text-decoration:none;color:inherit">
                <div class="stat-icon orange"><i class="fa-solid fa-users"></i></div>
                <p>Gjithsej përdorues</p>
                <h2><?= $totalUsers ?></h2>
                <small>Përdorues të regjistruar</small>
            </a>

            <a class="stat-card" href="perdoruesit.php?role=klient" style="display:block;text-decoration:none;color:inherit">
                <div class="stat-icon blue"><i class="fa-solid fa-user"></i></div>
                <p>Klientë</p>
                <h2><?= $totalClients ?></h2>
                <small>Klientë të regjistruar</small>
            </a>

            <a class="stat-card" href="perdoruesit.php?role=ofrues" style="display:block;text-decoration:none;color:inherit">
                <div class="stat-icon purple"><i class="fa-solid fa-user-tie"></i></div>
                <p>Ofrues shërbimesh</p>
                <h2><?= $totalProviders ?></h2>
                <small>Ofrues të regjistruar</small>
            </a>

            <a class="stat-card" href="sherbimet.php?status=Aprovuar" style="display:block;text-decoration:none;color:inherit">
                <div class="stat-icon green"><i class="fa-solid fa-briefcase"></i></div>
                <p>Gjithsej shërbime</p>
                <h2><?= $totalServices ?></h2>
                <small>Shërbime në platformë</small>
            </a>

            <a class="stat-card" href="sherbimet.php?status=<?= urlencode("Në pritje") ?>" style="display:block;text-decoration:none;color:inherit">
                <div class="stat-icon yellow"><i class="fa-solid fa-clock"></i></div>
                <p>Në pritje</p>
                <h2><?= $pendingServicesCount ?></h2>
                <small>Kërkojnë aprovimin tënd</small>
            </a>

            <a class="stat-card" href="kategorite.php" style="display:block;text-decoration:none;color:inherit">
                <div class="stat-icon pink"><i class="fa-solid fa-layer-group"></i></div>
                <p>Kategori</p>
                <h2><?= $totalCategories ?></h2>
                <small>Kategori aktive</small>
            </a>
        </section>

        <section class="content-grid">
            <div class="panel-card">
                <div class="panel-heading">
                    <div>
                        <h3>Aktiviteti i platformës</h3>
                        <p>Pasqyra e shërbimeve sipas statusit</p>
                    </div>
                    <a href="statistikat.php">Shiko statistikat</a>
                </div>

                <div class="simple-bars">
                    <?php
                    $approvedCount = admin_count($pdo, "SELECT COUNT(*) FROM services WHERE status = 'Aprovuar'");
                    $rejectedCount = admin_count($pdo, "SELECT COUNT(*) FROM services WHERE status = 'Refuzuar'");
                    $serviceTotal = max($totalServices, 1);
                    ?>
                    <div>
                        <span>Të aprovuara (<?= $approvedCount ?>)</span>
                        <div class="progress"><i style="width:<?= round($approvedCount / $serviceTotal * 100) ?>%"></i></div>
                    </div>
                    <div>
                        <span>Në pritje (<?= $pendingServicesCount ?>)</span>
                        <div class="progress"><i style="width:<?= round($pendingServicesCount / $serviceTotal * 100) ?>%"></i></div>
                    </div>
                    <div>
                        <span>Të refuzuara (<?= $rejectedCount ?>)</span>
                        <div class="progress"><i style="width:<?= round($rejectedCount / $serviceTotal * 100) ?>%"></i></div>
                    </div>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-heading">
                    <div>
                        <h3>Njoftimet e fundit</h3>
                        <p>Aktivitetet që kërkojnë vëmendje</p>
                    </div>
                    <a href="njoftimet.php">Shiko të gjitha</a>
                </div>

                <div class="notification-list">
                    <?php if (count($recentNotifications) > 0): ?>
                        <?php foreach ($recentNotifications as $notice): ?>
                            <div class="notification-item">
                                <div class="notice-icon orange">
                                    <i class="fa-solid fa-bell"></i>
                                </div>
                                <div>
                                    <strong><?= htmlspecialchars($notice["title"], ENT_QUOTES, "UTF-8") ?></strong>
                                    <p><?= htmlspecialchars($notice["message"], ENT_QUOTES, "UTF-8") ?></p>
                                    <small><?= date("d.m.Y H:i", strtotime($notice["created_at"])) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="empty-message">Nuk ka njoftime të reja.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="panel-card activity-card">
            <div class="panel-heading">
                <div>
                    <h3>Aktivitetet e fundit</h3>
                    <p>Pasqyra e veprimeve në platformë</p>
                </div>
                <a href="historiku.php">Shiko historikun</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Emri</th>
                            <th>Aktiviteti</th>
                            <th>Data</th>
                            <th>Statusi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentActivities) > 0): ?>
                            <?php foreach ($recentActivities as $row): ?>
                                <?php
                                $status = $row["status"];
                                $statusClass = "new";
                                if ($status === "Aprovuar") $statusClass = "approved";
                                if ($status === "Në pritje") $statusClass = "pending";
                                if ($status === "Refuzuar") $statusClass = "rejected";
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($row["name"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td>Shtoi shërbim: <?= htmlspecialchars($row["activity"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= date("d.m.Y", strtotime($row["created_at"])) ?></td>
                                    <td><span class="status <?= $statusClass ?>"><?= htmlspecialchars($status, ENT_QUOTES, "UTF-8") ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">Nuk ka ende aktivitete të shërbimeve.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

<?php require "includes/layout-end.php"; ?>
