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
    chat_json(["ok" => true, "partner" => $partner["name"], "messages" => $rows]);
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
        body { margin: 0; font-family: "DM Sans", sans-serif; background: #fff7ed; color: #0f172a; }
        .top { display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .top a { color: #f97316; font-weight: 700; text-decoration: none; }
        .top strong span { color: #f97316; }
        .chat { display: grid; grid-template-columns: 320px 1fr; height: calc(100vh - 120px); max-width: 1100px; margin: 24px auto; background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(15,23,42,.08); }
        .threads { border-right: 1px solid #e2e8f0; overflow-y: auto; }
        .threads h2 { margin: 0; padding: 18px 20px; font-size: 1.1rem; border-bottom: 1px solid #e2e8f0; }
        .thread { display: block; width: 100%; text-align: left; border: 0; background: none; padding: 14px 20px; cursor: pointer; border-bottom: 1px solid #f1f5f9; font: inherit; }
        .thread:hover, .thread.active { background: #fff7ed; }
        .thread b { display: flex; justify-content: space-between; gap: 8px; }
        .thread small { display: block; color: #64748b; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .badge { background: #f97316; color: #fff; border-radius: 999px; padding: 0 8px; font-size: .75rem; line-height: 20px; }
        .room { display: flex; flex-direction: column; min-width: 0; }
        .room-head { padding: 18px 20px; font-weight: 700; border-bottom: 1px solid #e2e8f0; }
        .messages { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 10px; background: #fafafa; }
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
        form { display: flex; gap: 10px; padding: 14px 20px; border-top: 1px solid #e2e8f0; }
        textarea { flex: 1; resize: none; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 14px; font: inherit; }
        button.send { background: #f97316; color: #fff; border: 0; border-radius: 12px; padding: 0 22px; font-weight: 700; cursor: pointer; }
        button.send:disabled { opacity: .6; }
        .error { color: #dc2626; font-size: .85rem; padding: 0 20px 8px; min-height: 1em; margin: 0; }
        @media (max-width: 800px) {
            .chat { grid-template-columns: 1fr; height: auto; }
            .threads { max-height: 220px; border-right: 0; border-bottom: 1px solid #e2e8f0; }
            .room { height: 70vh; }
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
        <div class="messages" id="messages">
            <p class="empty" id="emptyText">
                <?= $myRole === "klient"
                    ? "Bisedat fillojnë kur i dërgon mesazh një ofruesi nga faqja kryesore."
                    : "Bisedat shfaqen kur një klient të shkruan." ?>
            </p>
        </div>
        <p class="error" id="chatError"></p>
        <form id="chatForm" hidden>
            <textarea id="chatInput" rows="2" maxlength="1000" placeholder="Shkruaj një mesazh (maksimumi 100 fjalë)..." required></textarea>
            <button class="send" type="submit">Dërgo</button>
        </form>
    </section>
</div>

<script>
const CSRF = <?= json_encode($_SESSION["csrf_token"]) ?>;
const threadList = document.getElementById("threadList");
const messagesBox = document.getElementById("messages");
const roomHead = document.getElementById("roomHead");
const chatForm = document.getElementById("chatForm");
const chatInput = document.getElementById("chatInput");
const chatError = document.getElementById("chatError");
const deleteThreadBtn = document.getElementById("deleteThread");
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
    const nearBottom = messagesBox.scrollHeight - messagesBox.scrollTop - messagesBox.clientHeight < 80;
    data.messages.forEach(m => { addBubble(m); lastMessageId = Math.max(lastMessageId, m.id); });
    if (reset || nearBottom) messagesBox.scrollTop = messagesBox.scrollHeight;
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

loadThreads();
setInterval(() => { fetchMessages(false); }, 4000);
setInterval(loadThreads, 10000);
</script>
</body>
</html>
