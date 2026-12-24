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

    $pdo->exec("CREATE TABLE IF NOT EXISTS service_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_id INT NOT NULL,
        client_id INT NOT NULL,
        provider_id INT NOT NULL,
        details TEXT NULL,
        status ENUM('Ne pritje','Pranuar','Perfunduar nga ofruesi','Konfirmuar') NOT NULL DEFAULT 'Ne pritje',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at DATETIME NULL,
        confirmed_at DATETIME NULL,
        INDEX (service_id), INDEX (client_id), INDEX (provider_id),
        CONSTRAINT fk_req_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
        CONSTRAINT fk_req_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_req_provider FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS service_offers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        provider_id INT NOT NULL,
        service_title VARCHAR(150) NOT NULL,
        details TEXT NULL,
        price DECIMAL(10,2) NOT NULL,
        service_date DATE NOT NULL,
        service_time TIME NOT NULL,
        status ENUM('Ne pritje','Pranuar','Refuzuar','Ndryshim kerkuar','Perfunduar') NOT NULL DEFAULT 'Ne pritje',
        response_note VARCHAR(1000) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (client_id), INDEX (provider_id), INDEX (status),
        CONSTRAINT fk_offer_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_offer_provider FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS service_offer_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        offer_id INT NOT NULL UNIQUE,
        client_id INT NOT NULL,
        provider_id INT NOT NULL,
        stars TINYINT NOT NULL,
        comment VARCHAR(1000) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (provider_id),
        CONSTRAINT fk_offer_review_offer FOREIGN KEY (offer_id) REFERENCES service_offers(id) ON DELETE CASCADE,
        CONSTRAINT fk_offer_review_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_offer_review_provider FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS service_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT NOT NULL UNIQUE,
        service_id INT NOT NULL,
        client_id INT NOT NULL,
        stars TINYINT NOT NULL,
        comment VARCHAR(1000) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (service_id),
        CONSTRAINT fk_review_request FOREIGN KEY (request_id) REFERENCES service_requests(id) ON DELETE CASCADE,
        CONSTRAINT fk_review_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
        CONSTRAINT fk_review_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!gjej_column_exists($pdo, "service_offers", "review_state")) {
        $pdo->exec("ALTER TABLE service_offers ADD COLUMN review_state VARCHAR(20) NOT NULL DEFAULT 'pending'");
    }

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
    if (!gjej_column_exists($pdo, "services", "latitude")) {
        $pdo->exec("ALTER TABLE services ADD COLUMN latitude DECIMAL(10,7) NULL");
    }
    if (!gjej_column_exists($pdo, "services", "longitude")) {
        $pdo->exec("ALTER TABLE services ADD COLUMN longitude DECIMAL(10,7) NULL");
    }

    require_once __DIR__ . "/locations.php";
    try {
        $geoRows = $pdo->query("
            SELECT services.id, services.location AS service_location, users.location AS user_location
            FROM services
            LEFT JOIN users ON users.id = services.user_id
            WHERE services.latitude IS NULL OR services.longitude IS NULL
        ")->fetchAll(PDO::FETCH_ASSOC);
        $geoUpd = $pdo->prepare("UPDATE services SET latitude = ?, longitude = ? WHERE id = ?");
        foreach ($geoRows as $geoRow) {
            $place = $geoRow["service_location"] ?: ($geoRow["user_location"] ?: "");
            [$lat, $lng] = gjej_geocode_location($place, (int) $geoRow["id"]);
            if ($lat !== null && $lng !== null) {
                $geoUpd->execute([$lat, $lng, (int) $geoRow["id"]]);
            }
        }
    } catch (PDOException $e) {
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
