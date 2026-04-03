<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/guerra_palace');
require_once __DIR__ . '/../config/bd.php';

$id_reservation = (int)($_GET['id_reservation'] ?? 0);
if ($id_reservation <= 0) {
  header("Location: " . BASE_URL . "/public/confirmation_reservation.php?error=" . urlencode("Réservation invalide."));
  exit;
}

/* Vérifier que la réservation existe */
$st = $pdo->prepare("SELECT id_reservation, date_debut, date_fin, total_final, total_services, total_global
                     FROM reservations WHERE id_reservation=? LIMIT 1");
$st->execute([$id_reservation]);
$res = $st->fetch(PDO::FETCH_ASSOC);
if (!$res) {
  header("Location: " . BASE_URL . "/public/confirmation_reservation.php?error=" . urlencode("Réservation introuvable."));
  exit;
}

$date_debut = (string)$res['date_debut'];
$date_fin   = (string)$res['date_fin'];

/* ✅ Services ajoutés (panier) */
$stCart = $pdo->prepare("SELECT * FROM reservation_services WHERE id_reservation=? ORDER BY created_at DESC");
$stCart->execute([$id_reservation]);
$cart = $stCart->fetchAll(PDO::FETCH_ASSOC);

/* ✅ Totaux panier */
$cart_total = 0.0;
foreach ($cart as $c) $cart_total += (float)($c['total'] ?? 0);

/* ✅ Recalcul & sauvegarde totals dans reservations */
$hebergement = (float)($res['total_final'] ?? 0);
$total_global = $hebergement + $cart_total;

$upd = $pdo->prepare("UPDATE reservations SET total_services=?, total_global=? WHERE id_reservation=?");
$upd->execute([$cart_total, $total_global, $id_reservation]);

/* ✅ LISTE DES OFFRES */
$offers = [
  // TOURISME
  ['cat'=>'TOURISME','titre'=>'City Tour – Yaoundé','desc'=>'Monument Réunification • Musée National • Mont Fébé','prix'=>25000],
  ['cat'=>'TOURISME','titre'=>'Nature – Ebogo','desc'=>'Balade + pirogue + découverte locale (selon dispo)','prix'=>35000],

  // TRANSPORT
  ['cat'=>'TRANSPORT','titre'=>'Navette Aéroport (Privée)','desc'=>'Chauffeur + véhicule climatisé','prix'=>15000],
  ['cat'=>'TRANSPORT','titre'=>'Voiture + Chauffeur (Demi-journée)','desc'=>'Trajet ville + attente','prix'=>30000],

  // PHOTO (Ned Studio)
  ['cat'=>'PHOTO','titre'=>'Shooting Photo – Ned Studio (30 min)','desc'=>'10 photos retouchées + 1 tenue','prix'=>40000],
  ['cat'=>'PHOTO','titre'=>'Pack Couple (45 min)','desc'=>'15 photos retouchées + mini album digital','prix'=>65000],

  // GOODIES
  ['cat'=>'GOODIES','titre'=>'T-shirt La Guerra Palace (Flocage)','desc'=>'Personnalisation prénom + design au choix','prix'=>12000],
  ['cat'=>'GOODIES','titre'=>'Mug souvenir (Sérigraphie)','desc'=>'Goodie exclusif partenaire Ned Studio','prix'=>7000],
];

function money_fcfa(float $x): string {
  return number_format($x, 0, ',', ' ') . " FCFA";
}

$flash_ok = $_SESSION['flash_ok'] ?? '';
$flash_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Personnaliser mon séjour - La Guerra Palace</title>
  <style>
    :root{--blue:#0b2a55;--blue2:#123868;--gold:#f2c300;--bg:#f6f8fb;--text:#1c2d3f;--muted:#6b7a90}
    *{box-sizing:border-box}
    body{margin:0;font-family:Arial,Helvetica,sans-serif;background:var(--bg);color:var(--text)}
    .wrap{max-width:1100px;margin:34px auto;padding:0 16px}

    .head{
      background: linear-gradient(135deg, var(--blue), var(--blue2));
      color:#fff;border-radius:18px;padding:18px 18px;
      display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;
      box-shadow:0 18px 55px rgba(12,24,40,.12);
    }
    .head h1{margin:0;font-size:22px}
    .sub{opacity:.92;margin-top:6px}
    .badge{
      background: rgba(255,255,255,.12);
      border:1px solid rgba(255,255,255,.18);
      padding:10px 12px;border-radius:999px;font-weight:800
    }

    .layout{display:grid;grid-template-columns: 1fr 340px;gap:16px;margin-top:16px}
    @media(max-width:980px){.layout{grid-template-columns:1fr}}

    .panel{
      background:#fff;border:1px solid rgba(16,24,40,.08);
      border-radius:18px;padding:14px;
      box-shadow:0 10px 35px rgba(12,24,40,.06);
    }

    .alert{margin:12px 0;padding:12px 14px;border-radius:14px;font-weight:900}
    .ok{background:#ecfdf5;border:1px solid #bbf7d0;color:#166534}
    .err{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239}

    .chips{display:flex;gap:10px;flex-wrap:wrap;margin:6px 0 14px}
    .chip{
      border:1px solid rgba(16,24,40,.12);
      background:#fff;border-radius:999px;
      padding:10px 12px;font-weight:800;cursor:pointer;
      transition:.2s;
    }
    .chip.active{background:rgba(242,195,0,.22);border-color:rgba(242,195,0,.55);color:var(--blue)}

    .grid{display:grid;grid-template-columns: repeat(2,minmax(0,1fr));gap:12px}
    @media(max-width:720px){.grid{grid-template-columns:1fr}}

    .card{
      border:1px solid rgba(16,24,40,.08);
      border-radius:18px;padding:14px;background:linear-gradient(180deg,#fff,#fbfcff);
      transition:.22s; position:relative; overflow:hidden;
    }
    .card:hover{transform:translateY(-2px);box-shadow:0 16px 42px rgba(12,24,40,.10)}
    .tag{
      display:inline-flex;align-items:center;gap:8px;
      font-size:12px;font-weight:900;letter-spacing:.3px;
      padding:7px 10px;border-radius:999px;
      background:#f8fafc;border:1px solid rgba(16,24,40,.08);
      color:var(--muted)
    }
    .card h3{margin:10px 0 6px;font-size:16px}
    .card p{margin:0;color:var(--muted);line-height:1.5}

    .bottom{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:12px;flex-wrap:wrap}
    .price{font-weight:900;color:var(--blue)}

    .btn{
      border:none;border-radius:999px;
      padding:10px 12px;font-weight:900;cursor:pointer;
      transition:.2s; text-decoration:none; display:inline-flex; gap:8px; align-items:center;
    }
    .btn-add{background:var(--gold);color:var(--blue)}
    .btn-add:hover{transform:translateY(-1px);box-shadow:0 12px 30px rgba(242,195,0,.25)}
    .btn-back{background:#fff;border:1px solid rgba(16,24,40,.12);color:var(--blue)}
    .btn-back:hover{background:#fbfcff;transform:translateY(-1px)}
    .btn-del{background:#fff;border:1px solid rgba(239,68,68,.35);color:#b91c1c}
    .btn-del:hover{background:#fff5f5;transform:translateY(-1px)}

    .cart-title{display:flex;justify-content:space-between;align-items:center;gap:10px}
    .cart-item{
      border:1px solid rgba(16,24,40,.08);
      border-radius:14px;padding:10px 10px;margin-top:10px;
      background:#fff;
    }
    .cart-item .t{font-weight:900}
    .cart-item .m{color:var(--muted);font-size:13px;margin-top:4px}
    .cart-item .r{display:flex;justify-content:space-between;align-items:center;margin-top:8px;gap:10px;flex-wrap:wrap}
    .total{
      margin-top:12px;padding-top:12px;border-top:1px dashed rgba(16,24,40,.18);
      display:flex;justify-content:space-between;font-weight:900
    }
    .small{font-size:12px;color:var(--muted);margin-top:8px;line-height:1.4}

    .sum{
      margin-top:14px;padding:12px;border-radius:16px;
      background:linear-gradient(135deg, rgba(242,195,0,.18), rgba(11,42,85,.06));
      border:1px solid rgba(242,195,0,.35);
      font-weight:900;
    }
    .sum .row{display:flex;justify-content:space-between;margin:6px 0}
    .actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
  </style>
</head>
<body>
<div class="wrap">

  <div class="head">
    <div>
      <h1>✨ Personnaliser mon séjour</h1>
      <div class="sub">Réservation #<?= $id_reservation ?> • Séjour <?= htmlspecialchars($date_debut) ?> → <?= htmlspecialchars($date_fin) ?></div>
    </div>
    <div class="badge">Services : <?= money_fcfa((float)$cart_total) ?></div>
  </div>

  <?php if($flash_ok): ?><div class="alert ok"><?= htmlspecialchars($flash_ok) ?></div><?php endif; ?>
  <?php if($flash_error): ?><div class="alert err"><?= htmlspecialchars($flash_error) ?></div><?php endif; ?>

  <div class="layout">

    <!-- OFFRES -->
    <div class="panel">
      <div class="chips" id="filters">
        <button class="chip active" data-filter="ALL">Tout</button>
        <button class="chip" data-filter="TOURISME">Tourisme</button>
        <button class="chip" data-filter="TRANSPORT">Transport</button>
        <button class="chip" data-filter="PHOTO">Ned Studio</button>
        <button class="chip" data-filter="GOODIES">Goodies</button>
      </div>

      <div class="grid" id="grid">
        <?php foreach ($offers as $o): ?>
          <div class="card" data-cat="<?= htmlspecialchars($o['cat']) ?>">
            <span class="tag">🏷️ <?= htmlspecialchars($o['cat']) ?></span>
            <h3><?= htmlspecialchars($o['titre']) ?></h3>
            <p><?= htmlspecialchars($o['desc']) ?></p>

            <div class="bottom">
              <div class="price"><?= money_fcfa((float)$o['prix']) ?></div>

              <form method="post" action="add_service.php" style="margin:0;display:flex;gap:8px;align-items:center">
                <input type="hidden" name="id_reservation" value="<?= $id_reservation ?>">
                <input type="hidden" name="categorie" value="<?= htmlspecialchars($o['cat']) ?>">
                <!-- On garde 'titre' pour ton code -->
                <input type="hidden" name="titre" value="<?= htmlspecialchars($o['titre']) ?>">
                <input type="hidden" name="description" value="<?= htmlspecialchars($o['desc']) ?>">
                <input type="hidden" name="prix_unitaire" value="<?= (float)$o['prix'] ?>">

                <input type="number" name="quantite" min="1" value="1"
                  style="width:70px;padding:9px;border-radius:999px;border:1px solid rgba(16,24,40,.12);font-weight:800">
                <button class="btn btn-add" type="submit">➕ Ajouter</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:14px;text-align:center;">
        <a class="btn btn-back" href="<?= BASE_URL ?>/public/confirmation_reservation.php?id_reservation=<?= $id_reservation ?>">← Retour</a>
      </div>
    </div>

    <!-- PANIER -->
    <div class="panel">
      <div class="cart-title">
        <strong>🧾 Services ajoutés</strong>
        <span style="color:var(--muted);font-size:12px;font-weight:900"><?= count($cart) ?> item(s)</span>
      </div>

      <?php if (!$cart): ?>
        <div class="small">Aucun service ajouté pour l’instant. Choisis une expérience à gauche puis clique “Ajouter”.</div>
      <?php else: ?>
        <?php foreach ($cart as $c): ?>
          <?php
            // compat: selon comment tu as nommé tes colonnes
            $libelle = (string)($c['titre'] ?? $c['libelle'] ?? 'Service');
            $cat = (string)($c['categorie'] ?? '—');
            $qte = (int)($c['quantite'] ?? 1);
            $total = (float)($c['total'] ?? 0);
            $id_line = (int)($c['id'] ?? 0);
          ?>
          <div class="cart-item">
            <div class="t"><?= htmlspecialchars($libelle) ?></div>
            <div class="m"><?= htmlspecialchars($cat) ?> • Qté <?= $qte ?></div>

            <div class="r">
              <strong><?= money_fcfa($total) ?></strong>

              <?php if($id_line > 0): ?>
                <form method="post" action="remove_service.php" style="margin:0">
                  <input type="hidden" name="id_reservation" value="<?= $id_reservation ?>">
                  <input type="hidden" name="id" value="<?= $id_line ?>">
                  <button class="btn btn-del" type="submit">🗑 Retirer</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <div class="sum">
          <div class="row"><span>Hébergement</span><span><?= money_fcfa($hebergement) ?></span></div>
          <div class="row"><span>Services</span><span><?= money_fcfa($cart_total) ?></span></div>
          <div class="row" style="font-size:18px"><span>Total global</span><span><?= money_fcfa($total_global) ?></span></div>
        </div>

        <div class="actions">
          <a class="btn btn-back" href="<?= BASE_URL ?>/public/facture.php?id_reservation=<?= $id_reservation ?>">🧾 Voir facture</a>
          <a class="btn btn-add" href="<?= BASE_URL ?>/public/paiement.php?id_reservation=<?= $id_reservation ?>">💳 Payer</a>
        </div>

        <div class="small">Ces services sont liés à votre réservation et visibles par l’administration.</div>
      <?php endif; ?>
    </div>

  </div>
</div>

<script>
  const chips = Array.from(document.querySelectorAll(".chip"));
  const cards = Array.from(document.querySelectorAll(".card"));
  chips.forEach(btn=>{
    btn.addEventListener("click", ()=>{
      chips.forEach(c=>c.classList.remove("active"));
      btn.classList.add("active");
      const f = btn.dataset.filter;
      cards.forEach(card=>{
        const ok = (f === "ALL") || (card.dataset.cat === f);
        card.style.display = ok ? "" : "none";
      });
    });
  });
</script>
</body>
</html>
