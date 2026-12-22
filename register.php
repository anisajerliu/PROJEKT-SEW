
<?php

session_start();
require_once "config/database.php";

$error = "";
$success = "";
$showLoginLink = true;

$name = "";
$email = "";
$role = "klient";
$phone = "";
$location = "";
$offeredService = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "klient";
    $phone = trim($_POST["phone"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $offeredService = trim($_POST["offered_service"] ?? "");

    if ($name == "" || $email == "" || $password == "") {
        $error = "Ju lutem plotësoni të gjitha fushat.";
    }
    elseif (strlen($name) < 3) {
        $error = "Emri duhet të ketë së paku 3 karaktere.";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Ju lutem shkruani një email të vlefshëm.";
    }
    elseif (strlen($password) < 6) {
        $error = "Fjalëkalimi duhet të ketë së paku 6 karaktere.";
    }
    elseif (!in_array($role, ["klient", "ofrues"])) {
        $error = "Roli i zgjedhur nuk është i vlefshëm.";
    }
    elseif ($role == "ofrues" && ($phone == "" || $location == "" || $offeredService == "")) {
        $error = "Ofruesi duhet të plotësojë telefonin, vendin dhe shërbimin që ofron.";
    }
    else {

        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);

        $blockedStmt = $pdo->prepare("SELECT id FROM blocked_emails WHERE email = ?");
        $blockedStmt->execute([strtolower($email)]);

        if ($blockedStmt->fetch()) {

            $error = "Ky email nuk lejohet të regjistrohet në platformë.";

        } elseif ($stmt->fetch()) {

            $error = "Ky email është i regjistruar tashmë.";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $accountStatus = $role == "ofrues" ? "pending" : "approved";

            $sql = "INSERT INTO users (name, email, password, role, phone, location, offered_service, account_status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            try {

                $stmt->execute([
                    $name,
                    $email,
                    $hashedPassword,
                    $role,
                    $role == "ofrues" ? $phone : null,
                    $role == "ofrues" ? $location : null,
                    $role == "ofrues" ? $offeredService : null,
                    $accountStatus
                ]);

                if ($role == "ofrues") {
                    $success = "Të dhënat u dërguan, prisni derisa administratori t'ju pranojë.";
                    $showLoginLink = false;
                    try {
                        $notice = $pdo->prepare("INSERT INTO notifications (title, message) VALUES (?, ?)");
                        $notice->execute([
                            "Ofrues i ri",
                            $name . " kërkon të pranohet si ofrues."
                        ]);
                    } catch (PDOException $e) {
                    }
                } else {
                    $success = "Regjistrimi u realizua me sukses! Tani mund të kyçeni.";
                }

                $name = "";
                $email = "";
                $role = "klient";
                $phone = "";
                $location = "";
                $offeredService = "";

            } catch (PDOException $e) {

                $error = "Regjistrimi dështoi. Ju lutem provoni përsëri.";

            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sq">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Regjistrohu | GjejShërbim</title>

    <link rel="stylesheet" href="style.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<div class="register-page">

    <div class="register-container">

        <a href="index.php" class="register-logo">
            <i class="fa-solid fa-location-dot"></i>
            Gjej<span>Shërbim</span>
        </a>

        <div class="register-card">

            <div class="register-heading">

                <span class="section-label">MIRËSEVJEN</span>

                <h1>Krijo llogarinë tënde</h1>

                <p>
                    Regjistrohu në GjejShërbim dhe fillo të përdorësh platformën.
                </p>

            </div>

            <?php if ($error != ""): ?>

                <div class="register-message error-message">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <?php if ($success != ""): ?>

                <div class="register-message success-message">
                    <i class="fa-solid fa-circle-check"></i>

                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>

                    <?php if ($showLoginLink): ?>
                    <br><br>
                    <a href="login.php">Kyçu në llogarinë tënde</a>
                    <?php endif; ?>
                </div>

            <?php endif; ?>

            <form action="register.php" method="POST">

                <label for="name">Emri dhe mbiemri</label>

                <div class="register-input">
                    <i class="fa-regular fa-user"></i>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Shkruaj emrin dhe mbiemrin"
                        value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        minlength="3">
                </div>

                <label for="email">Email</label>

                <div class="register-input">
                    <i class="fa-regular fa-envelope"></i>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="emri@email.com"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                        required>
                </div>

                <label for="password">Fjalëkalimi</label>

                <div class="register-input">
                    <i class="fa-solid fa-lock"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Së paku 6 karaktere"
                        required
                        minlength="6">
                </div>

                <label for="role">Dua të regjistrohem si</label>

                <div class="register-input">
                    <i class="fa-solid fa-user-tag"></i>

                    <select name="role" id="role" required>

                        <option value="klient"
                            <?= $role == "klient" ? "selected" : "" ?>>
                            Klient - Kërkoj shërbime
                        </option>

                        <option value="ofrues"
                            <?= $role == "ofrues" ? "selected" : "" ?>>
                            Ofrues - Ofroj shërbime
                        </option>

                    </select>
                </div>

                <div id="ofruesFields" class="ofrues-extra-fields" <?= $role == "ofrues" ? "" : "hidden" ?>>
                    <label for="phone">Numri i telefonit</label>
                    <div class="register-input">
                        <i class="fa-solid fa-phone"></i>
                        <input type="text" id="phone" name="phone" placeholder="+383 44 000 000" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <label for="offered_service">Çfarë shërbimi ofron?</label>
                    <div class="register-input">
                        <i class="fa-solid fa-briefcase"></i>
                        <input type="text" id="offered_service" name="offered_service" placeholder="p.sh. Elektricist" value="<?= htmlspecialchars($offeredService, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <label for="location">Në cilin vend jepet shërbimi?</label>
                    <div class="register-input">
                        <i class="fa-solid fa-location-dot"></i>
                        <input type="text" id="location" name="location" placeholder="p.sh. Prishtinë" value="<?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <button type="submit" class="register-submit">
                    Krijo llogarinë
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

            </form>

            <div class="register-footer">

                <p>
                    Ke tashmë llogari?
                    <a href="login.php">Kyçu këtu</a>
                </p>

                <a href="index.php" class="register-back">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kthehu në kryefaqe
                </a>

            </div>

        </div>

    </div>

</div>

<script>
document.getElementById("role")?.addEventListener("change", function () {
    const extra = document.getElementById("ofruesFields");
    if (extra) extra.hidden = this.value !== "ofrues";
});
</script>

</body>
</html>
