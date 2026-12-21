<?php

require_once "../config/database.php";
require_once "includes/auth.php";

$userId = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["message_id"])) {
    $stmt = $pdo->prepare("UPDATE messages SET status = 'Lexuar' WHERE id = ? AND user_id = ?");
    $stmt->execute([(int) $_POST["message_id"], $userId]);
    header("Location: mesazhet.php");
    exit;
}

$activePage = "mesazhet";
$pageTitle = "Mesazhet";
$pageSubtitle = "Mesazhet e lidhura me llogarinë tënde";
$pageHeadTitle = "Mesazhet | Ofrues";

require_once "includes/layout-start.php";

$messages = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, email, message, status, created_at
        FROM messages
        WHERE user_id = ? AND deleted_by_receiver = 0
        ORDER BY created_at DESC
    ");
    $stmt->execute([$userId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $messages = [];
}

?>

        <div class="page-heading">
            <div>
                <h1>Mesazhet</h1>
                <p>Këtu shfaqen mesazhet e lidhura me llogarinë tënde.</p>
            </div>
        </div>

        <div class="panel-card">
            <?php if (count($messages) > 0): ?>
                <?php foreach ($messages as $item): ?>
                    <?php $statusClass = $item["status"] === "Lexuar" ? "approved" : "pending"; ?>
                    <div class="message-card">
                        <div>
                            <strong><?= htmlspecialchars($item["email"], ENT_QUOTES, "UTF-8") ?></strong>
                            <p style="white-space: pre-line;"><?= htmlspecialchars($item["message"], ENT_QUOTES, "UTF-8") ?></p>
                            <span class="status <?= $statusClass ?>"><?= htmlspecialchars($item["status"], ENT_QUOTES, "UTF-8") ?></span>
                            <small><?= date("d.m.Y H:i", strtotime($item["created_at"])) ?></small>
                        </div>
                        <div class="message-actions">
                            <?php if ($item["status"] !== "Lexuar"): ?>
                                <form method="POST">
                                    <input type="hidden" name="message_id" value="<?= (int) $item["id"] ?>">
                                    <button class="small-action edit" type="submit" title="Shëno si të lexuar">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="empty-message">Nuk ke mesazhe për momentin.</p>
            <?php endif; ?>
        </div>

<?php require "includes/layout-end.php"; ?>
