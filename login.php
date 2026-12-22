<?php

session_start();
require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email == "" || $password == "") {

        $error = "Ju lutem plotësoni të gjitha fushat.";

    } else {

        // Kontrollimi i përdoruesit në databazë
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            $accountStatus = $user["account_status"] ?? "approved";

            if ($accountStatus == "blocked") {
                $error = "Llogaria juaj është bllokuar nga administratori.";
            } elseif ($user["role"] == "ofrues" && $accountStatus == "rejected") {
                $error = "Kërkesa juaj për ofrues u refuzua nga administratori.";
            } elseif ($user["role"] == "ofrues" && $accountStatus != "approved") {
                $error = "Të dhënat u dërguan, prisni derisa administratori t'ju pranojë.";
            } else {

            // Krijimi i sesionit
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["role"] = $user["role"];

            // Ruajtja e aktivitetit të kyçjes
            try {

                $sqlActivity = "INSERT INTO login_activity (user_id, email)
                                VALUES (?, ?)";

                $stmtActivity = $pdo->prepare($sqlActivity);

                $stmtActivity->execute([
                    $user["id"],
                    $user["email"]
                ]);

            } catch (PDOException $e) {

                error_log("Gabim gjatë ruajtjes së kyçjes: " . $e->getMessage());

            }

            // Ridrejtimi sipas rolit
            if ($user["role"] == "admin") {

                header("Location: admin/dashboard.php");

            } elseif ($user["role"] == "ofrues") {

                header("Location: ofrues/dashboard.php");

            } else {

                header("Location: index.php");

            }

            exit;

            }

        } else {

            $error = "Email ose fjalëkalimi është gabim.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="sq">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kyçu | GjejShërbim</title>

    <link rel="stylesheet" href="style.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>

<div class="auth-page">

    <div class="auth-container">

        <a href="index.php" class="auth-logo">

            <i class="fa-solid fa-location-dot"></i>

            Gjej<span>Shërbim</span>

        </a>

        <div class="auth-card">

            <div class="auth-heading">

                <span class="section-label">MIRËSEVJEN</span>

                <h1>Kyçu në llogari</h1>

                <p>
                    Kyçu për të vazhduar në platformën GjejShërbim.
                </p>

            </div>

            <?php if ($error != ""): ?>

                <div class="auth-message auth-error">

                    <i class="fa-solid fa-circle-exclamation"></i>

                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>

            <form action="login.php" method="POST">

                <label for="email">Email</label>

                <div class="auth-input">

                    <i class="fa-regular fa-envelope"></i>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="emri@email.com"
                        required>

                </div>

                <label for="password">Fjalëkalimi</label>

                <div class="auth-input">

                    <i class="fa-solid fa-lock"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Shkruaj fjalëkalimin"
                        required>

                </div>

                <button type="submit" class="auth-submit">

                    Kyçu

                    <i class="fa-solid fa-arrow-right"></i>

                </button>

            </form>

            <div class="auth-footer">

                <p>
                    Nuk ke llogari?

                    <a href="register.php">
                        Regjistrohu këtu
                    </a>
                </p>

                <a href="index.php" class="auth-back">

                    <i class="fa-solid fa-arrow-left"></i>

                    Kthehu në kryefaqe

                </a>

            </div>

        </div>

    </div>

</div>

</body>
</html>
