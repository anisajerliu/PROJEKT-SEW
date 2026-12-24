<?php

require_once "../config/database.php";

$activePage = "aktiviteti";
$pageTitle = "Aktiviteti i kyçjeve";
$pageSubtitle = "Kyçjet e përdoruesve në platformë";
$pageHeadTitle = "Aktiviteti i kyçjeve | Admin";

require_once "includes/layout-start.php";

$activities = [];
try {
    $activities = $pdo->query("
        SELECT login_activity.id,
               login_activity.email,
               login_activity.login_time,
               users.name,
               users.role
        FROM login_activity
        INNER JOIN users ON login_activity.user_id = users.id
        ORDER BY login_activity.login_time DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $activities = [];
}

$totalLogins = count($activities);

?>

        <div class="page-heading">
            <div>
                <h1>Aktiviteti i kyçjeve</h1>
                <p>Këtu shfaqen kyçjet e përdoruesve në GjejShërbim.</p>
            </div>
        </div>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="fa-solid fa-clock"></i></div>
                <p>Gjithsej kyçje</p>
                <h2><?= $totalLogins ?></h2>
                <small>Regjistrime të hyrjeve</small>
            </div>
        </section>

        <div class="panel-card">
            <div class="table-tools">
                <input type="search" id="tableSearch" placeholder="Kërko sipas emrit ose emailit...">
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Përdoruesi</th>
                            <th>Email</th>
                            <th>Roli</th>
                            <th>Data dhe ora e kyçjes</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php if ($totalLogins > 0): ?>
                            <?php foreach ($activities as $activity): ?>
                                <tr>
                                    <td><?= (int) $activity["id"] ?></td>
                                    <td><?= htmlspecialchars($activity["name"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars($activity["email"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars(ucfirst($activity["role"]), ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= date("d.m.Y H:i:s", strtotime($activity["login_time"])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">Nuk ka ende aktivitete të kyçjes.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="empty-message" id="emptyMessage" hidden>Nuk u gjet asnjë rezultat.</p>
        </div>

<?php require "includes/layout-end.php"; ?>
