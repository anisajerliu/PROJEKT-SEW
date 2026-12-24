<?php

require_once "../config/database.php";
require_once "../config/locations.php";
require_once "includes/auth.php";

$userId = (int) $_SESSION["user_id"];
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $categoryId = (int) ($_POST["category_id"] ?? 0);
    $description = trim($_POST["description"] ?? "");

    // Çmimi është opsional: bosh = "Çmim sipas marrëveshjes"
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

    // Lokacioni, disponueshmëria dhe përvoja janë opsionale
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

    $imagePath = null;
    $file = $_FILES["image"] ?? null;

    if ($name === "" || $description === "" || $categoryId < 1) {
        $error = "Plotëso të gjitha fushat.";
    } elseif ($priceInvalid) {
        $error = "Çmimi duhet të jetë një numër pozitiv (p.sh. 25 ose 12.50).";
    } elseif ($experienceInvalid) {
        $error = "Përvoja duhet të jetë numër i plotë vitesh (0 deri 60).";
    } elseif ($file && $file["error"] !== UPLOAD_ERR_NO_FILE) {
        // Validimi i fotos së biznesit (opsionale)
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
                    $imagePath = "uploads/services/" . $fileName;
                } else {
                    $error = "Fotoja nuk mund të ruhej në server.";
                }
            }
        }
    }

    if ($error === "" && $name !== "" && $description !== "" && $categoryId >= 1) {
        $check = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
        $check->execute([$categoryId]);

        if (!$check->fetch()) {
            $error = "Kategoria e zgjedhur nuk është e vlefshme.";
        } else {
            $placeForGeo = $location;
            if ($placeForGeo === "") {
                $prof = $pdo->prepare("SELECT location FROM users WHERE id = ?");
                $prof->execute([$userId]);
                $placeForGeo = (string) ($prof->fetchColumn() ?: "");
            }
            [$lat, $lng] = gjej_geocode_location($placeForGeo);
            $stmt = $pdo->prepare("
                INSERT INTO services (user_id, category_id, name, description, status, image, price, location, availability, experience, latitude, longitude)
                VALUES (?, ?, ?, ?, 'Në pritje', ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId, $categoryId, $name, $description, $imagePath, $price,
                $location !== "" ? $location : null,
                $availability !== "" ? $availability : null,
                $experience,
                $lat,
                $lng
            ]);

            try {
                $notice = $pdo->prepare("INSERT INTO notifications (title, message) VALUES (?, ?)");
                $notice->execute([
                    "Shërbim i ri",
                    ($_SESSION["user_name"] ?? "Një ofrues") . " shtoi shërbimin “" . $name . "”."
                ]);
            } catch (PDOException $e) {
            }

            header("Location: sherbimet.php?added=1");
            exit;
        }
    }
}

$activePage = "shto-sherbim";
$pageTitle = "Shto shërbim";
$pageSubtitle = "Shërbimi dërgohet te admini për aprovim";
$pageHeadTitle = "Shto shërbim | Ofrues";

require_once "includes/layout-start.php";

$categories = [];
try {
    $categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

?>

        <div class="page-heading">
            <div>
                <h1>Shto një shërbim të ri</h1>
                <p>Pas dërgimit, shërbimi mbetet “Në pritje” derisa ta aprovojë administratori.</p>
            </div>
        </div>

        <?php if ($error !== ""): ?>
            <p class="flash-error"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <div class="panel-card">
            <form method="POST" enctype="multipart/form-data" class="profile-card">
                <label for="name">Emri i shërbimit</label>
                <input type="text" id="name" name="name" placeholder="p.sh. Riparim kompjuterësh" value="<?= htmlspecialchars($_POST["name"] ?? "", ENT_QUOTES, "UTF-8") ?>" required>

                <label for="category_id">Kategoria</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Zgjidh kategorinë</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category["id"] ?>" <?= ((int) ($_POST["category_id"] ?? 0) === (int) $category["id"]) ? "selected" : "" ?>>
                            <?= htmlspecialchars($category["name"], ENT_QUOTES, "UTF-8") ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="price">Çmimi (€) - opsionale</label>
                <input type="number" id="price" name="price" min="0" max="100000" step="0.01" placeholder="p.sh. 25" value="<?= htmlspecialchars($_POST["price"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                <label style="display:flex;align-items:center;gap:8px;margin-top:8px;cursor:pointer">
                    <input type="checkbox" id="negotiable" name="negotiable" style="width:auto;margin:0"<?= (isset($_POST["negotiable"])) ? " checked" : "" ?>>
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
                <small>Çmimi nga i cili fillon shërbimi. Lëre bosh nëse çmimi është sipas marrëveshjes.</small>

                <label for="location">Lokacioni - opsionale</label>
                <input type="text" id="location" name="location" maxlength="120" placeholder="p.sh. Prishtinë, Ulpiana" value="<?= htmlspecialchars($_POST["location"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                <small>Shkruaj qytetin dhe lagjen nëse e di, që klientët të gjejnë shërbimin më të afërt. Nëse e lë bosh, përdoret lokacioni i profilit tënd.</small>

                <label for="experience">Përvoja (vite) - opsionale</label>
                <input type="number" id="experience" name="experience" min="0" max="60" step="1" placeholder="p.sh. 5" value="<?= htmlspecialchars($_POST["experience"] ?? "", ENT_QUOTES, "UTF-8") ?>">

                <label for="availability">Disponueshmëria - opsionale</label>
                <input type="text" id="availability" name="availability" maxlength="150" placeholder="p.sh. E hënë - e shtunë, 08:00-17:00" value="<?= htmlspecialchars($_POST["availability"] ?? "", ENT_QUOTES, "UTF-8") ?>">

                <label for="description">Përshkrimi</label>
                <textarea id="description" name="description" placeholder="Përshkruaj shërbimin që ofron..." required><?= htmlspecialchars($_POST["description"] ?? "", ENT_QUOTES, "UTF-8") ?></textarea>

                <label for="image">Foto e biznesit (opsionale)</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG ose WEBP, maksimumi 2 MB.</small>
                <img id="imagePreview" alt="Parapamje e fotos" hidden style="max-width:240px;border-radius:12px;margin-top:10px;">

                <button class="primary-action" type="submit">
                    <i class="fa-solid fa-paper-plane"></i>
                    Dërgo për aprovim
                </button>
            </form>
        </div>

<script>
document.getElementById("image").addEventListener("change", function () {
    var preview = document.getElementById("imagePreview");
    var file = this.files[0];
    if (!file) { preview.hidden = true; return; }
    if (file.size > 2 * 1024 * 1024) {
        alert("Fotoja mund të jetë maksimumi 2 MB.");
        this.value = "";
        preview.hidden = true;
        return;
    }
    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
});
</script>

<?php require "includes/layout-end.php"; ?>
