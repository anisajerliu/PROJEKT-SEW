<?php

function gjej_column_exists(PDO $pdo, $table, $column) {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $stmt->execute([$column]);
    return (bool) $stmt->fetch();
}

function gjej_word_count($text) {
    $words = preg_split('/\s+/u', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY);
    return is_array($words) ? count($words) : 0;
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS blocked_emails (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(150) NOT NULL UNIQUE,
        reason VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    if (!gjej_column_exists($pdo, "users", "phone")) {
        $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(40) NULL");
    }
    if (!gjej_column_exists($pdo, "users", "location")) {
        $pdo->exec("ALTER TABLE users ADD COLUMN location VARCHAR(120) NULL");
    }
    if (!gjej_column_exists($pdo, "users", "offered_service")) {
        $pdo->exec("ALTER TABLE users ADD COLUMN offered_service VARCHAR(150) NULL");
    }
    if (!gjej_column_exists($pdo, "users", "account_status")) {
        $pdo->exec("ALTER TABLE users ADD COLUMN account_status VARCHAR(20) NOT NULL DEFAULT 'approved'");
        $pdo->exec("UPDATE users SET account_status = 'approved'");
    }
    if (!gjej_column_exists($pdo, "services", "image")) {
        $pdo->exec("ALTER TABLE services ADD COLUMN image VARCHAR(255) NULL");
    }
    if (!gjej_column_exists($pdo, "services", "price")) {
        $pdo->exec("ALTER TABLE services ADD COLUMN price DECIMAL(10,2) NULL");
    }
    if (!gjej_column_exists($pdo, "services", "location")) {
        $pdo->exec("ALTER TABLE services ADD COLUMN location VARCHAR(120) NULL");
    }
    if (!gjej_column_exists($pdo, "services", "availability")) {
        $pdo->exec("ALTER TABLE services ADD COLUMN availability VARCHAR(150) NULL");
    }
    if (!gjej_column_exists($pdo, "services", "experience")) {
        $pdo->exec("ALTER TABLE services ADD COLUMN experience TINYINT UNSIGNED NULL");
    }
    if (!gjej_column_exists($pdo, "messages", "sender_id")) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN sender_id INT NULL");
    }
    if (!gjej_column_exists($pdo, "messages", "receiver_id")) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN receiver_id INT NULL");
    }
    if (!gjej_column_exists($pdo, "messages", "receiver_type")) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN receiver_type VARCHAR(20) NOT NULL DEFAULT 'admin'");
    }
    if (!gjej_column_exists($pdo, "messages", "service_title")) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN service_title VARCHAR(150) NULL");
    }
    if (!gjej_column_exists($pdo, "messages", "provider_name")) {
        $pdo->exec("ALTER TABLE messages ADD COLUMN provider_name VARCHAR(150) NULL");
    }
} catch (PDOException $e) {
    error_log("Migrimi i databazës dështoi: " . $e->getMessage());
}
