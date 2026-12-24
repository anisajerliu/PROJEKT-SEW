<?php

require_once "../config/database.php";
require_once "includes/auth.php";

$feedback = "";
$userId = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $offered = trim($_POST["offered_service"] ?? "");

    if ($name === "" || $email === "") {
        $feedback = "Plotëso të gjitha fushat.";
    } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $feedback = "Emri dhe mbiemri duhet të ketë të paktën 3 shkronja.";
    } elseif ($phone !== "" && !preg_match('/^\+?[0-9 ()\-]{6,20}$/', $phone)) {
        $feedback = "Numri i telefonit nuk është i vlefshëm.";
    } elseif (mb_strlen($location) > 120 || mb_strlen($offered) > 150) {
        $feedback = "Vendi ose shërbimi është shumë i gjatë.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $feedback = "Email-i nuk është i vlefshëm.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $userId]);

        if ($check->fetch()) {
            $feedback = "Ky email përdoret tashmë nga një llogari tjetër.";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, location = ?, offered_service = ? WHERE id = ? AND role = 'ofrues'");
            $stmt->execute([$name, $email, $phone ?: null, $location ?: null, $offered ?: null, $userId]);
            $_SESSION["user_name"] = $name;
            header("Location: profili.php?saved=1");
            exit;
        }
    }
}

$activePage = "profili";
$pageTitle = "Profili";
$pageSubtitle = "Të dhënat e llogarisë së ofruesit";
$pageHeadTitle = "Profili | Ofrues";

require_once "includes/layout-start.php";

$stmt = $pdo->prepare("SELECT name, email, phone, location, offered_service, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    $profile = [
        "name" => $_SESSION["user_name"] ?? "Ofrues",
        "email" => "",
        "phone" => "",
        "location" => "",
        "offered_service" => "",
        "created_at" => date("Y-m-d H:i:s")
    ];
}

?>

        <div class="page-heading">
            <div>
                <h1>Profili i ofruesit</h1>
                <p>Ndrysho emrin, emailin, telefonin, vendin dhe shërbimin që ofron.</p>
            </div>
        </div>

        <?php if (isset($_GET["saved"])): ?>
            <p class="flash-success">Profili u ruajt me sukses.</p>
        <?php elseif ($feedback !== ""): ?>
            <p class="flash-error"><?= htmlspecialchars($feedback, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <div class="panel-card profile-card">
            <div class="profile-avatar">
                <i class="fa-solid fa-user-tie"></i>
            </div>

            <form method="POST" class="profile-card" style="width:100%; max-width:100%;">
                <label for="name">Emri dhe mbiemri</label>
                <input id="name" name="name" value="<?= htmlspecialchars($profile["name"], ENT_QUOTES, "UTF-8") ?>" required>

                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= htmlspecialchars($profile["email"], ENT_QUOTES, "UTF-8") ?>" required>

                <label for="phone">Numri i telefonit</label>
                <input id="phone" name="phone" type="tel" value="<?= htmlspecialchars((string) ($_POST["phone"] ?? $profile["phone"]), ENT_QUOTES, "UTF-8") ?>" placeholder="+383 44 000 000">

                <label for="location">Vendi</label>
                <input id="location" name="location" value="<?= htmlspecialchars((string) ($_POST["location"] ?? $profile["location"]), ENT_QUOTES, "UTF-8") ?>" placeholder="p.sh. Prishtinë">

                <label for="offered_service">Çfarë shërbimi ofron?</label>
                <input id="offered_service" name="offered_service" value="<?= htmlspecialchars((string) ($_POST["offered_service"] ?? $profile["offered_service"]), ENT_QUOTES, "UTF-8") ?>" placeholder="p.sh. Pastrim tepihësh">

                <p class="demo-note">Llogaria u krijua më <?= date("d.m.Y", strtotime($profile["created_at"])) ?>.</p>

                <button class="primary-action" type="submit">Ruaj ndryshimet</button>
            </form>
        </div>

<?php require "includes/layout-end.php"; ?>
