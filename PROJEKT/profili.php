<?php

session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "klient") {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$error = "";
$success = "";

$stmt = $pdo->prepare("SELECT name, email, phone, location, created_at FROM users WHERE id = ? AND role = 'klient'");
$stmt->execute([$userId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    header("Location: logout.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $error = "Emri dhe mbiemri duhet të ketë të paktën 3 shkronja.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email-i nuk është i vlefshëm.";
    } elseif ($phone !== "" && !preg_match('/^\+?[0-9 ()\-]{6,20}$/', $phone)) {
        $error = "Numri i telefonit nuk është i vlefshëm.";
    } elseif (mb_strlen($location) > 120) {
        $error = "Vendi është shumë i gjatë.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $userId]);

        if ($check->fetch()) {
            $error = "Ky email përdoret tashmë nga një llogari tjetër.";
        } else {
            $passwordHash = null;

            if ($newPassword !== "") {
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $hash = (string) $stmt->fetchColumn();

                if (!password_verify($currentPassword, $hash)) {
                    $error = "Fjalëkalimi aktual nuk është i saktë.";
                } elseif (strlen($newPassword) < 6) {
                    $error = "Fjalëkalimi i ri duhet të ketë të paktën 6 karaktere.";
                } else {
                    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                }
            }

            if ($error === "") {
                if ($passwordHash !== null) {
                    $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, location = ?, password = ? WHERE id = ? AND role = 'klient'")
                        ->execute([$name, $email, $phone ?: null, $location ?: null, $passwordHash, $userId]);
                } else {
                    $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, location = ? WHERE id = ? AND role = 'klient'")
                        ->execute([$name, $email, $phone ?: null, $location ?: null, $userId]);
                }
                $_SESSION["user_name"] = $name;
                header("Location: profili.php?saved=1");
                exit;
            }
        }
    }

    // Mbaj vlerat e shkruara nëse ka gabim
    $profile["name"] = $name;
    $profile["email"] = $email;
    $profile["phone"] = $phone;
    $profile["location"] = $location;
}

if (isset($_GET["saved"])) {
    $success = "Profili u ruajt me sukses.";
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profili im | GjejShërbim</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "DM Sans", sans-serif; background: #fff7ed; color: #0f172a; }
        .top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 16px 24px; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .top strong span { color: #f97316; }
        .top nav { display: flex; gap: 20px; }
        .top a { color: #f97316; font-weight: 700; text-decoration: none; }
        .wrap { max-width: 640px; margin: 32px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 20px; padding: 32px; box-shadow: 0 10px 30px rgba(15,23,42,.08); }
        .avatar { width: 72px; height: 72px; border-radius: 50%; background: #f97316; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; font-weight: 700; margin-bottom: 12px; }
        h1 { margin: 0 0 4px; font-size: 1.6rem; }
        .sub { color: #64748b; margin: 0 0 24px; }
        label { display: block; font-weight: 600; color: #334155; margin-top: 16px; }
        input { width: 100%; margin-top: 6px; padding: 12px 14px; border: 1px solid #e2e8f0; border-radius: 12px; font: inherit; }
        input:focus { outline: 2px solid #fdba74; border-color: #f97316; }
        h2 { font-size: 1.05rem; margin: 28px 0 0; padding-top: 20px; border-top: 1px solid #e2e8f0; }
        small { color: #64748b; }
        button { margin-top: 24px; width: 100%; background: #f97316; color: #fff; border: 0; border-radius: 12px; padding: 14px; font: inherit; font-weight: 700; cursor: pointer; }
        .ok { background: #dcfce7; color: #166534; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; }
        .err { background: #fee2e2; color: #991b1b; padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="top">
    <strong>Gjej<span>Shërbim</span></strong>
    <nav>
        <a href="index.php">Ballina</a>
        <a href="chat.php">Mesazhet</a>
        <a href="logout.php">Çkyçu</a>
    </nav>
</div>

<div class="wrap">
    <div class="card">
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($profile["name"], 0, 1))) ?></div>
        <h1>Profili im</h1>
        <p class="sub">Anëtar që nga <?= e(date("d.m.Y", strtotime($profile["created_at"]))) ?></p>

        <?php if ($success !== ""): ?><p class="ok"><?= e($success) ?></p><?php endif; ?>
        <?php if ($error !== ""): ?><p class="err"><?= e($error) ?></p><?php endif; ?>

        <form method="POST" autocomplete="off">
            <label for="name">Emri dhe mbiemri
                <input type="text" id="name" name="name" value="<?= e($profile["name"]) ?>" required minlength="3" maxlength="100">
            </label>

            <label for="email">Email
                <input type="email" id="email" name="email" value="<?= e($profile["email"]) ?>" required>
            </label>

            <label for="phone">Numri i telefonit
                <input type="tel" id="phone" name="phone" value="<?= e($profile["phone"]) ?>" placeholder="+383 44 000 000">
            </label>

            <label for="location">Vendi
                <input type="text" id="location" name="location" value="<?= e($profile["location"]) ?>" placeholder="p.sh. Prishtinë" maxlength="120">
            </label>

            <h2>Ndrysho fjalëkalimin <small>(opsionale)</small></h2>

            <label for="current_password">Fjalëkalimi aktual
                <input type="password" id="current_password" name="current_password" autocomplete="current-password">
            </label>

            <label for="new_password">Fjalëkalimi i ri
                <input type="password" id="new_password" name="new_password" minlength="6" autocomplete="new-password">
            </label>

            <button type="submit">Ruaj ndryshimet</button>
        </form>
    </div>
</div>
</body>
</html>
