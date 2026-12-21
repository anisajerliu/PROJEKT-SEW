<?php

$host = "localhost";
$dbname = "gjej_sherbim";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    require_once __DIR__ . "/migrate.php";

} catch (PDOException $e) {
    die("Gabim në lidhjen me databazën: " . $e->getMessage());
}
