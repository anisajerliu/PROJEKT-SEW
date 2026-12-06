
<?php

session_start();
require_once "config/database.php";

$error = "";
$success = "";

$name = "";
$email = "";
$role = "klient";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "klient";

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
    else {

        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);

        if ($stmt->fetch()) {

            $error = "Ky email është i regjistruar tashmë.";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (name, email, password, role)
                    VALUES (?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            try {

                $stmt->execute([
                    $name,
                    $email,
                    $hashedPassword,
                    $role
                ]);

                $success = "Regjistrimi u realizua me sukses! Tani mund të kyçeni.";

                $name = "";
                $email = "";
                $role = "klient";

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

                    <br><br>

                    <a href="login.php">Kyçu në llogarinë tënde</a>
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

</body>
</html>
