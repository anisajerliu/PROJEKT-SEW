<?php

require_once "../config/database.php";
require_once "includes/auth.php";

$userId = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $find = $pdo->prepare("SELECT image FROM services WHERE id = ? AND user_id = ?");
    $find->execute([(int) $_POST["delete_id"], $userId]);
    $oldImage = $find->fetchColumn();

    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ? AND user_id = ?");
    $stmt->execute([(int) $_POST["delete_id"], $userId]);

    if ($stmt->rowCount() > 0 && $oldImage && strpos($oldImage, "uploads/services/") === 0) {
        $oldFile = __DIR__ . "/../" . $oldImage;
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }
    header("Location: sherbimet.php");
    exit;
}

$activePage = "sherbimet";
$pageTitle = "Shërbimet e mia";
$pageSubtitle = "Lista e shërbimeve që ke publikuar";
$pageHeadTitle = "Shërbimet e mia | Ofrues";

require_once "includes/layout-start.php";

$services = [];
try {
    $stmt = $pdo->prepare("
        SELECT services.id,
               services.name,
               services.description,
               services.status,
               services.image,
               services.price,
               services.location AS service_location,
               services.availability,
               services.experience,
               services.created_at,
               categories.name AS category
        FROM services
        LEFT JOIN categories ON services.category_id = categories.id
        WHERE services.user_id = ?
        ORDER BY services.created_at DESC
    ");
    $stmt->execute([$userId]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
}

function ofrues_status_class($status) {
    if ($status === "Aprovuar") return "approved";
    if ($status === "Në pritje") return "pending";
    if ($status === "Refuzuar") return "rejected";
    return "new";
}

?>

        <?php if (isset($_GET["updated"])): ?>
            <p class="flash-success">Ndryshimet u ruajtën.</p>
        <?php endif; ?>

        <?php if (isset($_GET["added"])): ?>
            <p class="flash-success">Shërbimi u dërgua dhe pret aprovimin e administratorit.</p>
        <?php endif; ?>

        <div class="page-heading">
            <div>
                <h1>Shërbimet e mia</h1>
                <p>Shiko statusin e shërbimeve, ndrysho ose fshi ato që nuk i do më.</p>
            </div>
            <a class="primary-action" href="shto-sherbim.php">
                <i class="fa-solid fa-plus"></i>
                Shto shërbim
            </a>
        </div>

        <div class="panel-card">
            <div class="table-tools">
                <input type="search" id="tableSearch" placeholder="Kërko shërbimin tënd...">
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Shërbimi</th>
                            <th>Kategoria</th>
                            <th>Çmimi</th>
                            <th>Lokacioni</th>
                            <th>Përshkrimi</th>
                            <th>Përvoja dhe orari</th>
                            <th>Statusi</th>
                            <th>Data</th>
                            <th>Veprimet</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php if (count($services) > 0): ?>
                            <?php foreach ($services as $service): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($service["image"])): ?>
                                            <img src="../<?= htmlspecialchars($service["image"], ENT_QUOTES, "UTF-8") ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:10px;">
                                        <?php else: ?>
                                            <span>—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($service["name"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars($service["category"] ?? "Pa kategori", ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= ((float) ($service["price"] ?? 0) > 0) ? htmlspecialchars(rtrim(rtrim(number_format((float) $service["price"], 2, ".", ""), "0"), "."), ENT_QUOTES, "UTF-8") . "€" : "Sipas marrëveshjes" ?></td>
                                    <td><?= htmlspecialchars($service["service_location"] ?: "—", ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars(mb_strimwidth((string) $service["description"], 0, 60, "..."), ENT_QUOTES, "UTF-8") ?></td>
                                    <td>
                                        <?php $hasExp = isset($service["experience"]) && (int) $service["experience"] > 0; $hasAvail = !empty($service["availability"]); ?>
                                        <?php if ($hasExp): ?><div>Përvoja: <?= (int) $service["experience"] ?> <?= (int) $service["experience"] === 1 ? "vit" : "vite" ?></div><?php endif; ?>
                                        <?php if ($hasAvail): ?><div>Orari: <?= htmlspecialchars($service["availability"], ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
                                        <?php if (!$hasExp && !$hasAvail): ?><span>—</span><?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status <?= ofrues_status_class($service["status"]) ?>">
                                            <?= htmlspecialchars($service["status"], ENT_QUOTES, "UTF-8") ?>
                                        </span>
                                    </td>
                                    <td><?= date("d.m.Y", strtotime($service["created_at"])) ?></td>
                                    <td class="actions">
                                        <div style="display:flex;align-items:center;gap:4px;">
                                            <a class="small-action edit" href="edit-sherbim.php?id=<?= (int) $service["id"] ?>" title="Ndrysho" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;"><i class="fa-solid fa-pen"></i></a>
                                            <form method="POST" class="inline-actions" onsubmit="return confirm('A dëshiron ta fshish këtë shërbim?');">
                                                <input type="hidden" name="delete_id" value="<?= (int) $service["id"] ?>">
                                                <button class="small-action delete" type="submit" title="Fshij">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10">Nuk ke ende shërbime. Shto të parin nga butoni lart.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="empty-message" id="emptyMessage" hidden>Nuk u gjet asnjë rezultat.</p>
        </div>

<?php require "includes/layout-end.php"; ?>
