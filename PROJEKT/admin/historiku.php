<?php

require_once "../config/database.php";

$activePage = "historiku";
$pageTitle = "Historiku";
$pageSubtitle = "Veprimet e fundit në platformë";
$pageHeadTitle = "Historiku | Admin";

require_once "includes/layout-start.php";

$history = [];

try {
    $users = $pdo->query("SELECT name, created_at FROM users ORDER BY created_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $user) {
        $history[] = [
            "action" => htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8") . " u regjistrua në platformë",
            "date" => $user["created_at"],
            "type" => "Regjistrim"
        ];
    }
} catch (PDOException $e) {
}

try {
    $services = $pdo->query("
        SELECT users.name, services.name AS service_name, services.created_at, services.status
        FROM services
        INNER JOIN users ON services.user_id = users.id
        ORDER BY services.created_at DESC
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($services as $service) {
        $history[] = [
            "action" => htmlspecialchars($service["name"], ENT_QUOTES, "UTF-8") . " shtoi shërbimin “" . htmlspecialchars($service["service_name"], ENT_QUOTES, "UTF-8") . "”",
            "date" => $service["created_at"],
            "type" => $service["status"]
        ];
    }
} catch (PDOException $e) {
}

try {
    $logins = $pdo->query("
        SELECT users.name, login_activity.login_time
        FROM login_activity
        INNER JOIN users ON login_activity.user_id = users.id
        ORDER BY login_activity.login_time DESC
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($logins as $login) {
        $history[] = [
            "action" => htmlspecialchars($login["name"], ENT_QUOTES, "UTF-8") . " u kyç në platformë",
            "date" => $login["login_time"],
            "type" => "Kyçje"
        ];
    }
} catch (PDOException $e) {
}

usort($history, function ($a, $b) {
    return strtotime($b["date"]) <=> strtotime($a["date"]);
});

$history = array_slice($history, 0, 40);

function history_status_class($type) {
    if ($type === "Aprovuar" || $type === "Regjistrim") return "approved";
    if ($type === "Në pritje") return "pending";
    if ($type === "Refuzuar") return "rejected";
    return "new";
}

?>

        <div class="page-heading">
            <div>
                <h1>Historiku i aktiviteteve</h1>
                <p>Regjistrimet, shërbimet dhe kyçjet e fundit.</p>
            </div>
            <a class="primary-action" href="aktiviteti.php">
                <i class="fa-solid fa-clock"></i>
                Aktiviteti i kyçjeve
            </a>
        </div>

        <div class="panel-card">
            <div class="table-tools">
                <input type="search" id="tableSearch" placeholder="Kërko në historik...">
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Aktiviteti</th>
                            <th>Lloji</th>
                            <th>Data dhe ora</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php if (count($history) > 0): ?>
                            <?php foreach ($history as $row): ?>
                                <tr>
                                    <td><?= $row["action"] ?></td>
                                    <td><span class="status <?= history_status_class($row["type"]) ?>"><?= htmlspecialchars($row["type"], ENT_QUOTES, "UTF-8") ?></span></td>
                                    <td><?= date("d.m.Y H:i", strtotime($row["date"])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">Nuk ka ende historik të aktiviteteve.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="empty-message" id="emptyMessage" hidden>Nuk u gjet asnjë rezultat.</p>
        </div>

<?php require "includes/layout-end.php"; ?>
