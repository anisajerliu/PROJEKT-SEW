<?php

require_once "../config/database.php";
require_once "../config/locations.php";
require_once "includes/auth.php";

$userId = (int) $_SESSION["user_id"];
$serviceId = (int) ($_GET["id"] ?? $_POST["id"] ?? 0);
$error = "";

// Pas ndryshimit, shërbimi kthehet "Në pritje" që ta aprovojë përsëri admini.
// Nëse nuk do aprovim të ri, ndryshoje në false.
$needsReapproval = true;

// Merr shërbimin (vetëm nëse i takon këtij ofruesi)
$find = $pdo->prepare("SELECT * FROM services WHERE id = ? AND user_id = ?");
$find->execute([$serviceId, $userId]);
$service = $find->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header("Location: sherbimet.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $categoryId = (int) ($_POST["category_id"] ?? 0);
    $description = trim($_POST["description"] ?? "");

    $priceRaw = str_replace(",", ".", trim($_POST["price"] ?? ""));
    $price = null;
    $priceInvalid = false;
    if ($priceRaw !== "") {
        if (is_numeric($priceRaw) && (float) $priceRaw >= 0 && (float) $priceRaw <= 100000) {
            $price = (float) $priceRaw > 0 ? round((float) $priceRaw, 2) : null;
        } else {
            $priceInvalid = true;
        }
    }

    $location = mb_substr(trim($_POST["location"] ?? ""), 0, 120);
    $availability = mb_substr(trim($_POST["availability"] ?? ""), 0, 150);
    $experienceRaw = trim($_POST["experience"] ?? "");
    $experience = null;
    $experienceInvalid = false;
    if ($experienceRaw !== "") {
        if (ctype_digit($experienceRaw) && (int) $experienceRaw <= 60) {
            $experience = (int) $experienceRaw;
        } else {
            $experienceInvalid = true;
        }
    }

    $newImagePath = null;
    $file = $_FILES["image"] ?? null;

    if ($name === "" || $description === "" || $categoryId < 1) {
        $error = "Plotëso të gjitha fushat.";
    } elseif ($priceInvalid) {
        $error = "Çmimi duhet të jetë një numër pozitiv (p.sh. 25 ose 12.50).";
    } elseif ($experienceInvalid) {
        $error = "Përvoja duhet të jetë numër i plotë vitesh (0 deri 60).";
    } elseif ($file && $file["error"] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

        if ($file["error"] !== UPLOAD_ERR_OK) {
            $error = "Fotoja nuk u ngarkua. Provo përsëri me një foto më të vogël.";
        } elseif ($file["size"] > 2 * 1024 * 1024) {
            $error = "Fotoja mund të jetë maksimumi 2 MB.";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file["tmp_name"]);

            if (!isset($allowed[$mime]) || @getimagesize($file["tmp_name"]) === false) {
                $error = "Lejohen vetëm foto JPG, PNG ose WEBP.";
            } else {
                $uploadDir = __DIR__ . "/../uploads/services/";
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $fileName = bin2hex(random_bytes(16)) . "." . $allowed[$mime];

                if (move_uploaded_file($file["tmp_name"], $uploadDir . $fileName)) {
                    $newImagePath = "uploads/services/" . $fileName;
                } else {
                    $error = "Fotoja nuk mund të ruhej në server.";
                }
            }
        }
    }

    if ($error === "") {
        $check = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
        $check->execute([$categoryId]);

        if (!$check->fetch()) {
            $error = "Kategoria e zgjedhur nuk është e vlefshme.";
        } else {
            $imageToSave = $newImagePath !== null ? $newImagePath : $service["image"];
            $newStatus = $needsReapproval ? "Në pritje" : $service["status"];

            $placeForGeo = $location !== "" ? $location : (string) ($service["location"] ?? "");
            if ($placeForGeo === "") {
                $prof = $pdo->prepare("SELECT location FROM users WHERE id = ?");
                $prof->execute([$userId]);
                $placeForGeo = (string) ($prof->fetchColumn() ?: "");
            }
            [$lat, $lng] = gjej_geocode_location($placeForGeo, $serviceId);
            $stmt = $pdo->prepare("
                UPDATE services
                SET category_id = ?, name = ?, description = ?, status = ?, image = ?,
                    price = ?, location = ?, availability = ?, experience = ?, latitude = ?, longitude = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([
                $categoryId, $name, $description, $newStatus, $imageToSave, $price,
                $location !== "" ? $location : null,
                $availability !== "" ? $availability : null,
                $experience,
                $lat,
                $lng,
                $serviceId, $userId
            ]);

            // Fshi foton e vjetër kur ngarkohet një e re
            if ($newImagePath !== null && !empty($service["image"]) && strpos($service["image"], "uploads/services/") === 0) {
                $oldFile = __DIR__ . "/../" . $service["image"];
                if (is_file($oldFile)) {
                    unlink($oldFile);
                }
            }

            if ($needsReapproval) {
                try {
                    $notice = $pdo->prepare("INSERT INTO notifications (title, message) VALUES (?, ?)");
                    $notice->execute([
                        "Shërbim i ndryshuar",
                        ($_SESSION["user_name"] ?? "Një ofrues") . " ndryshoi shërbimin “" . $name . "” dhe pret aprovim."
                    ]);
                } catch (PDOException $e) {
                }
            }

            header("Location: sherbimet.php?updated=1");
            exit;
        }
    }

    // Në rast gabimi, mbaj vlerat që i shkroi përdoruesi
    $service["name"] = $name;
    $service["category_id"] = $categoryId;
    $service["description"] = $description;
    $service["price"] = $priceRaw;
    $service["location"] = $location;
    $service["availability"] = $availability;
    $service["experience"] = $experienceRaw;
}

$activePage = "sherbimet";
$pageTitle = "Ndrysho shërbimin";
$pageSubtitle = "Përditëso të dhënat e shërbimit";
$pageHeadTitle = "Ndrysho shërbimin | Ofrues";

require_once "includes/layout-start.php";

$categories = [];
try {
    $categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

function ev($value) {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

?>

        <div class="page-heading">
            <div>
                <h1>Ndrysho shërbimin</h1>
                <p>
                    <?php if ($needsReapproval): ?>
                        Pas ruajtjes, shërbimi kthehet “Në pritje” derisa ta aprovojë përsëri administratori.
                    <?php else: ?>
                        Ndryshimet ruhen menjëherë.
                    <?php endif; ?>
                </p>
            </div>
            <a class="primary-action" href="sherbimet.php">
                <i class="fa-solid fa-arrow-left"></i>
                Kthehu
            </a>
        </div>

        <?php if ($error !== ""): ?>
            <p class="flash-error"><?= ev($error) ?></p>
        <?php endif; ?>

        <div class="panel-card">
            <form method="POST" enctype="multipart/form-data" class="profile-card">
                <input type="hidden" name="id" value="<?= (int) $service["id"] ?>">

                <label for="name">Emri i shërbimit</label>
                <input type="text" id="name" name="name" value="<?= ev($service["name"]) ?>" required>

                <label for="category_id">Kategoria</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Zgjidh kategorinë</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category["id"] ?>" <?= ((int) $service["category_id"] === (int) $category["id"]) ? "selected" : "" ?>>
                            <?= ev($category["name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="price">Çmimi (€) - opsionale</label>
                <input type="number" id="price" name="price" min="0" max="100000" step="0.01" value="<?= ev($service["price"] !== null && $service["price"] !== "" ? rtrim(rtrim(number_format((float) $service["price"], 2, ".", ""), "0"), ".") : "") ?>">
                <label style="display:flex;align-items:center;gap:8px;margin-top:8px;cursor:pointer">
                    <input type="checkbox" id="negotiable" name="negotiable" style="width:auto;margin:0"<?= (isset($_POST["negotiable"]) || ($_SERVER["REQUEST_METHOD"] !== "POST" && (float) ($service["price"] ?? 0) <= 0)) ? " checked" : "" ?>>
                    Sipas marrëveshjes
                </label>
                <script>
                (function () {
                    const box = document.getElementById("negotiable");
                    const price = document.getElementById("price");
                    const update = () => { price.disabled = box.checked; if (box.checked) price.value = ""; };
                    box.addEventListener("change", update);
                    update();
                })();
                </script>
                <small>Lëre bosh nëse çmimi është sipas marrëveshjes.</small>

                <label for="location">Lokacioni - opsionale</label>
                <input type="text" id="location" name="location" maxlength="120" placeholder="p.sh. Prishtinë, Ulpiana" value="<?= ev($service["location"]) ?>">
                <small>Qyteti ose lagja ndihmon klientët të gjejnë shërbimin më të afërt.</small>

                <label for="experience">Përvoja (vite) - opsionale</label>
                <input type="number" id="experience" name="experience" min="0" max="60" step="1" value="<?= ev($service["experience"]) ?>">

                <label for="availability">Disponueshmëria - opsionale</label>
                <input type="text" id="availability" name="availability" maxlength="150" value="<?= ev($service["availability"]) ?>">

                <label for="description">Përshkrimi</label>
                <textarea id="description" name="description" required><?= ev($service["description"]) ?></textarea>

                <label for="image">Foto e biznesit (opsionale)</label>
                <?php if (!empty($service["image"])): ?>
                    <img src="../<?= ev($service["image"]) ?>" alt="Fotoja aktuale" style="max-width:240px;border-radius:12px;margin-bottom:10px;">
                    <small>Fotoja aktuale. Zgjidh një foto të re vetëm nëse do ta ndërrosh.</small>
                <?php endif; ?>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG ose WEBP, maksimumi 2 MB.</small>

                <button class="primary-action" type="submit">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Ruaj ndryshimet
                </button>
            </form>
        </div>

<?php require "includes/layout-end.php"; ?>
