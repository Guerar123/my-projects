<?php
declare(strict_types=1);
session_start();

define('BASE_URL', '/guerra_palace');

require_once __DIR__ . '/../config/bd.php';
require_once __DIR__ . '/../lib/fpdf.php'; // nécessite aussi /lib/font/

$id_reservation = (int)($_GET['id_reservation'] ?? 0);
if ($id_reservation <= 0) die("Réservation invalide.");

/* 1) Reservation + client + chambre */
$sql = "
  SELECT r.*,
         c.nom, c.prenom, c.email, c.telephone,
         ch.type AS chambre_type, ch.prix_nuit, ch.code AS chambre_code
  FROM reservations r
  LEFT JOIN clients c ON c.id_client = r.id_client
  LEFT JOIN chambres ch ON ch.id_chambre = r.id_chambre
  WHERE r.id_reservation = ?
  LIMIT 1
";
$st = $pdo->prepare($sql);
$st->execute([$id_reservation]);
$res = $st->fetch(PDO::FETCH_ASSOC);
if (!$res) die("Réservation introuvable.");

/* 2) Services ajoutés */
$stS = $pdo->prepare("
  SELECT categorie, libelle, prix_unitaire, quantite, total, created_at
  FROM reservation_services
  WHERE id_reservation=?
  ORDER BY created_at ASC
");
$stS->execute([$id_reservation]);
$services = $stS->fetchAll(PDO::FETCH_ASSOC);

$services_total = 0.0;
foreach ($services as $s) $services_total += (float)$s['total'];

/* 3) Paiement (dernier paiement) */
$stP = $pdo->prepare("
  SELECT methode, montant, reference, statut, created_at
  FROM paiements
  WHERE id_reservation=?
  ORDER BY created_at DESC
  LIMIT 1
");
$stP->execute([$id_reservation]);
$pay = $stP->fetch(PDO::FETCH_ASSOC);

/* Totaux */
$total_hebergement = (float)($res['total_final'] ?? $res['total'] ?? 0);
$total_global = $total_hebergement + $services_total;

/* utils */
function fcfa(float $x): string {
  return number_format($x, 0, ',', ' ') . " FCFA";
}
function safeTxt(string $s): string {
  return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s);
}
function payLabel(?string $m): string {
  $m = strtoupper((string)$m);
  return match($m){
    'MTN_MOMO', 'MTN' => 'MTN Mobile Money',
    'ORANGE_MONEY', 'OM' => 'Orange Money',
    'CASH_ON_ARRIVAL', 'CASH' => 'Paiement cash à l’hôtel',
    default => ($m !== '' ? $m : '—')
  };
}

function payStatusLabel(?string $s): string {
  $s = strtoupper((string)$s);
  return match($s){
    'PAID' => 'PAYÉ',
    'PAY_ON_ARRIVAL' => 'À PAYER SUR PLACE',
    'PENDING' => 'EN ATTENTE',
    default => ($s !== '' ? $s : 'NON PAYÉ')
  };
}

/* Dates */
$invoice_date = date('Y-m-d H:i');
$fullName = trim(($res['prenom'] ?? '')." ".($res['nom'] ?? ''));
$hotel_city = "Yaoundé, Cameroun";

/* PDF */
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 15);

/* Colors */
$BLUE = [11,42,85];
$GOLD = [242,195,0];
$GRAY = [100,110,125];

/* ===== Header bande ===== */
$pdf->SetFillColor($BLUE[0],$BLUE[1],$BLUE[2]);
$pdf->Rect(0, 0, 210, 36, 'F');

$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',18);
$pdf->SetXY(12, 10);
$pdf->Cell(0, 8, safeTxt("LA GUERRA PALACE"), 0, 1, 'L');

$pdf->SetFont('Arial','',11);
$pdf->SetXY(12, 20);
$pdf->Cell(0, 6, safeTxt("FACTURE / INVOICE"), 0, 1, 'L');

/* bloc facture à droite */
$pdf->SetFont('Arial','B',11);
$pdf->SetXY(135, 10);
$pdf->Cell(65, 6, safeTxt("Facture #".$id_reservation), 0, 1, 'R');
$pdf->SetFont('Arial','',10);
$pdf->SetXY(135, 16);
$pdf->Cell(65, 6, safeTxt("Date: ".$invoice_date), 0, 1, 'R');
$pdf->SetXY(135, 22);
$pdf->Cell(65, 6, safeTxt($hotel_city), 0, 1, 'R');

/* ===== Body start ===== */
$pdf->SetY(42);
$pdf->SetTextColor(0,0,0);

/* ===== Cards: Client & Séjour ===== */
$y0 = $pdf->GetY();
$leftX = 12;
$rightX = 112;
$cardW = 86;
$cardH = 40;

$pdf->SetDrawColor(220,220,220);
$pdf->SetFillColor(255,255,255);

/* Card Client */
$pdf->Rect($leftX, $y0, $cardW, $cardH, 'D');
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor($BLUE[0],$BLUE[1],$BLUE[2]);
$pdf->SetXY($leftX+4, $y0+4);
$pdf->Cell($cardW-8, 6, safeTxt("Client"), 0, 1, 'L');

$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(0,0,0);
$pdf->SetXY($leftX+4, $y0+12);
$pdf->Cell($cardW-8, 6, safeTxt("Nom: ".$fullName), 0, 1, 'L');
$pdf->SetX($leftX+4);
$pdf->Cell($cardW-8, 6, safeTxt("Email: ".($res['email'] ?? '—')), 0, 1, 'L');
$pdf->SetX($leftX+4);
$pdf->Cell($cardW-8, 6, safeTxt("Téléphone: ".($res['telephone'] ?? '—')), 0, 1, 'L');

/* Card Séjour */
$pdf->Rect($rightX, $y0, $cardW, $cardH, 'D');
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor($BLUE[0],$BLUE[1],$BLUE[2]);
$pdf->SetXY($rightX+4, $y0+4);
$pdf->Cell($cardW-8, 6, safeTxt("Séjour"), 0, 1, 'L');

$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(0,0,0);
$pdf->SetXY($rightX+4, $y0+12);
$pdf->Cell($cardW-8, 6, safeTxt("Arrivée: ".$res['date_debut']), 0, 1, 'L');
$pdf->SetX($rightX+4);
$pdf->Cell($cardW-8, 6, safeTxt("Départ: ".$res['date_fin']), 0, 1, 'L');
$pdf->SetX($rightX+4);
$pdf->Cell($cardW-8, 6, safeTxt("Chambre: ".($res['chambre_type'] ?? '—')." (".$res['chambre_code'].")"), 0, 1, 'L');
$pdf->SetX($rightX+4);
$pdf->Cell($cardW-8, 6, safeTxt("Statut: ".strtoupper((string)($res['statut'] ?? 'PENDING'))), 0, 1, 'L');

$pdf->SetY($y0 + $cardH + 10);

/* ===== Tableau ===== */
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor($BLUE[0],$BLUE[1],$BLUE[2]);
$pdf->Cell(0, 7, safeTxt("Détails de facturation"), 0, 1);

$pdf->Ln(2);

$col1 = 120; $col2 = 22; $col3 = 24; $col4 = 32; // total = 198
$pdf->SetFont('Arial','B',10);
$pdf->SetFillColor(245,247,250);
$pdf->SetTextColor(0,0,0);

$pdf->Cell($col1, 8, safeTxt("Description"), 1, 0, 'L', true);
$pdf->Cell($col2, 8, safeTxt("Qté"), 1, 0, 'C', true);
$pdf->Cell($col3, 8, safeTxt("PU"), 1, 0, 'R', true);
$pdf->Cell($col4, 8, safeTxt("Total"), 1, 1, 'R', true);

$pdf->SetFont('Arial','',10);

/* Ligne hébergement */
$pdf->Cell($col1, 8, safeTxt("Hébergement (total réservation)"), 1, 0, 'L');
$pdf->Cell($col2, 8, "1", 1, 0, 'C');
$pdf->Cell($col3, 8, safeTxt("-"), 1, 0, 'R');
$pdf->Cell($col4, 8, safeTxt(fcfa($total_hebergement)), 1, 1, 'R');

/* Services */
foreach ($services as $s) {
  $desc = "[".$s['categorie']."] ".$s['libelle'];
  $qte  = (int)$s['quantite'];
  $pu   = (float)$s['prix_unitaire'];
  $tot  = (float)$s['total'];

  // MultiCell pour description longue
  $x = $pdf->GetX();
  $y = $pdf->GetY();

  $pdf->MultiCell($col1, 8, safeTxt($desc), 1, 'L');
  $h = $pdf->GetY() - $y;

  $pdf->SetXY($x+$col1, $y);
  $pdf->Cell($col2, $h, (string)$qte, 1, 0, 'C');
  $pdf->Cell($col3, $h, safeTxt(fcfa($pu)), 1, 0, 'R');
  $pdf->Cell($col4, $h, safeTxt(fcfa($tot)), 1, 1, 'R');
}

/* Totaux */
$pdf->Ln(4);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(0,0,0);

$pdf->Cell($col1+$col2+$col3, 9, safeTxt("TOTAL À PAYER"), 0, 0, 'R');
$pdf->SetTextColor($BLUE[0],$BLUE[1],$BLUE[2]);
$pdf->Cell($col4, 9, safeTxt(fcfa($total_global)), 0, 1, 'R');
$pdf->SetTextColor(0,0,0);

/* ===== Bloc Paiement ===== */
$pdf->Ln(3);
$pdf->SetDrawColor(220,220,220);
$pdf->Line(12, $pdf->GetY(), 198, $pdf->GetY());
$pdf->Ln(5);

$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor($BLUE[0],$BLUE[1],$BLUE[2]);
$pdf->Cell(0, 7, safeTxt("Paiement"), 0, 1);

$pdf->SetFont('Arial','',10);
$pdf->SetTextColor(0,0,0);

if ($pay) {
  $pdf->Cell(0, 6, safeTxt("Méthode: ".payLabel($pay['methode'])), 0, 1);

  $statusTxt = payStatusLabel($pay['statut']);

  // couleur selon statut
  $stUp = strtoupper((string)$pay['statut']);
  if ($stUp === 'PAID') $pdf->SetTextColor(34,197,94);
  elseif ($stUp === 'PAY_ON_ARRIVAL') $pdf->SetTextColor(245,158,11);
  else $pdf->SetTextColor(239,68,68);

  $pdf->Cell(0, 6, safeTxt("Statut: ".$statusTxt), 0, 1);
  $pdf->SetTextColor(0,0,0);

  $pdf->Cell(0, 6, safeTxt("Montant: ".fcfa((float)$pay['montant'])), 0, 1);
  $pdf->Cell(0, 6, safeTxt("Référence: ".($pay['reference'] ?? '—')), 0, 1);
  $pdf->Cell(0, 6, safeTxt("Date Facturation: ".$pay['created_at']), 0, 1);
} else {
  $pdf->SetTextColor(239,68,68);
  $pdf->Cell(0, 6, safeTxt("Aucun paiement enregistré pour l'instant."), 0, 1);
  $pdf->SetTextColor(0,0,0);
}

/* Footer */
$pdf->Ln(8);
$pdf->SetTextColor($GRAY[0],$GRAY[1],$GRAY[2]);
$pdf->SetFont('Arial','',9);
$pdf->MultiCell(0, 5, safeTxt("Merci pour votre confiance.\nLa Guerra Palace — ".$hotel_city."\nContact: info@laguerrapalace.com"));

/* Output */
$filename = "facture_reservation_" . $id_reservation . ".pdf";
$pdf->Output('I', $filename);


exit;
