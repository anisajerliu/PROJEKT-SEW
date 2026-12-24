<?php

require_once "../config/database.php";
require_once "includes/auth.php";

// Pranimi / refuzimi i ofruesve
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["user_id"], $_POST["action"])) {
    $map = ["approve" => "approved", "reject" => "rejected"];
    $action = $_POST["action"];
    $targetId = (int) $_POST["user_id"];

    if ($action === "block" || $action === "unblock") {
        $newStatus = $action === "block" ? "blocked" : "approved";
        $stmt = $pdo->prepare("UPDATE users SET account_status = ? WHERE id = ? AND role <> 'admin'");
        $stmt->execute([$newStatus, $targetId]);
    } elseif ($action === "delete") {
        $find = $pdo->prepare("SELECT email FROM users WHERE id = ? AND role <> 'admin'");
        $find->execute([$targetId]);
        $target = $find->fetch(PDO::FETCH_ASSOC);

        if ($target) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("DELETE FROM services WHERE user_id = ?")->execute([$targetId]);
                $pdo->prepare("DELETE FROM users WHERE id = ? AND role <> 'admin'")->execute([$targetId]);
                $pdo->commit();
            } catch (PDOException $e) {
                $pdo->rollBack();
            }
        }
    } elseif (isset($map[$action])) {
        $stmt = $pdo->prepare("UPDATE users SET account_status = ? WHERE id = ? AND role = 'ofrues'");
        $stmt->execute([$map[$action], (int) $_POST["user_id"]]);

        if ($action === "approve") {
            $pdo->exec("UPDATE notifications SET is_read = 1 WHERE title = 'Ofrues i ri'");
        }
    }

    header("Location: perdoruesit.php");
    exit;
}

$activePage = "perdoruesit";
$pageTitle = "Përdoruesit";
$pageSubtitle = "Lista e të gjithë përdoruesve të regjistruar";
$pageHeadTitle = "Përdoruesit | Admin";

require_once "includes/layout-start.php";

$users = [];
try {
    $users = $pdo->query("SELECT id, name, email, role, account_status, phone, location, offered_service, created_at FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}

$totalUsers = count($users);
$totalClients = count(array_filter($users, fn($user) => $user["role"] === "klient"));
$totalProviders = count(array_filter($users, fn($user) => $user["role"] === "ofrues"));
$totalAdmins = count(array_filter($users, fn($user) => $user["role"] === "admin"));

// Filtri nga kartat e panelit (?role=...)
$filter = $_GET["role"] ?? "";
$visible = $filter === "" ? $users : array_filter($users, fn($row) => $row["role"] === $filter);

?>

        <div class="page-heading">
            <div>
                <h1>Menaxhimi i përdoruesve</h1>
                <p>Shiko klientët, ofruesit dhe administratorët e platformës.</p>
            </div>
        </div>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fa-solid fa-users"></i></div>
                <p>Gjithsej</p>
                <h2><?= $totalUsers ?></h2>
                <small>Përdorues të regjistruar</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-user"></i></div>
                <p>Klientë</p>
                <h2><?= $totalClients ?></h2>
                <small>Llogari klienti</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fa-solid fa-user-tie"></i></div>
                <p>Ofrues</p>
                <h2><?= $totalProviders ?></h2>
                <small>Llogari ofruesi</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-user-shield"></i></div>
                <p>Administratorë</p>
                <h2><?= $totalAdmins ?></h2>
                <small>Llogari admini</small>
            </div>
        </section>

        <div class="panel-card">
            <div class="table-tools">
                <input type="search" id="tableSearch" placeholder="Kërko përdorues...">
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Emri</th>
                            <th>Email</th>
                            <th>Roli</th>
                            <th>Statusi</th>
                            <th>Data e regjistrimit</th>
                            <th>Veprime</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php if (count($visible) > 0): ?>
                            <?php foreach ($visible as $user): ?>
                                <?php
                                $roleClass = "new";
                                if ($user["role"] === "admin") $roleClass = "pending";
                                if ($user["role"] === "klient") $roleClass = "new";
                                if ($user["role"] === "ofrues") $roleClass = "approved";
                                ?>
                                <?php
                                $accStatus = $user["account_status"] ?? "approved";
                                $accLabels = ["approved" => "Aprovuar", "pending" => "Në pritje", "rejected" => "Refuzuar", "blocked" => "Bllokuar"];
                                $accClass = ["approved" => "approved", "pending" => "pending", "rejected" => "rejected", "blocked" => "rejected"][$accStatus] ?? "pending";
                                ?>
                                <tr>
                                    <td><?= (int) $user["id"] ?></td>
                                    <td><?= htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><span class="status <?= $roleClass ?>"><?= htmlspecialchars(ucfirst($user["role"]), ENT_QUOTES, "UTF-8") ?></span></td>
                                    <td><span class="status <?= $accClass ?>"><?= htmlspecialchars($accLabels[$accStatus] ?? $accStatus, ENT_QUOTES, "UTF-8") ?></span></td>
                                    <td><?= date("d.m.Y H:i", strtotime($user["created_at"])) ?></td>
                                    <td>
                                        <?php if ($user["role"] === "ofrues"): ?>
                                            <?php if (!empty($user["phone"]) || !empty($user["location"]) || !empty($user["offered_service"])): ?>
                                                <small>
                                                    <?= htmlspecialchars(trim(($user["offered_service"] ?? "") . " · " . ($user["location"] ?? "") . " · " . ($user["phone"] ?? ""), " ·"), ENT_QUOTES, "UTF-8") ?>
                                                </small><br>
                                            <?php endif; ?>
                                            <?php if ($accStatus !== "approved"): ?>
                                                <form method="POST" style="display:inline">
                                                    <input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button class="small-action edit" type="submit" title="Prano ofruesin"><i class="fa-solid fa-check"></i></button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($accStatus !== "rejected"): ?>
                                                <form method="POST" style="display:inline">
                                                    <input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button class="small-action delete" type="submit" title="Refuzo ofruesin"><i class="fa-solid fa-xmark"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($user["role"] !== "admin"): ?>
                                            <form method="POST" style="display:inline">
                                                <input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>">
                                                <?php if ($accStatus === "blocked"): ?>
                                                    <input type="hidden" name="action" value="unblock">
                                                    <button class="small-action edit" type="submit" title="Zhblloko"><i class="fa-solid fa-lock-open"></i></button>
                                                <?php else: ?>
                                                    <input type="hidden" name="action" value="block">
                                                    <button class="small-action delete" type="submit" title="Blloko llogarinë" onclick="return confirm('Të bllokohet kjo llogari? Nuk do të mund të hyjë më.');"><i class="fa-solid fa-ban"></i></button>
                                                <?php endif; ?>
                                            </form>
                                            <form method="POST" style="display:inline">
                                                <input type="hidden" name="user_id" value="<?= (int) $user["id"] ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button class="small-action delete" type="submit" title="Fshi përdoruesin" onclick="return confirm('Të fshihet ky përdorues? Veprimi nuk kthehet mbrapsht.');"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">Nuk ka ende përdorues të regjistruar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="empty-message" id="emptyMessage" hidden>Nuk u gjet asnjë rezultat.</p>
        </div>

<?php require "includes/layout-end.php"; ?>
