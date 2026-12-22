<?php

session_start();
require_once "config/database.php";

header("Content-Type: application/json; charset=utf-8");

function json_response($ok, $message) {
    echo json_encode(["ok" => $ok, "message" => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(false, "Kërkesa nuk është e vlefshme.");
}

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "klient") {
    json_response(false, "Vetëm klienti i regjistruar dhe i kyçur mund të dërgojë mesazh.");
}

$message = trim($_POST["message"] ?? "");
$to = $_POST["to"] ?? "";
$serviceTitle = trim($_POST["service_title"] ?? "");
$providerName = trim($_POST["provider_name"] ?? "");
$providerId = (int) ($_POST["provider_id"] ?? 0);

if ($message === "") {
    json_response(false, "Shkruaj mesazhin.");
}

if (gjej_word_count($message) > 100) {
    json_response(false, "Mesazhi mund të ketë më së shumti 100 fjalë.");
}

$senderId = (int) $_SESSION["user_id"];

$stmt = $pdo->prepare("SELECT name, email, account_status FROM users WHERE id = ?");
$stmt->execute([$senderId]);
$sender = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sender) {
    json_response(false, "Llogaria nuk u gjet.");
}

if (($sender["account_status"] ?? "approved") === "blocked") {
    json_response(false, "Llogaria juaj është bllokuar nga administratori.");
}

$receiverType = "admin";
$receiverId = null;
$userIdForRow = null;

if ($to === "ofrues") {
    $receiverType = "ofrues";

    if ($providerId > 0) {
        $find = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'ofrues' AND account_status = 'approved'");
        $find->execute([$providerId]);
        $provider = $find->fetch(PDO::FETCH_ASSOC);
    } else {
        $find = $pdo->prepare("SELECT id, name FROM users WHERE name = ? AND role = 'ofrues' AND account_status = 'approved' LIMIT 1");
        $find->execute([$providerName]);
        $provider = $find->fetch(PDO::FETCH_ASSOC);
    }

    if ($provider) {
        $receiverId = (int) $provider["id"];
        $userIdForRow = $receiverId;
        $providerName = $provider["name"];
    } elseif ($providerName === "") {
        json_response(false, "Ofruesi nuk u gjet.");
    }
} elseif ($to === "admin") {
    $receiverType = "admin";
    $admin = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $receiverId = $admin ? (int) $admin["id"] : null;
    $userIdForRow = $receiverId;
} else {
    json_response(false, "Destinacioni i mesazhit nuk është i vlefshëm.");
}

$sql = "INSERT INTO messages (user_id, email, message, status, sender_id, receiver_id, receiver_type, service_title, provider_name)
        VALUES (?, ?, ?, 'I palexuar', ?, ?, ?, ?, ?)";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    $userIdForRow,
    $sender["email"],
    $message,
    $senderId,
    $receiverId,
    $receiverType,
    $serviceTitle !== "" ? $serviceTitle : null,
    $providerName !== "" ? $providerName : null
]);

json_response(true, "Mesazhi u dërgua me sukses.");
