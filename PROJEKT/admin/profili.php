<?php

require_once "../config/database.php";
require_once "includes/auth.php";

$feedback = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($name === "" || $email === "") {
        $feedback = "Plotëso të gjitha fushat.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $_SESSION["user_id"]]);

        if ($check->fetch()) {
            $feedback = "Ky email përdoret tashmë nga një llogari tjetër.";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $stmt->execute([$name, $email, $_SESSION["user_id"]]);
            $_SESSION["user_name"] = $name;
            header("Location: profili.php?saved=1");
            exit;
        }
    }
}

$activePage = "profili";
$pageTitle = "Profili";
$pageSubtitle = "Të dhënat e llogarisë së administratorit";
$pageHeadTitle = "Profili | Admin";

require_once "includes/layout-start.php";

$stmt = $pdo->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    $profile = [
        "name" => $_SESSION["user_name"] ?? "Administratori",
        "email" => "",
        "created_at" => date("Y-m-d H:i:s")
    ];
}

?>

        <div class="page-heading">
            <div>
                <h1>Profili i administratorit</h1>
                <p>Ndrysho emrin dhe emailin e llogarisë sate.</p>
            </div>
        </div>

        <?php if (isset($_GET["saved"])): ?>
            <p class="flash-success">Profili u ruajt me sukses.</p>
        <?php elseif ($feedback !== ""): ?>
            <p class="flash-error"><?= htmlspecialchars($feedback, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <div class="panel-card profile-card">
            <div class="profile-avatar">
                <i class="fa-solid fa-user-shield"></i>
            </div>

            <form method="POST" class="profile-card" style="width:100%; max-width:100%;">
                <label for="name">Emri</label>
                <input id="name" name="name" value="<?= htmlspecialchars($profile["name"], ENT_QUOTES, "UTF-8") ?>" required>

                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= htmlspecialchars($profile["email"], ENT_QUOTES, "UTF-8") ?>" required>

                <p class="demo-note">Llogaria u krijua më <?= date("d.m.Y", strtotime($profile["created_at"])) ?>.</p>

                <button class="primary-action" type="submit">Ruaj ndryshimet</button>
            </form>
        </div>

<?php require "includes/layout-end.php"; ?>
