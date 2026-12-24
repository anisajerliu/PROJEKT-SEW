<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/includes/auth.php";

$me = (int) $_SESSION["user_id"];

// Shënimi i një shërbimi të pranuar si të përfunduar
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $stmt = $pdo->prepare("UPDATE service_offers SET status = 'Perfunduar' WHERE id = ? AND provider_id = ? AND status = 'Pranuar'");
    $stmt->execute([(int) ($_POST["offer_id"] ?? 0), $me]);
    header("Location: planifikimi.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT o.*, u.name AS client_name
     FROM service_offers o
     JOIN users u ON u.id = o.client_id
     WHERE o.provider_id = ? AND o.status IN ('Pranuar', 'Perfunduar')
     ORDER BY o.status = 'Perfunduar', o.service_date, o.service_time"
);
$stmt->execute([$me]);
$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$activePage = "planifikimi";
$pageTitle = "Shërbimet e planifikuara";
$pageSubtitle = "Ofertat që klientët i kanë pranuar";
$pageHeadTitle = "Shërbimet e planifikuara | GjejShërbim";
require __DIR__ . "/includes/layout-start.php";
?>

<?php if (!$offers): ?>
    <section class="panel-card" style="padding:24px">
        <p>Ende nuk ke shërbime të planifikuara. Dërgo një ofertë nga <a href="../chat.php">Chat-i</a>; pasi klienti ta pranojë, shfaqet këtu.</p>
    </section>
<?php endif; ?>

<?php foreach ($offers as $o): ?>
    <section class="panel-card" style="padding:20px;margin-bottom:16px">
        <h3 style="margin:0 0 8px"><?= e($o["service_title"]) ?></h3>
        <p>Klienti: <?= e($o["client_name"]) ?></p>
        <p>Data: <?= e(date("d.m.Y", strtotime($o["service_date"]))) ?>, ora <?= e(substr($o["service_time"], 0, 5)) ?></p>
        <p>Çmimi: <?= e(number_format((float) $o["price"], 2)) ?> €</p>
        <?php if ($o["details"]): ?>
            <p>Detaje: <?= e($o["details"]) ?></p>
        <?php endif; ?>

        <?php if ($o["status"] === "Pranuar"): ?>
            <form method="post" style="margin-top:12px" onsubmit="return confirm('A është realizuar shërbimi?')">
                <input type="hidden" name="offer_id" value="<?= (int) $o["id"] ?>">
                <button type="submit" style="background:#16a34a;color:#fff;border:0;border-radius:9px;padding:10px 16px;cursor:pointer">Shëno si të përfunduar</button>
            </form>
        <?php else: ?>
            <p style="margin-top:12px;color:#16a34a">✔ Përfunduar</p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php require __DIR__ . "/includes/layout-end.php"; ?>
