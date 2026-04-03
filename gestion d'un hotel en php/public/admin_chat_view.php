<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/GUERRA_PALACE');
require_once __DIR__ . '/../config/bd.php';

if (!isset($_SESSION['user']) || (($_SESSION['user']['role'] ?? '') !== 'ADMIN')) {
  header("Location: " . BASE_URL . "/public/auth/login.php");
  exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { die("Conversation invalide."); }

$st = $pdo->prepare("SELECT * FROM conversations WHERE id_conversation=? LIMIT 1");
$st->execute([$id]);
$conv = $st->fetch(PDO::FETCH_ASSOC);
if (!$conv) die("Conversation introuvable.");

function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin | Chat #<?= $id ?></title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    .chatwrap{background:#fff;border-radius:16px;box-shadow:0 4px 15px rgba(0,0,0,.03);padding:16px}
    .msgs{height:420px;overflow:auto;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;padding:10px}
    .cm{margin:8px 0;max-width:70%;padding:10px 12px;border-radius:14px}
    .client{background:#0ea5e9;color:#fff}
    .admin{background:#e2e8f0;color:#0f172a;margin-left:auto}
    .meta{font-size:11px;opacity:.8;margin-top:4px}
    .send{display:flex;gap:10px;margin-top:10px}
    .send input{flex:1;padding:12px;border:1px solid #e2e8f0;border-radius:12px}
    .send button{padding:12px 14px;border:0;border-radius:12px;background:#0b2a55;color:#fff;font-weight:900;cursor:pointer}
    .topline{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}
    .mini{font-size:12px;color:#64748b}
    .btn-ghost{background:#eef3f7;color:#0b2a55;text-decoration:none;padding:10px 12px;border-radius:10px;display:inline-block;font-weight:900}
  </style>
</head>
<body>

<div class="container">
  <aside class="sidebar">
    <div class="logo-area">
      <i class="fa-solid fa-hotel"></i> <span>La Guerra Palace</span>
    </div>
    <nav>
      <a href="dashboard.php"><i class="fa-solid fa-table-cells-large"></i> Dashboard</a>
      <a href="admin_chat.php" class="active"><i class="fa-solid fa-comments"></i> Chat</a>
    </nav>
  </aside>

  <main class="content">
    <header class="topbar">
      <h1>Conversation</h1>
      <div class="topbar-right">
        <a class="btn-ghost" href="admin_chat.php">← Retour</a>
      </div>
    </header>

    <div class="chatwrap">
      <div class="topline">
        <div>
          <div style="font-weight:900;">
            <?= h($conv['guest_name'] ?? 'Client') ?> — <span class="mini"><?= h($conv['guest_email'] ?? '-') ?></span>
          </div>
          <div class="mini">Statut: <?= h($conv['statut']) ?> • Créée: <?= h($conv['created_at']) ?></div>
        </div>
        <div class="mini">ID: #<?= $id ?></div>
      </div>

      <div class="msgs" id="msgs"></div>

      <div class="send">
        <input type="text" id="msgInput" placeholder="Répondre au client...">
        <button type="button" id="sendBtn">Envoyer</button>
      </div>

      <div class="mini" style="margin-top:8px;">Actualisation auto toutes les 2 secondes ✅</div>
    </div>

  </main>
</div>

<script>
(function(){
  const convId = <?= (int)$id ?>;
  const box = document.getElementById("msgs");
  const input = document.getElementById("msgInput");
  const btn = document.getElementById("sendBtn");

  function esc(s){
    return (s||"").replaceAll("&","&amp;").replaceAll("<","&lt;").replaceAll(">","&gt;").replaceAll('"',"&quot;");
  }

  async function fetchMsgs(){
    const r = await fetch("admin_chat_api.php?action=fetch&id=" + convId);
    const data = await r.json();
    if(!data.ok) return;

    box.innerHTML = "";
    data.messages.forEach(m=>{
      const div = document.createElement("div");
      div.className = "cm " + (m.sender === "CLIENT" ? "client" : "admin");
      div.innerHTML = `<div>${esc(m.message)}</div><div class="meta">${esc(m.created_at)}</div>`;
      box.appendChild(div);
    });
    box.scrollTop = box.scrollHeight;
  }

  async function send(){
    const message = input.value.trim();
    if(!message) return;

    await fetch("admin_chat_api.php", {
      method:"POST",
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body: new URLSearchParams({action:"send", id:String(convId), message})
    });

    input.value = "";
    fetchMsgs();
  }

  btn.addEventListener("click", send);
  input.addEventListener("keydown", (e)=>{ if(e.key==="Enter") send(); });

  fetchMsgs();
  setInterval(fetchMsgs, 2000);
})();
</script>

</body>
</html>
