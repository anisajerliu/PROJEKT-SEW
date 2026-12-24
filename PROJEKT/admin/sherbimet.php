<?php

require_once "../config/database.php";
require_once "includes/auth.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["service_id"], $_POST["status"])) {
    $allowed = ["Aprovuar", "Refuzuar", "Në pritje"];
    $status = $_POST["status"];

    if (in_array($status, $allowed, true)) {
        $stmt = $pdo->prepare("UPDATE services SET status = ? WHERE id = ?");
        $stmt->execute([$status, (int) $_POST["service_id"]]);
    }

    header("Location: sherbimet.php");
    exit;
}

$activePage = "sherbimet";
$pageTitle = "Shërbimet";
$pageSubtitle = "Aprovo, refuzo ose shiko shërbimet e platformës";
$pageHeadTitle = "Shërbimet | Admin";

require_once "includes/layout-start.php";

$services = [];
try {
    $services = $pdo->query("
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
               users.name AS provider,
               categories.name AS category
        FROM services
        INNER JOIN users ON services.user_id = users.id
        LEFT JOIN categories ON services.category_id = categories.id
        ORDER BY services.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
}

$total = count($services);
$pending = count(array_filter($services, fn($item) => $item["status"] === "Në pritje"));
$approved = count(array_filter($services, fn($item) => $item["status"] === "Aprovuar"));
$rejected = count(array_filter($services, fn($item) => $item["status"] === "Refuzuar"));

// Filtri nga kartat e panelit (?status=...)
$filter = $_GET["status"] ?? "";
$visible = $filter === "" ? $services : array_filter($services, fn($row) => $row["status"] === $filter);

function service_status_class($status) {
    if ($status === "Aprovuar") return "approved";
    if ($status === "Në pritje") return "pending";
    if ($status === "Refuzuar") return "rejected";
    return "new";
}

?>

        <div class="page-heading">
            <div>
                <h1>Menaxhimi i shërbimeve</h1>
                <p>Shiko të gjitha shërbimet dhe ndrysho statusin e tyre.</p>
            </div>
        </div>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-briefcase"></i></div>
                <p>Gjithsej</p>
                <h2><?= $total ?></h2>
                <small>Shërbime në platformë</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon yellow"><i class="fa-solid fa-clock"></i></div>
                <p>Në pritje</p>
                <h2><?= $pending ?></h2>
                <small>Presin aprovim</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-check"></i></div>
                <p>Aprovuar</p>
                <h2><?= $approved ?></h2>
                <small>Shërbime aktive</small>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fa-solid fa-xmark"></i></div>
                <p>Refuzuar</p>
                <h2><?= $rejected ?></h2>
                <small>Nuk u pranuan</small>
            </div>
        </section>

        <div class="panel-card">
            <div class="table-tools">
                <input type="search" id="tableSearch" placeholder="Kërko shërbim, ofrues ose kategori...">
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Shërbimi</th>
                            <th>Ofruesi</th>
                            <th>Kategoria</th>
                            <th>Çmimi</th>
                            <th>Lokacioni</th>
                            <th>Përvoja dhe orari</th>
                            <th>Statusi</th>
                            <th>Data</th>
                            <th>Veprimet</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php if (count($visible) > 0): ?>
                            <?php foreach ($visible as $service): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($service["image"])): ?>
                                            <a href="../<?= htmlspecialchars($service["image"], ENT_QUOTES, "UTF-8") ?>" target="_blank" rel="noopener">
                                                <img src="../<?= htmlspecialchars($service["image"], ENT_QUOTES, "UTF-8") ?>" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:10px;">
                                            </a>
                                        <?php else: ?>
                                            <span>—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($service["name"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars($service["provider"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars($service["category"] ?? "Pa kategori", ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= ((float) ($service["price"] ?? 0) > 0) ? htmlspecialchars(rtrim(rtrim(number_format((float) $service["price"], 2, ".", ""), "0"), "."), ENT_QUOTES, "UTF-8") . "€" : "Sipas marrëveshjes" ?></td>
                                    <td><?= htmlspecialchars($service["service_location"] ?: "—", ENT_QUOTES, "UTF-8") ?></td>
                                    <td>
                                        <?php $hasExp = isset($service["experience"]) && (int) $service["experience"] > 0; $hasAvail = !empty($service["availability"]); ?>
                                        <?php if ($hasExp): ?><div>Përvoja: <?= (int) $service["experience"] ?> <?= (int) $service["experience"] === 1 ? "vit" : "vite" ?></div><?php endif; ?>
                                        <?php if ($hasAvail): ?><div>Orari: <?= htmlspecialchars($service["availability"], ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>
                                        <?php if (!$hasExp && !$hasAvail): ?><span>—</span><?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status <?= service_status_class($service["status"]) ?>">
                                            <?= htmlspecialchars($service["status"], ENT_QUOTES, "UTF-8") ?>
                                        </span>
                                    </td>
                                    <td><?= date("d.m.Y", strtotime($service["created_at"])) ?></td>
                                    <td class="actions">
                                        <form method="POST" class="inline-actions">
                                            <input type="hidden" name="service_id" value="<?= (int) $service["id"] ?>">
                                            <button class="small-action edit" name="status" value="Aprovuar" title="Aprovo" type="submit">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                            <button class="small-action delete" name="status" value="Refuzuar" title="Refuzo" type="submit">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10">Nuk ka ende shërbime të shtuara.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="empty-message" id="emptyMessage" hidden>Nuk u gjet asnjë rezultat.</p>
        </div>

<?php require "includes/layout-end.php"; ?>
