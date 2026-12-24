<?php

require_once "../config/database.php";

$activePage = "dashboard";
$pageTitle = "Paneli kryesor";
$pageSubtitle = "Mirë se erdhe në panelin e ofruesit!";
$pageHeadTitle = "Paneli i Ofruesit | GjejShërbim";

require_once "includes/layout-start.php";

function provider_count($pdo, $sql, $userId) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

$userId = (int) $_SESSION["user_id"];
$total = provider_count($pdo, "SELECT COUNT(*) FROM services WHERE user_id = ?", $userId);
$pending = provider_count($pdo, "SELECT COUNT(*) FROM services WHERE user_id = ? AND status = 'Në pritje'", $userId);
$approved = provider_count($pdo, "SELECT COUNT(*) FROM services WHERE user_id = ? AND status = 'Aprovuar'", $userId);
$rejected = provider_count($pdo, "SELECT COUNT(*) FROM services WHERE user_id = ? AND status = 'Refuzuar'", $userId);

$recent = [];
try {
    $stmt = $pdo->prepare("
        SELECT services.name, services.status, services.created_at, categories.name AS category
        FROM services
        LEFT JOIN categories ON services.category_id = categories.id
        WHERE services.user_id = ?
        ORDER BY services.created_at DESC
        LIMIT 6
    ");
    $stmt->execute([$userId]);
    $recent = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent = [];
}

function ofrues_status_class($status) {
    if ($status === "Aprovuar") return "approved";
    if ($status === "Në pritje") return "pending";
    if ($status === "Refuzuar") return "rejected";
    return "new";
}

$welcomeName = $_SESSION["user_name"] ?? "Ofrues";

?>

        <section class="welcome-card">
            <div>
                <span class="welcome-label">PANELI I OFRUESIT</span>
                <h1>Përshëndetje, <?= htmlspecialchars($welcomeName, ENT_QUOTES, "UTF-8") ?>!</h1>
                <p>Shto shërbime, ndiq statusin e tyre dhe menaxho profilin tënd nga ky panel.</p>
            </div>
            <div class="welcome-icon">
                <i class="fa-solid fa-user-tie"></i>
            </div>
        </section>

        <section class="panel-card" style="margin-bottom:20px;padding:18px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap"><div><h3 style="margin:0 0 6px">Marrëveshjet me klientët</h3><p style="margin:0;color:#64748b">Dërgo oferta nga Chat-i dhe menaxho shërbimet që klientët i kanë pranuar.</p></div><a class="btn" href="planifikimi.php">Shërbimet e planifikuara</a></section>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fa-solid fa-briefcase"></i></div>
                <p>Gjithsej shërbime</p>
                <h2><?= $total ?></h2>
                <small>Shërbimet që ke publikuar</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="fa-solid fa-clock"></i></div>
                <p>Në pritje</p>
                <h2><?= $pending ?></h2>
                <small>Presin aprovimin e adminit</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-check"></i></div>
                <p>Aprovuar</p>
                <h2><?= $approved ?></h2>
                <small>Të dukshme për klientët</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon pink"><i class="fa-solid fa-xmark"></i></div>
                <p>Refuzuar</p>
                <h2><?= $rejected ?></h2>
                <small>Nuk u pranuan</small>
            </div>
        </section>

        <section class="panel-card activity-card">
            <div class="panel-heading">
                <div>
                    <h3>Shërbimet e fundit</h3>
                    <p>Statusi i publikimeve të tua</p>
                </div>
                <a href="shto-sherbim.php">Shto shërbim të ri</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Shërbimi</th>
                            <th>Kategoria</th>
                            <th>Data</th>
                            <th>Statusi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent) > 0): ?>
                            <?php foreach ($recent as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row["name"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars($row["category"] ?? "Pa kategori", ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= date("d.m.Y", strtotime($row["created_at"])) ?></td>
                                    <td>
                                        <span class="status <?= ofrues_status_class($row["status"]) ?>">
                                            <?= htmlspecialchars($row["status"], ENT_QUOTES, "UTF-8") ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">Nuk ke shtuar ende asnjë shërbim.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

<?php require "includes/layout-end.php"; ?>
