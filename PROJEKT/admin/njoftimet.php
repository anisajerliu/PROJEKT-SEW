<?php

require_once "../config/database.php";
require_once "includes/auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["read_all"])) {
        $pdo->exec("UPDATE notifications SET is_read = 1");
    } elseif (isset($_POST["notification_id"])) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        $stmt->execute([(int) $_POST["notification_id"]]);
    }

    header("Location: njoftimet.php");
    exit;
}

$activePage = "njoftimet";
$pageTitle = "Njoftimet";
$pageSubtitle = "Menaxho njoftimet e platformës";
$pageHeadTitle = "Njoftimet | Admin";

require_once "includes/layout-start.php";

$notifications = [];
try {
    $notifications = $pdo->query("SELECT id, title, message, is_read, created_at FROM notifications ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $notifications = [];
}

?>

        <div class="page-heading">
            <div>
                <h1>Njoftimet</h1>
                <p>Shiko njoftimet e reja dhe ato të lexuara.</p>
            </div>
            <form method="POST">
                <button class="primary-action" type="submit" name="read_all" value="1">
                    <i class="fa-solid fa-check-double"></i>
                    Lexo të gjitha
                </button>
            </form>
        </div>

        <div class="panel-card">
            <?php if (count($notifications) > 0): ?>
                <?php foreach ($notifications as $notice): ?>
                    <div class="notification-item">
                        <div class="notice-icon <?= $notice["is_read"] ? "blue" : "orange" ?>">
                            <i class="fa-solid fa-bell"></i>
                        </div>
                        <div class="notice-content">
                            <strong><?= htmlspecialchars($notice["title"], ENT_QUOTES, "UTF-8") ?></strong>
                            <p><?= htmlspecialchars($notice["message"], ENT_QUOTES, "UTF-8") ?></p>
                            <?php if ($notice["title"] === "Ofrues i ri"): ?>
                                <p><a href="perdoruesit.php">Hap te Përdoruesit për ta pranuar ose refuzuar →</a></p>
                            <?php endif; ?>
                            <small>
                                <?= date("d.m.Y H:i", strtotime($notice["created_at"])) ?>
                                · <?= $notice["is_read"] ? "Lexuar" : "E palexuar" ?>
                            </small>
                        </div>
                        <?php if (!$notice["is_read"]): ?>
                            <form method="POST">
                                <input type="hidden" name="notification_id" value="<?= (int) $notice["id"] ?>">
                                <button class="small-action edit" type="submit" title="Shëno si të lexuar">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="empty-message">Nuk ka njoftime.</p>
            <?php endif; ?>
        </div>

<?php require "includes/layout-end.php"; ?>
