<?php

require_once "config/database.php";

$name = "Anisa Jerliu";
$email = "admin@gjejsherbim.com";
$password = password_hash("Admin12345", PASSWORD_DEFAULT);

$sql = "SELECT id FROM users WHERE email = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);

if ($stmt->fetch()) {
    echo "Administratori veç ekziston në databazë!";
} else {

    $sql = "INSERT INTO users (name, email, password, role)
            VALUES (?, ?, ?, 'admin')";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $email, $password]);

    echo "Administratori u krijua me sukses!";
}

?>
