<?php
session_start();
require_once __DIR__ . '/config/database.php';
if (($_SESSION['role'] ?? '') !== 'klient' || empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$clientId=(int)$_SESSION['user_id']; $offerId=(int)($_POST['offer_id'] ?? 0);
if ($offerId < 1) { header('Location: index.php'); exit; }
$stmt=$pdo->prepare("SELECT id, service_title, status, review_state FROM service_offers WHERE id=? AND client_id=?");
$stmt->execute([$offerId,$clientId]); $offer=$stmt->fetch(PDO::FETCH_ASSOC);
if (!$offer || $offer['status'] !== 'Perfunduar' || $offer['review_state'] !== 'pending') { header('Location: index.php'); exit; }
if (isset($_POST['skip'])) {
  $pdo->prepare("UPDATE service_offers SET review_state='skipped' WHERE id=? AND client_id=?")->execute([$offerId,$clientId]);
  header('Location: index.php'); exit;
}
$stars=(int)($_POST['stars'] ?? 0); $comment=trim($_POST['comment'] ?? '');
if ($stars < 1 || $stars > 5) { header('Location: index.php'); exit; }
// Ruaj vlerësimin e ofertës në tabelën service_offer_reviews.
$pdo->exec("CREATE TABLE IF NOT EXISTS service_offer_reviews (id INT AUTO_INCREMENT PRIMARY KEY, offer_id INT NOT NULL UNIQUE, client_id INT NOT NULL, provider_id INT NOT NULL, stars TINYINT NOT NULL, comment VARCHAR(1000) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_offer_review_offer FOREIGN KEY (offer_id) REFERENCES service_offers(id) ON DELETE CASCADE, CONSTRAINT fk_offer_review_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_offer_review_provider FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$provider=$pdo->prepare('SELECT provider_id FROM service_offers WHERE id=?'); $provider->execute([$offerId]); $providerId=(int)$provider->fetchColumn();
$pdo->prepare('INSERT INTO service_offer_reviews (offer_id,client_id,provider_id,stars,comment) VALUES (?,?,?,?,?)')->execute([$offerId,$clientId,$providerId,$stars,$comment ?: null]);
$pdo->prepare("UPDATE service_offers SET review_state='reviewed' WHERE id=? AND client_id=?")->execute([$offerId,$clientId]);
header('Location: index.php'); exit;
