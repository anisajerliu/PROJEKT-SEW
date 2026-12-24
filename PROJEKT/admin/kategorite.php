<?php

require_once "../config/database.php";
require_once "includes/auth.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $deleteId = (int) $_POST["delete_id"];

    $check = $pdo->prepare("SELECT COUNT(*) FROM services WHERE category_id = ?");
    $check->execute([$deleteId]);

    if ((int) $check->fetchColumn() > 0) {
        $message = "Kjo kategori ka shërbime brenda dhe nuk mund të fshihet. Fshiji ose ndryshoji shërbimet së pari.";
    } else {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$deleteId]);
        header("Location: kategorite.php");
        exit;
    }
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");

    if ($name !== "") {
        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        $stmt->execute([$name]);
        header("Location: kategorite.php");
        exit;
    }

    $message = "Shkruaj emrin e kategorisë.";
}

$activePage = "kategorite";
$pageTitle = "Kategoritë";
$pageSubtitle = "Shto, shiko dhe fshi kategoritë e shërbimeve";
$pageHeadTitle = "Kategoritë | Admin";

require_once "includes/layout-start.php";

$categories = [];
try {
    $categories = $pdo->query("
        SELECT categories.id,
               categories.name,
               COUNT(services.id) AS service_count
        FROM categories
        LEFT JOIN services ON services.category_id = categories.id
        GROUP BY categories.id, categories.name
        ORDER BY categories.name
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

?>

        <div class="page-heading">
            <div>
                <h1>Menaxhimi i kategorive</h1>
                <p>Organizo shërbimet sipas kategorive.</p>
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <p class="flash-error"><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <div class="content-grid">
            <div class="panel-card">
                <div class="panel-heading">
                    <div>
                        <h3>Lista e kategorive</h3>
                        <p>Kategoritë aktive në platformë</p>
                    </div>
                </div>

                <div class="table-tools">
                    <input type="search" id="tableSearch" placeholder="Kërko kategori...">
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Kategoria</th>
                                <th>Shërbime</th>
                                <th>Veprime</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php if (count($categories) > 0): ?>
                                <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td><?= (int) $category["id"] ?></td>
                                        <td><?= htmlspecialchars($category["name"], ENT_QUOTES, "UTF-8") ?></td>
                                        <td><?= (int) $category["service_count"] ?></td>
                                        <td>
                                            <form method="POST" style="display:inline">
                                                <input type="hidden" name="delete_id" value="<?= (int) $category["id"] ?>">
                                                <button class="small-action delete" type="submit" title="Fshi kategorinë" onclick="return confirm('Të fshihet kjo kategori?');"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">Nuk ka ende kategori.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="empty-message" id="emptyMessage" hidden>Nuk u gjet asnjë rezultat.</p>
            </div>

            <div class="panel-card">
                <div class="panel-heading">
                    <div>
                        <h3>Shto kategori të re</h3>
                        <p>Emri do të shfaqet te ofruesit</p>
                    </div>
                </div>

                <form method="POST" class="profile-card">
                    <label for="name">Emri i kategorisë</label>
                    <input type="text" id="name" name="name" placeholder="p.sh. Hidraulik" required>
                    <button class="primary-action" type="submit">
                        <i class="fa-solid fa-plus"></i>
                        Shto kategori
                    </button>
                </form>
            </div>
        </div>

<?php require "includes/layout-end.php"; ?>
