<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "ofrues") {
    header("Location: ../login.php");
    exit;
}

if (isset($pdo)) {
    $chk = $pdo->prepare("SELECT account_status FROM users WHERE id = ?");
    $chk->execute([(int) $_SESSION["user_id"]]);
    $row = $chk->fetch(PDO::FETCH_ASSOC);

    if (!$row || $row["account_status"] === "blocked") {
        session_destroy();
        header("Location: ../login.php");
        exit;
    }
}
