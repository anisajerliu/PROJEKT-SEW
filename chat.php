<?php

session_start();
require_once "config/database.php";

if (!isset($_SESSION["user_id"]) || !in_array($_SESSION["role"] ?? "", ["klient", "ofrues"], true)) {
    header("Location: login.php");
    exit;
}

$me = (int) $_SESSION["user_id"];
$myRole = $_SESSION["role"];                       // klient ose ofrues
$otherRole = $myRole === "klient" ? "ofrues" : "klient";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function chat_json($data, $code = 200) {
    http_response_code($code);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Kontrollon që partneri ka rolin e duhur dhe që biseda ekziston
// (biseda fillon vetëm kur klienti i shkruan ofruesit nga faqja kryesore).
function chat_partner(PDO $pdo, $me, $otherRole, $partnerId) {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = ?");
    $stmt->execute([$partnerId, $otherRole]);
    $partner = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$partner) return null;

    $stmt = $pdo->prepare("
        SELECT 1 FROM messages
        WHERE receiver_type IN ('ofrues', 'klient')
          AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
        LIMIT 1
    ");
    $stmt->execute([$me, $partnerId, $partnerId, $me]);
    return $stmt->fetch() ? $partner : null;
}

$action = $_GET["action"] ?? ($_POST["action"] ?? "");

if ($action === "threads") {
    $stmt = $pdo->prepare("
        SELECT t.partner_id, t.name, t.unread, m.message AS last_message, m.created_at AS last_time
        FROM (
            SELECT p.partner_id, u.name, MAX(p.id) AS last_id, SUM(p.unread) AS unread
            FROM (
                SELECT id,
                       CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS partner_id,
                       (receiver_id = ? AND status = 'I palexuar') AS unread
                FROM messages
                WHERE receiver_type IN ('ofrues', 'klient') AND (sender_id = ? OR receiver_id = ?)
                  AND NOT ((sender_id = ? AND deleted_by_sender = 1) OR (receiver_id = ? AND deleted_by_receiver = 1))
            ) p
            INNER JOIN users u ON u.id = p.partner_id AND u.role = ?
            GROUP BY p.partner_id, u.name
        ) t
        INNER JOIN messages m ON m.id = t.last_id
        ORDER BY t.last_id DESC
    ");
    $stmt->execute([$me, $me, $me, $me, $me, $me, $otherRole]);
    chat_json(["ok" => true, "threads" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === "fetch") {
    $partnerId = (int) ($_GET["with"] ?? 0);
    $after = (int) ($_GET["after"] ?? 0);
    $partner = chat_partner($pdo, $me, $otherRole, $partnerId);
    if (!$partner) chat_json(["ok" => false, "message" => "Biseda nuk u gjet."], 404);

    $stmt = $pdo->prepare("
        SELECT id, sender_id, message, created_at
        FROM messages
        WHERE receiver_type IN ('ofrues', 'klient') AND id > ?
          AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
          AND NOT ((sender_id = ? AND deleted_by_sender = 1) OR (receiver_id = ? AND deleted_by_receiver = 1))
        ORDER BY id ASC
        LIMIT 300
    ");
    $stmt->execute([$after, $me, $partnerId, $partnerId, $me, $me, $me]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pdo->prepare("UPDATE messages SET status = 'Lexuar'
                   WHERE sender_id = ? AND receiver_id = ? AND receiver_type = ? AND status = 'I palexuar'")
        ->execute([$partnerId, $me, $myRole]);

    foreach ($rows as &$row) {
        $row["id"] = (int) $row["id"];
        $row["mine"] = ((int) $row["sender_id"] === $me);
        unset($row["sender_id"]);
    }
    unset($row);
    $offerStmt = $pdo->prepare("SELECT id, client_id, provider_id, service_title, details, price, service_date, service_time, status, response_note, created_at FROM service_offers WHERE (client_id = ? AND provider_id = ?) OR (client_id = ? AND provider_id = ?) ORDER BY id ASC");
    $offerStmt->execute([$myRole === "klient" ? $me : $partnerId, $myRole === "ofrues" ? $me : $partnerId, $myRole === "ofrues" ? $me : $partnerId, $myRole === "klient" ? $me : $partnerId]);
    chat_json(["ok" => true, "partner" => $partner["name"], "messages" => $rows, "offers" => $offerStmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === "send" && $_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        chat_json(["ok" => false, "message" => "Kërkesa nuk është e vlefshme. Rifresko faqen."], 403);
    }
    $partnerId = (int) ($_POST["with"] ?? 0);
    $partner = chat_partner($pdo, $me, $otherRole, $partnerId);
    if (!$partner) chat_json(["ok" => false, "message" => "Biseda nuk u gjet."], 404);

    $text = trim($_POST["message"] ?? "");
    if ($text === "") chat_json(["ok" => false, "message" => "Shkruaj mesazhin."], 422);
    if (gjej_word_count($text) > 100) chat_json(["ok" => false, "message" => "Mesazhi mund të ketë më së shumti 100 fjalë."], 422);

    $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->execute([$me]);
    $myEmail = (string) $stmt->fetchColumn();

    $pdo->prepare("
        INSERT INTO messages (user_id, email, message, status, sender_id, receiver_id, receiver_type)
        VALUES (?, ?, ?, 'I palexuar', ?, ?, ?)
    ")->execute([$partnerId, $myEmail, $text, $me, $partnerId, $otherRole]);

    chat_json(["ok" => true]);
}

if ($action === "send_offer" && $_SERVER["REQUEST_METHOD"] === "POST") {
    if ($myRole !== "ofrues") chat_json(["ok" => false, "message" => "Vetëm ofruesi mund të dërgojë ofertë."], 403);
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) chat_json(["ok" => false, "message" => "Kërkesa nuk është e vlefshme."], 403);
    $clientId = (int) ($_POST["with"] ?? 0);
    $partner = chat_partner($pdo, $me, "klient", $clientId);
    if (!$partner) chat_json(["ok" => false, "message" => "Biseda me klientin nuk u gjet."], 404);
    $title = trim($_POST["service_title"] ?? "");
    $details = trim($_POST["details"] ?? "");
    $price = filter_var($_POST["price"] ?? null, FILTER_VALIDATE_FLOAT);
    $date = trim($_POST["service_date"] ?? "");
    $time = trim($_POST["service_time"] ?? "");
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    $tm = DateTime::createFromFormat('H:i', $time);
    if ($title === "" || mb_strlen($title) > 150 || $price === false || $price < 0 || !$dt || $dt->format('Y-m-d') !== $date || !$tm || $tm->format('H:i') !== $time) {
        chat_json(["ok" => false, "message" => "Plotëso saktë shërbimin, çmimin, datën dhe orën."], 422);
    }
    $stmt = $pdo->prepare("INSERT INTO service_offers (client_id, provider_id, service_title, details, price, service_date, service_time) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$clientId, $me, $title, $details, $price, $date, $time]);
    chat_json(["ok" => true, "message" => "Oferta u dërgua te klienti."]);
}

if ($action === "offer_action" && $_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) chat_json(["ok" => false, "message" => "Kërkesa nuk është e vlefshme."], 403);
    $offerId = (int) ($_POST["offer_id"] ?? 0);
    $choice = $_POST["choice"] ?? "";
    $note = trim($_POST["note"] ?? "");
    $partnerId = (int) ($_POST["with"] ?? 0);
    $partner = chat_partner($pdo, $me, $otherRole, $partnerId);
    if (!$partner) chat_json(["ok" => false, "message" => "Biseda nuk u gjet."], 404);
    if ($myRole === "klient") {
        $stmt = $pdo->prepare("SELECT * FROM service_offers WHERE id = ? AND client_id = ? AND provider_id = ?");
        $stmt->execute([$offerId, $me, $partnerId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM service_offers WHERE id = ? AND provider_id = ? AND client_id = ?");
        $stmt->execute([$offerId, $me, $partnerId]);
    }
    $offer = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$offer) chat_json(["ok" => false, "message" => "Oferta nuk u gjet."], 404);
    if ($myRole === "klient") {
        if ((int)$offer['client_id'] !== $me || $offer['status'] !== 'Ne pritje') chat_json(["ok" => false, "message" => "Kjo ofertë nuk mund të ndryshohet."], 409);
        if ($choice === "accept") $newStatus = "Pranuar";
        elseif ($choice === "reject") $newStatus = "Refuzuar";
        elseif ($choice === "change" && $note !== "") $newStatus = "Ndryshim kerkuar";
        else chat_json(["ok" => false, "message" => "Zgjedh një veprim dhe shkruaj arsyen kur kërkon ndryshim."], 422);
    } else {
        if ((int)$offer['provider_id'] !== $me) chat_json(["ok" => false, "message" => "Nuk ke të drejtë ta ndryshosh këtë ofertë."], 403);
        if ($choice !== "complete" || $offer['status'] !== 'Pranuar') chat_json(["ok" => false, "message" => "Vetëm ofertat e pranuara mund të shënohen si të përfunduara."], 409);
        $newStatus = "Perfunduar";
    }
    $pdo->prepare("UPDATE service_offers SET status = ?, response_note = ? WHERE id = ?")->execute([$newStatus, $note ?: null, $offerId]);
    chat_json(["ok" => true, "status" => $newStatus]);
}

// Fshirja është vetëm për mua: pjesëmarrësi tjetër e sheh ende bisedën.
// Kur e fshijnë të dy, mesazhi hiqet përfundimisht.
function chat_cleanup(PDO $pdo) {
    $pdo->exec("DELETE FROM messages
                WHERE receiver_type IN ('ofrues', 'klient')
                  AND deleted_by_sender = 1 AND deleted_by_receiver = 1");
}

if (($action === "delete_message" || $action === "delete_thread") && $_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        chat_json(["ok" => false, "message" => "Kërkesa nuk është e vlefshme. Rifresko faqen."], 403);
    }

    if ($action === "delete_message") {
        $messageId = (int) ($_POST["id"] ?? 0);
        $pdo->prepare("UPDATE messages SET deleted_by_sender = 1
                       WHERE id = ? AND sender_id = ? AND receiver_type IN ('ofrues', 'klient')")
            ->execute([$messageId, $me]);
        $pdo->prepare("UPDATE messages SET deleted_by_receiver = 1
                       WHERE id = ? AND receiver_id = ? AND receiver_type IN ('ofrues', 'klient')")
            ->execute([$messageId, $me]);
    } else {
        $partnerId = (int) ($_POST["with"] ?? 0);
        $pdo->prepare("UPDATE messages SET deleted_by_sender = 1
                       WHERE sender_id = ? AND receiver_id = ? AND receiver_type IN ('ofrues', 'klient')")
            ->execute([$me, $partnerId]);
        $pdo->prepare("UPDATE messages SET deleted_by_receiver = 1
                       WHERE receiver_id = ? AND sender_id = ? AND receiver_type IN ('ofrues', 'klient')")
            ->execute([$me, $partnerId]);
    }
    chat_cleanup($pdo);
    chat_json(["ok" => true]);
}

if ($action !== "") {
    chat_json(["ok" => false, "message" => "Veprim i panjohur."], 400);
}

$backUrl = $myRole === "ofrues" ? "ofrues/dashboard.php" : "index.php";
$backLabel = $myRole === "ofrues" ? "Paneli im" : "Ballina";
$openWith = (int) ($_GET["with"] ?? 0);

?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesazhet | GjejShërbim</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        [hidden] { display: none !important; }
        body { margin: 0; font-family: "DM Sans", sans-serif; background: #fff7ed; color: #0f172a; }
        .top { display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .top a { color: #f97316; font-weight: 700; text-decoration: none; }
        .top strong span { color: #f97316; }
        .chat { display: grid; grid-template-columns: 320px minmax(0, 1fr); height: calc(100vh - 120px); min-height: 520px; max-width: 1100px; margin: 24px auto; background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(15,23,42,.08); }
        .threads { border-right: 1px solid #e2e8f0; overflow-y: auto; }
        .threads h2 { margin: 0; padding: 18px 20px; font-size: 1.1rem; border-bottom: 1px solid #e2e8f0; }
        .thread { display: block; width: 100%; text-align: left; border: 0; background: none; padding: 14px 20px; cursor: pointer; border-bottom: 1px solid #f1f5f9; font: inherit; }
        .thread:hover, .thread.active { background: #fff7ed; }
        .thread b { display: flex; justify-content: space-between; gap: 8px; }
        .thread small { display: block; color: #64748b; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .badge { background: #f97316; color: #fff; border-radius: 999px; padding: 0 8px; font-size: .75rem; line-height: 20px; }
        .room { display: flex; flex-direction: column; min-width: 0; min-height: 0; height: 100%; overflow: hidden; }
        .room-head { padding: 18px 20px; font-weight: 700; border-bottom: 1px solid #e2e8f0; }
        .messages { flex: 1 1 auto; min-height: 0; height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 20px; display: flex; flex-direction: column; gap: 10px; background: #fafafa; }
        .bubble { max-width: 70%; padding: 10px 14px; border-radius: 16px; white-space: pre-wrap; word-wrap: break-word; background: #fff; border: 1px solid #e2e8f0; align-self: flex-start; }
        .bubble.mine { background: #f97316; color: #fff; border-color: #f97316; align-self: flex-end; }
        .bubble { position: relative; }
        .bubble .del { position: absolute; top: 4px; right: 6px; display: none; background: rgba(15,23,42,.08); border: 0; border-radius: 8px; width: 24px; height: 24px; cursor: pointer; font-size: .8rem; line-height: 1; }
        .bubble.mine .del { background: rgba(255,255,255,.25); }
        .bubble:hover .del { display: block; }
        .room-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        #deleteThread { background: none; border: 1px solid #fecaca; color: #dc2626; border-radius: 10px; padding: 6px 12px; font: inherit; font-size: .85rem; cursor: pointer; }
        #deleteThread:hover { background: #fee2e2; }
        .bubble time { display: block; font-size: .7rem; opacity: .7; margin-top: 4px; }
        .empty { margin: auto; color: #64748b; text-align: center; padding: 20px; }
        form#chatForm { display: flex; flex: 0 0 auto; gap: 10px; padding: 14px 20px; border-top: 1px solid #e2e8f0; background: #fff; align-items: flex-end; }
        form#chatForm textarea { min-width: 0; min-height: 46px; max-height: 120px; }
        #offerForm { flex: 0 0 auto; max-height: 42vh; overflow-y: auto; padding: 14px 20px; border-top: 1px solid #e2e8f0; background: #fff; }
        #offerArea { flex: 0 0 auto; max-height: 30vh; overflow-y: auto; }
        #showOffer { flex: 0 0 auto; }
        .error { flex: 0 0 auto; }
        textarea { flex: 1; resize: none; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 14px; font: inherit; }
        button.send { background: #f97316; color: #fff; border: 0; border-radius: 12px; padding: 0 22px; font-weight: 700; cursor: pointer; }
        button.send:disabled { opacity: .6; }
        .offer-card{background:#fff;border:1px solid #fed7aa;border-left:4px solid #f97316;border-radius:14px;padding:12px;margin-bottom:8px;color:#0f172a}.offer-card h4{margin:0 0 6px}.offer-card p{margin:4px 0;color:#475569;font-size:.9rem}.offer-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.offer-actions button{border:0;border-radius:9px;padding:8px 12px;cursor:pointer;font-weight:600}.offer-actions .accept{background:#16a34a;color:#fff}.offer-actions .reject{background:#fee2e2;color:#b91c1c}.offer-actions .change{background:#fff7ed;color:#c2410c}.offer-card label{display:block;font-size:.85rem;color:#475569}.offer-card input,.offer-card textarea{width:100%;padding:8px;border:1px solid #cbd5e1;border-radius:8px;font:inherit;margin-top:4px}
        .error { color: #dc2626; font-size: .85rem; padding: 0 20px 8px; min-height: 1em; margin: 0; }
        @media (max-width: 800px) {
            .chat { grid-template-columns: 1fr; height: calc(100vh - 100px); min-height: 480px; margin: 12px; }
            .threads { max-height: 220px; border-right: 0; border-bottom: 1px solid #e2e8f0; }
            .room { height: 100%; min-height: 0; }
            .messages { min-height: 0; }
            form#chatForm { padding: 10px; }
        }
    </style>
</head>
<body>
<div class="top">
    <strong>Gjej<span>Shërbim</span> · Mesazhet</strong>
    <a href="<?= $backUrl ?>">← <?= $backLabel ?></a>
</div>

<div class="chat">
    <aside class="threads">
        <h2>Bisedat</h2>
        <div id="threadList"></div>
    </aside>

    <section class="room">
        <div class="room-head"><span id="roomHead">Zgjidh një bisedë</span><button type="button" id="deleteThread" hidden>🗑 Fshij bisedën</button></div>
        <div id="offerArea" style="padding:12px 16px;border-bottom:1px solid #e2e8f0;display:none"></div>
        <div class="messages" id="messages">
            <p class="empty" id="emptyText">
                <?= $myRole === "klient"
                    ? "Bisedat fillojnë kur i dërgon mesazh një ofruesi nga faqja kryesore."
                    : "Bisedat shfaqen kur një klient të shkruan." ?>
            </p>
        </div>
        <p class="error" id="chatError"></p>
        <?php if ($myRole === "ofrues"): ?>
        <div style="padding:10px 20px 0"><button type="button" id="showOffer" class="send" style="padding:10px 16px">+ Dërgo ofertë për shërbim</button></div>
        <form id="offerForm" hidden style="display:grid;grid-template-columns:1fr 1fr;gap:8px;align-items:end">
            <label>Shërbimi<input name="service_title" maxlength="150" required placeholder="P.sh. Riparim kompjuteri"></label>
            <label>Çmimi (€)<input name="price" type="number" min="0" step="0.01" required></label>
            <label>Data<input name="service_date" type="date" required></label>
            <label>Ora<input name="service_time" type="time" required></label>
            <label style="grid-column:1/-1">Detajet<textarea name="details" rows="2" placeholder="Përshkrimi i punës dhe çfarë përfshihet..."></textarea></label>
            <button class="send" type="submit" style="padding:10px">Dërgo ofertën</button><button type="button" id="cancelOffer" style="padding:10px;border:1px solid #ddd;border-radius:10px;background:white">Anulo</button>
        </form>
        <?php endif; ?>
        <form id="chatForm" hidden>
            <textarea id="chatInput" rows="2" maxlength="1000" placeholder="Shkruaj një mesazh (maksimumi 100 fjalë)..." required></textarea>
            <button class="send" type="submit">Dërgo</button>
        </form>
    </section>
</div>

<script>
const CSRF = <?= json_encode($_SESSION["csrf_token"]) ?>;
const MY_ROLE = <?= json_encode($myRole) ?>;
const threadList = document.getElementById("threadList");
const messagesBox = document.getElementById("messages");
const roomHead = document.getElementById("roomHead");
const chatForm = document.getElementById("chatForm");
const chatInput = document.getElementById("chatInput");
const chatError = document.getElementById("chatError");
const deleteThreadBtn = document.getElementById("deleteThread");
const offerArea = document.getElementById("offerArea");
const offerForm = document.getElementById("offerForm");
const showOffer = document.getElementById("showOffer");
let currentId = <?= $openWith ?: 0 ?>;
let lastMessageId = 0;

function fmt(value) {
    const d = new Date(value.replace(" ", "T"));
    return isNaN(d) ? value : d.toLocaleString("sq-AL", { day: "2-digit", month: "2-digit", hour: "2-digit", minute: "2-digit" });
}

async function loadThreads() {
    const res = await fetch("chat.php?action=threads", { credentials: "same-origin" });
    const data = await res.json();
    if (!data.ok) return;
    threadList.innerHTML = "";
    data.threads.forEach(t => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "thread" + (Number(t.partner_id) === currentId ? " active" : "");
        const title = document.createElement("b");
        title.textContent = t.name;
        if (Number(t.unread) > 0 && Number(t.partner_id) !== currentId) {
            const badge = document.createElement("span");
            badge.className = "badge";
            badge.textContent = t.unread;
            title.appendChild(badge);
        }
        const last = document.createElement("small");
        last.textContent = t.last_message;
        btn.append(title, last);
        btn.addEventListener("click", () => openThread(Number(t.partner_id), t.name));
        threadList.appendChild(btn);
    });
    if (!data.threads.length) {
        threadList.innerHTML = '<p class="empty">Nuk ka biseda ende.</p>';
    }
    if (currentId && roomHead.textContent === "Zgjidh një bisedë") {
        const found = data.threads.find(t => Number(t.partner_id) === currentId);
        if (found) openThread(currentId, found.name);
    }
}

async function postAction(action, extra) {
    const body = new FormData();
    body.append("action", action);
    body.append("csrf_token", CSRF);
    Object.entries(extra).forEach(([key, value]) => body.append(key, value));
    const res = await fetch("chat.php", { method: "POST", body, credentials: "same-origin" });
    return res.json();
}

function addBubble(m) {
    const div = document.createElement("div");
    div.dataset.id = m.id;
    div.className = "bubble" + (m.mine ? " mine" : "");
    const del = document.createElement("button");
    del.type = "button";
    del.className = "del";
    del.title = "Fshij mesazhin";
    del.textContent = "🗑";
    del.addEventListener("click", async () => {
        if (!confirm("Ta fshij këtë mesazh? Do të fshihet vetëm te ti.")) return;
        const data = await postAction("delete_message", { id: m.id });
        if (data.ok) { div.remove(); loadThreads(); }
        else chatError.textContent = data.message;
    });
    div.appendChild(del);
    div.append(document.createTextNode(m.message));
    const time = document.createElement("time");
    time.textContent = fmt(m.created_at);
    div.appendChild(time);
    messagesBox.appendChild(div);
}

async function fetchMessages(reset) {
    if (!currentId) return;
    const res = await fetch(`chat.php?action=fetch&with=${currentId}&after=${reset ? 0 : lastMessageId}`, { credentials: "same-origin" });
    const data = await res.json();
    if (!data.ok) return;
    if (reset) messagesBox.innerHTML = "";
    renderOffers(data.offers || []);
    const nearBottom = messagesBox.scrollHeight - messagesBox.scrollTop - messagesBox.clientHeight < 80;
    data.messages.forEach(m => { addBubble(m); lastMessageId = Math.max(lastMessageId, m.id); });
    if (reset || nearBottom) messagesBox.scrollTop = messagesBox.scrollHeight;
}

function renderOffers(offers) {
    offerArea.innerHTML = "";
    if (!offers.length) { offerArea.style.display = "none"; return; }
    offerArea.style.display = "block";
    offers.forEach(o => {
        const card = document.createElement("div"); card.className = "offer-card";
        const h = document.createElement("h4"); h.textContent = "Ofertë: " + o.service_title; card.appendChild(h);
        const p = document.createElement("p"); p.textContent = `Çmimi: ${Number(o.price).toFixed(2)} € · ${o.service_date} · ${String(o.service_time).slice(0,5)}`; card.appendChild(p);
        if (o.details) { const d = document.createElement("p"); d.textContent = o.details; card.appendChild(d); }
        const st = document.createElement("p"); st.innerHTML = "<strong>Statusi: </strong>"; const sv = document.createElement("span"); sv.textContent = o.status; st.appendChild(sv); card.appendChild(st);
        if (o.response_note) { const n = document.createElement("p"); n.textContent = "Shënim: " + o.response_note; card.appendChild(n); }
        const actions = document.createElement("div"); actions.className = "offer-actions";
        if (MY_ROLE === "klient" && o.status === "Ne pritje") {
            const accept = document.createElement("button"); accept.className = "accept"; accept.textContent = "Prano ofertën"; accept.onclick = () => actOffer(o.id,"accept"); actions.appendChild(accept);
            const reject = document.createElement("button"); reject.className = "reject"; reject.textContent = "Refuzo"; reject.onclick = () => actOffer(o.id,"reject"); actions.appendChild(reject);
            const change = document.createElement("button"); change.className = "change"; change.textContent = "Kërko ndryshim"; change.onclick = async () => { const note = prompt("Çfarë dëshiron të ndryshohet në ofertë?"); if (note && note.trim()) await actOffer(o.id,"change",note.trim()); }; actions.appendChild(change);
        }
        if (MY_ROLE === "ofrues" && o.status === "Pranuar") {
            const done = document.createElement("button"); done.className = "accept"; done.textContent = "Shëno si të përfunduar"; done.onclick = () => { if(confirm("A është realizuar shërbimi?")) actOffer(o.id,"complete"); }; actions.appendChild(done);
        }
        if (actions.children.length) card.appendChild(actions);
        offerArea.appendChild(card);
    });
}

async function actOffer(id, choice, note="") {
    const data = await postAction("offer_action", {offer_id:id, with:currentId, choice, note});
    if (!data.ok) { chatError.textContent = data.message || "Veprimi dështoi."; return; }
    chatError.textContent = ""; await fetchMessages(true);
}

function openThread(id, name) {
    currentId = id;
    lastMessageId = 0;
    roomHead.textContent = name;
    chatForm.hidden = false;
    deleteThreadBtn.hidden = false;
    chatError.textContent = "";
    fetchMessages(true).then(loadThreads);
    chatInput.focus();
}

chatForm.addEventListener("submit", async event => {
    event.preventDefault();
    chatError.textContent = "";
    const text = chatInput.value.trim();
    if (!text) return;
    if (text.split(/\s+/).length > 100) {
        chatError.textContent = "Mesazhi mund të ketë më së shumti 100 fjalë.";
        return;
    }
    const button = chatForm.querySelector("button");
    button.disabled = true;
    try {
        const body = new FormData();
        body.append("action", "send");
        body.append("with", currentId);
        body.append("message", text);
        body.append("csrf_token", CSRF);
        const res = await fetch("chat.php", { method: "POST", body, credentials: "same-origin" });
        const data = await res.json();
        if (!data.ok) { chatError.textContent = data.message; return; }
        chatInput.value = "";
        await fetchMessages(false);
        loadThreads();
    } catch (e) {
        chatError.textContent = "Mesazhi nuk u dërgua. Provo përsëri.";
    } finally {
        button.disabled = false;
    }
});

deleteThreadBtn.addEventListener("click", async () => {
    if (!currentId || !confirm("Ta fshij gjithë bisedën? Do të fshihet vetëm te ti.")) return;
    const data = await postAction("delete_thread", { with: currentId });
    if (!data.ok) { chatError.textContent = data.message; return; }
    currentId = 0;
    lastMessageId = 0;
    roomHead.textContent = "Zgjidh një bisedë";
    messagesBox.innerHTML = '<p class="empty">Biseda u fshi.</p>';
    chatForm.hidden = true;
    deleteThreadBtn.hidden = true;
    loadThreads();
});

chatInput.addEventListener("keydown", event => {
    if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        chatForm.requestSubmit();
    }
});

if (showOffer && offerForm) {
    showOffer.addEventListener("click", () => { if (!currentId) { chatError.textContent = "Zgjidh një bisedë me klientin së pari."; return; } offerForm.hidden = !offerForm.hidden; });
    document.getElementById("cancelOffer").addEventListener("click", () => { offerForm.hidden = true; });
    offerForm.addEventListener("submit", async event => {
        event.preventDefault(); if (!currentId) return;
        const fd = new FormData(offerForm); fd.append("action","send_offer"); fd.append("with",currentId); fd.append("csrf_token",CSRF);
        const res = await fetch("chat.php",{method:"POST",body:fd,credentials:"same-origin"}); const data = await res.json();
        if (!data.ok) { chatError.textContent = data.message; return; }
        offerForm.reset(); offerForm.hidden = true; chatError.textContent = "Oferta u dërgua."; await fetchMessages(true);
    });
}

loadThreads();
setInterval(() => { fetchMessages(false); }, 4000);
setInterval(loadThreads, 10000);
</script>
</body>
</html>
