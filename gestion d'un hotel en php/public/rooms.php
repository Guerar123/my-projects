<?php
declare(strict_types=1);
session_start();

/* =========================
   Connexion DB
========================= */
$configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) $configPath = __DIR__ . "/../config/bd.php";
if (!file_exists($configPath)) die("Erreur : db.php / bd.php introuvable.");
require_once $configPath;

/* =========================
   Fetch rooms
========================= */
$rooms = $pdo->query("
  SELECT id_chambre, code, type, prix_nuit, statut, photo
  FROM chambres
  ORDER BY id_chambre DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   Helpers
========================= */

/**
 * Normalise un statut venant de la BD:
 * - supprime espaces
 * - met en MAJUSCULE
 * - enlève accents (si possible)
 */
function normStatut(?string $s): string {
  $s = trim((string)$s);
  if ($s === '') return 'ACTIVE'; // fallback si vide

  $s = strtoupper($s);

  // Enlève accents si possible (utile pour "OCCUPÉ")
  if (function_exists('iconv')) {
    $tmp = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($tmp !== false) $s = $tmp;
  }

  // Nettoyage double espaces
  $s = preg_replace('/\s+/', ' ', $s) ?? $s;

  return $s;
}

/**
 * Retourne le chemin complet de l'image
 * Ta BD peut contenir:
 * - NULL / vide
 * - "room-1.jpg"
 * - "assets/img/room-1.jpg"
 * - "../assets/img/room-1.jpg"
 */
function roomPhoto(array $r): string {
  $p = trim((string)($r['photo'] ?? ''));

  if ($p === '') {
    return "../assets/img/room-standard.jpg";
  }

  // Si déjà un chemin relatif utilisable
  if (str_starts_with($p, '../') || str_starts_with($p, './') || str_starts_with($p, 'assets/')) {
    // depuis public/, "assets/..." doit être "../assets/..."
    if (str_starts_with($p, 'assets/')) return "../" . $p;
    return $p;
  }

  // Sinon on considère que c’est juste le nom fichier dans assets/img
  return "../assets/img/" . $p;
}

function badgeClass(string $statut): string {
  $s = normStatut($statut);

  // OK / actif
  $ok = ['DISPONIBLE', 'ACTIVE', 'ACTIF', 'AVAILABLE', 'OPEN'];
  // Maintenance
  $maint = ['MAINTENANCE', 'EN MAINTENANCE', 'MAINTAIN', 'REPAIR'];
  // Off / indispo
  $off = ['INDISPONIBLE', 'INACTIVE', 'CLOSED', 'OUT', 'HORS SERVICE', 'OCCUPE', 'OCCUPEE', 'OCCUPED', 'RESERVED', 'BOOKED'];

  if (in_array($s, $ok, true)) return 'ok';
  if (in_array($s, $maint, true)) return 'maint';
  if (in_array($s, $off, true)) return 'off';

  // Par défaut: si on ne reconnait pas, on considère ACTIVE (au lieu de rouge)
  return 'ok';
}

function badgeLabel(string $statut): string {
  $s = normStatut($statut);

  // Harmonise l’affichage
  return match(true) {
    in_array($s, ['DISPONIBLE','AVAILABLE','OPEN'], true) => 'DISPONIBLE',
    in_array($s, ['ACTIVE','ACTIF'], true) => 'ACTIVE',
    in_array($s, ['MAINTENANCE','EN MAINTENANCE','REPAIR'], true) => 'MAINTENANCE',
    in_array($s, ['INACTIVE','INDISPONIBLE','CLOSED','HORS SERVICE'], true) => 'INACTIVE',
    default => $s,
  };
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rooms | La Guerra Palace</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="logo-area">
      <i class="fa-solid fa-hotel"></i> <span>La Guerra Palace</span>
    </div>

    <nav>
      <a href="dashboard.php"><i class="fa-solid fa-table-cells-large"></i> Dashboard</a>
      <a href="admin_reservations.php"><i class="fa-solid fa-calendar-days"></i> Reservation</a>
      <a href="rooms.php" class="active"><i class="fa-solid fa-bed"></i> Rooms</a>
      <a href="staffs.php"><i class="fa-solid fa-users"></i> Staffs</a>
      <a href="#"><i class="fa-solid fa-chart-line"></i> Analytics</a>
      <a href="#"><i class="fa-solid fa-star"></i> Reviews</a>
      <a href="#"><i class="fa-solid fa-gear"></i> Settings</a>
    </nav>
  </aside>

  <main class="content">

    <div class="page-actions">
      <h1 class="page-title">Rooms</h1>
      <a class="btn-primary" href="room_form.php">
        <i class="fa-solid fa-plus"></i> Ajouter une chambre
      </a>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Photo</th>
            <th>Code</th>
            <th>Type</th>
            <th>Prix</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
        <?php if (empty($rooms)): ?>
          <tr>
            <td colspan="6" style="padding:18px;color:#64748b;">
              Aucune chambre enregistrée.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($rooms as $r): ?>
          <?php
            $statutRaw = (string)($r['statut'] ?? '');
            $statutShow = badgeLabel($statutRaw);
            $badge = badgeClass($statutRaw);
          ?>
          <tr>
            <td>
              <img class="room-thumb" src="<?= htmlspecialchars(roomPhoto($r)) ?>" alt="room"
                   onerror="this.src='../assets/img/room-standard.jpg'">
            </td>

            <td><?= htmlspecialchars((string)$r['code']) ?></td>

            <td><?= htmlspecialchars((string)$r['type']) ?></td>

            <td>
              <strong><?= number_format((float)$r['prix_nuit'], 0, ' ', ' ') ?> FCFA</strong>
            </td>

            <td>
              <span class="badge <?= htmlspecialchars($badge) ?>">
                <?= htmlspecialchars($statutShow) ?>
              </span>
              <!-- Debug (optionnel): décommente si tu veux voir la valeur exacte en BD -->
              <!-- <small style="color:#94a3b8;">(BD: <?= htmlspecialchars($statutRaw) ?>)</small> -->
            </td>

            <td>
              <div class="act">
                <a href="room_form.php?id=<?= (int)$r['id_chambre'] ?>" title="Modifier">
                  <i class="fa-solid fa-pen"></i>
                </a>

                <form action="room_delete.php" method="post" style="display:inline">
                  <input type="hidden" name="id_chambre" value="<?= (int)$r['id_chambre'] ?>">
                  <button type="submit" title="Supprimer"
                          onclick="return confirm('Supprimer cette chambre ?')">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </main>
</div>

</body>
</html>
