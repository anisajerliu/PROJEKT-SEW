<?php

require_once "../config/database.php";
require_once "includes/auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["message_id"])) {
    $stmt = $pdo->prepare("UPDATE messages SET status = 'Lexuar' WHERE id = ?");
    $stmt->execute([(int) $_POST["message_id"]]);
    header("Location: mesazhet.php");
    exit;
}

$activePage = "mesazhet";
$pageTitle = "Mesazhet";
$pageSubtitle = "Mesazhet e pranuara nga përdoruesit";
$pageHeadTitle = "Mesazhet | Admin";

require_once "includes/layout-start.php";

$messages = [];
try {
    $messages = $pdo->query("
        SELECT messages.id,
               messages.email,
               messages.message,
               messages.status,
               messages.created_at,
               users.name
        FROM messages
        LEFT JOIN users ON messages.user_id = users.id
        WHERE messages.receiver_type = 'admin'
        ORDER BY messages.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $messages = [];
}

?>

        <div class="page-heading">
            <div>
                <h1>Mesazhet</h1>
                <p>Lexo mesazhet e dërguara nga përdoruesit e platformës.</p>
            </div>
        </div>

        <div class="panel-card">
            <?php if (count($messages) > 0): ?>
                <?php foreach ($messages as $item): ?>
                    <?php $statusClass = $item["status"] === "Lexuar" ? "approved" : "pending"; ?>
                    <div class="message-card">
                        <div>
                            <strong><?= htmlspecialchars($item["name"] ?: "Vizitor", ENT_QUOTES, "UTF-8") ?></strong>
                            <small><?= htmlspecialchars($item["email"], ENT_QUOTES, "UTF-8") ?></small>
                            <p><?= htmlspecialchars($item["message"], ENT_QUOTES, "UTF-8") ?></p>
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
                <p class="empty-message">Nuk ka mesazhe të pranuara.</p>
            <?php endif; ?>
        </div>

<?php require "includes/layout-end.php"; ?>
