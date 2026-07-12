<?php
// Génère la facture PDF pour une intervention en utilisant FPDF
// Version corrigée : conversion UTF-8 -> ISO-8859-1 sûre (utilise iconv/mb_convert_encoding/utf8_decode fallback)
// Installer FPDF via Composer : composer require setasign/fpdf
// Ou placer fpdf.php dans public/interventions/fpdf/fpdf.php

// Empêche l'affichage des erreurs/warnings avant le PDF
ini_set('display_startup_errors', '0');
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_once __DIR__ . '/../../includes/settings.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { http_response_code(400); echo "Intervention introuvable."; exit; }

// Récupère intervention, client, véhicule snapshot
$stmt = $pdo->prepare('
  SELECT i.*, v.plate AS vehicle_plate_real, v.make AS vehicle_make_real, v.model AS vehicle_model_real, v.vin AS vehicle_vin_real,
         COALESCE(cl.name, i.vehicle_client_name) AS client_name_display
  FROM interventions i
  LEFT JOIN vehicles v ON i.vehicle_id = v.id
  LEFT JOIN clients cl ON v.client_id = cl.id
  WHERE i.id = ? LIMIT 1
');
$stmt->execute([$id]);
$i = $stmt->fetch();
if (!$i) { http_response_code(404); echo "Intervention introuvable."; exit; }

$parts = $pdo->prepare('SELECT * FROM intervention_parts WHERE intervention_id = ? ORDER BY id');
$parts->execute([$id]);
$parts = $parts->fetchAll();

$services = $pdo->prepare('SELECT * FROM intervention_services WHERE intervention_id = ? ORDER BY id');
$services->execute([$id]);
$services = $services->fetchAll();

// assignments
$aStmt = $pdo->prepare('SELECT ia.*, e.name AS employee_name FROM intervention_assignments ia JOIN employees e ON ia.employee_id = e.id WHERE ia.intervention_id = ? ORDER BY ia.id');
$aStmt->execute([$id]);
$assignments = $aStmt->fetchAll();

// Utilitaires
function fmtDA($n){ return number_format((float)$n, 2, ',', ' ') . ' DA'; }
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// Fonction de conversion sûre UTF-8 -> ISO-8859-1 (pour FPDF)
function ud($s) {
    $s = (string)$s;
    // Prefer iconv with transliteration
    if (function_exists('iconv')) {
        $res = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s);
        if ($res !== false && $res !== null) return $res;
    }
    // Fallback to mb_convert_encoding (no //TRANSLIT support)
    if (function_exists('mb_convert_encoding')) {
        $res = @mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
        if ($res !== false && $res !== null) return $res;
    }
    // Last resort
    if (function_exists('utf8_decode')) return @utf8_decode($s);
    return $s;
}

// Convert amount to words (French). Uses NumberFormatter spellout if available, fallback to simple formatter.
function amount_in_words_fr($amount) {
    $amount = round((float)$amount, 2);
    $int = floor($amount);
    $dec = round(($amount - $int) * 100);

    // Try intl NumberFormatter first
    if (class_exists('NumberFormatter')) {
        try {
            $fmt = new NumberFormatter('fr', NumberFormatter::SPELLOUT);
            $words = $fmt->format($int);
            $words = str_replace('-', ' ', $words);
            $words = preg_replace('/\s+/', ' ', $words);
            $words = trim($words);
            $words = ucfirst($words);
        } catch (Exception $e) {
            $words = null;
        }
    } else {
        $words = null;
    }

    // Fallback: simple full implementation for French numbers
    if ($words === null) {
        $units = [0=>'zéro',1=>'un',2=>'deux',3=>'trois',4=>'quatre',5=>'cinq',6=>'six',7=>'sept',8=>'huit',9=>'neuf',10=>'dix',11=>'onze',12=>'douze',13=>'treize',14=>'quatorze',15=>'quinze',16=>'seize'];

        $under_hundred = function($n) use ($units, &$under_hundred) {
            if ($n < 17) return $units[$n];
            if ($n < 20) return 'dix-' . $units[$n-10];
            if ($n < 70) {
                $tens = [2=>'vingt',3=>'trente',4=>'quarante',5=>'cinquante',6=>'soixante'];
                $ten = intdiv($n,10);
                $unit = $n % 10;
                $sep = $unit === 1 ? ' et ' : ($unit ? '-' : '');
                return $tens[$ten] . ($unit ? $sep . $units[$unit] : '');
            }
            if ($n < 80) { // 70-79
                $base = 60;
                $rest = $n - $base;
                return 'soixante' . ($rest == 10 ? '-dix' : '-' . $under_hundred($rest));
            }
            if ($n < 100) { // 80-99
                $base = 80;
                $rest = $n - $base;
                if ($rest == 0) return 'quatre-vingts';
                return 'quatre-vingt' . '-' . $under_hundred($rest);
            }
            return (string)$n;
        };

        $under_thousand = function($n) use ($under_hundred, $units) {
            if ($n < 100) return $under_hundred($n);
            $h = intdiv($n,100);
            $rest = $n % 100;
            $hundred = $h == 1 ? 'cent' : $units[$h] . ' cent';
            if ($rest == 0) {
                if ($h > 1) $hundred .= 's';
                return $hundred;
            }
            return $hundred . ' ' . $under_hundred($rest);
        };

        $segments = [];
        $billions = intdiv($int, 1000000000);
        $millions = intdiv($int % 1000000000, 1000000);
        $thousands = intdiv($int % 1000000, 1000);
        $rest = $int % 1000;

        if ($billions) {
            $segments[] = ($billions > 1 ? $under_thousand($billions) . ' milliards' : 'un milliard');
        }
        if ($millions) {
            $segments[] = ($millions > 1 ? $under_thousand($millions) . ' millions' : 'un million');
        }
        if ($thousands) {
            if ($thousands == 1) $segments[] = 'mille'; else $segments[] = $under_thousand($thousands) . ' mille';
        }
        if ($rest || empty($segments)) {
            $segments[] = $under_thousand($rest);
        }

        $words = implode(' ', $segments);
        $words = preg_replace('/\s+/', ' ', trim($words));
        $words = ucfirst($words);
    }

    if ($dec > 0) {
        return $words . ' Dinar(s) et ' . str_pad($dec,2,'0',STR_PAD_LEFT) . '/100';
    }
    return $words . ' Dinar(s)';
}

// Charger FPDF : tente autoload composer, sinon fpdf local, sinon afficher HTML de prévisualisation
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    if (!class_exists('FPDF') && class_exists('\setasign\Fpdf\Fpdf')) {
        class_alias('\setasign\Fpdf\Fpdf', 'FPDF');
    }
}

if (!class_exists('FPDF')) {
    if (file_exists(__DIR__ . '/fpdf/fpdf.php')) {
        require_once __DIR__ . '/fpdf/fpdf.php';
    } else {
        // Si FPDF absent : afficher instructions + prévisualisation HTML (aucun PDF généré)
        ini_set('display_errors','1'); error_reporting(E_ALL);
        echo '<h3>FPDF non installé</h3>';
        echo '<p>Installe FPDF via Composer : <code>composer require setasign/fpdf</code></p>';
        echo '<p>Ou télécharge <a href="http://www.fpdf.org">fpdf.php</a> et place-le dans <code>public/interventions/fpdf/fpdf.php</code>.</p>';
        $vehicleLabel = trim(($i['vehicle_plate_real'] ?: '') . ' ' . trim(($i['vehicle_make_real'] ?? '') . ' ' . ($i['vehicle_model_real'] ?? '')));
        if (!$vehicleLabel) $vehicleLabel = trim(($i['vehicle_plate'] ?? '') . ' ' . trim(($i['vehicle_make_real'] ?? '') . ' ' . ($i['vehicle_model_real'] ?? '')));
        echo '<h4>Prévisualisation facture (HTML)</h4>';
        echo '<p><strong>Client:</strong> ' . esc($i['client_name_display'] ?? '') . '<br>';
        echo '<strong>Véhicule:</strong> ' . ($vehicleLabel ? esc($vehicleLabel) : '<em>Non renseigné</em>') . '</p>';
        echo '<table border="1" cellpadding="6" cellspacing="0"><tr><th>#</th><th>Type</th><th>Désignation</th><th>PU</th><th>Qté</th><th>Total</th></tr>';
        $ln = 1;
        foreach ($services as $s) {
            echo '<tr><td>' . $ln++ . '</td><td>Service</td><td>' . esc($s['name']) . '</td><td>' . esc(number_format((float)$s['unit_price'],2,',',' ')) . ' DA</td><td>' . intval($s['quantity']) . '</td><td>' . esc(number_format((float)$s['total'],2,',',' ')) . ' DA</td></tr>';
        }
        foreach ($parts as $p) {
            echo '<tr><td>' . $ln++ . '</td><td>Pièce</td><td>' . esc($p['name']) . '</td><td>' . esc(number_format((float)$p['unit_price'],2,',',' ')) . ' DA</td><td>' . intval($p['quantity']) . '</td><td>' . esc(number_format((float)$p['total'],2,',',' ')) . ' DA</td></tr>';
        }
        echo '</table>';

        // assignments preview — only technician names
        if (!empty($assignments)) {
            echo '<h4>Techniciens assignés</h4>';
            echo '<ul>';
            foreach ($assignments as $as) {
                echo '<li>' . esc($as['employee_name']) . '</li>';
            }
            echo '</ul>';
        }
        exit;
    }
}

// Démarrer un buffer pour empêcher toute sortie accidentelle d'empêcher l'envoi des headers PDF
ob_start();

$pdf = new FPDF('P','mm','A4');
$pdf->SetAutoPageBreak(true, 15);
$pdf->AddPage();

// Header
$settings = get_settings();

// logo (settings->logo is path relative to public/)
$logo_rel = $settings['logo'] ?? '';
$logo_file = '';
if ($logo_rel) {
    // Le logo est relatif à public/, on est dans public/interventions/
    // Donc on remonte d'un niveau: __DIR__/../uploads/logo.png
    $candidate = realpath(__DIR__ . '/../' . $logo_rel);
    if ($candidate && file_exists($candidate)) {
        $logo_file = $candidate;
    } else {
        // Essayer aussi depuis la racine du projet
        $candidate2 = realpath(__DIR__ . '/../../public/' . $logo_rel);
        if ($candidate2 && file_exists($candidate2)) {
            $logo_file = $candidate2;
        }
    }
}
// Fallback: chercher le logo par défaut
if (!$logo_file) {
    $default_logo = __DIR__ . '/../img/logo.png';
    if (file_exists($default_logo)) {
        $logo_file = $default_logo;
    }
}
// En-tête avec logo agrandi
if ($logo_file) {
    $pdf->Image($logo_file, 10, 10, 50); // Logo agrandi à 50mm
}

$invoice_no = get_or_create_invoice_number($i['id']);

// Titre FACTURE à droite du logo
$pdf->SetXY(70, 15);
$pdf->SetFont('Arial','B',24);
$pdf->SetTextColor(51, 51, 51);
$pdf->Cell(0, 10, ud('FACTURE'), 0, 1, 'R');
$pdf->SetXY(70, 25);
$pdf->SetFont('Arial','B',12);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 8, ud('N° ' . $invoice_no), 0, 1, 'R');

$pdf->SetTextColor(0, 0, 0); // Reset couleur
$pdf->Ln(15);

// Ligne de séparation
$pdf->Ln(2); // petit espace
$pdf->Line(10, 35, 200, 35);
$pdf->Ln(8);

// Bloc informations entreprise avec encadré
$pdf->SetFillColor(240, 240, 240);
$pdf->Rect(10, $pdf->GetY(), 95, 48, 'F');
$pdf->SetFont('Arial','B',11);
$pdf->Cell(95,6,ud($settings['company_name'] ?? 'AS Performance'),0,0,'L');
$pdf->SetFont('Arial','B',9);
$pdf->SetTextColor(200, 0, 0);
$pdf->Cell(0,6,ud('Intervention #: '.$i['id']),0,1,'R');
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial','I',9);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(95,5,ud('Atelier de réparation mécanique'),0,1,'L');
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial','',9);
$pdf->Cell(95,5,ud($settings['company_address'] ?? ''),0,0,'L');
$pdf->Cell(0,5,ud('Date : '.date('d/m/Y', strtotime($i['start_date']))),0,1,'R');
$pdf->Cell(95,5,ud('Tél : ' . ($settings['company_phone'] ?? '')),0,0,'L');
// Traduction du statut en français
$status_fr = [
    'pending' => 'En attente',
    'in_progress' => 'En cours',
    'completed' => 'Terminé',
    'cancelled' => 'Annulé'
];
$status_display = $status_fr[$i['status']] ?? ucfirst($i['status']);
$pdf->Cell(0,5,ud('Statut : ' . $status_display),0,1,'R');
// Informations fiscales générales
// Informations fiscales supplémentaires affichées dans le bloc entreprise
$pdf->Cell(95,5,ud($settings['fiscal_info'] ?? ''),0,1,'L');
if (!empty($settings['rc'])) {
    $pdf->Cell(95,5,ud('RC:' . ' ' . $settings['rc']),0,1,'L');
}
if (!empty($settings['nif'])) {
    $pdf->Cell(95,5,ud('NIF:' . ' ' . $settings['nif']),0,1,'L');
}
if (!empty($settings['rib'])) {
    $pdf->Cell(95,5,ud('RIB:' . ' ' . $settings['rib']),0,1,'L');
}
// AI
if (!empty($settings['article_ai'])) {
    $pdf->Cell(95,5,ud('AI: ' . $settings['article_ai']),0,1,'L');
}
// Payment method from intervention (if set)
if (!empty($i['payment_method'])) {
    $pm_map = ['cash' => 'Espèces', 'check' => 'Chèque'];
    $pm_label = $pm_map[$i['payment_method']] ?? $i['payment_method'];
    $pdf->Cell(95,5,ud('Mode de paiement: ' . $pm_label),0,1,'L');
}

$pdf->Ln(8);

// Encadré Client & Véhicule
$pdf->SetFillColor(230, 240, 255);
$pdf->SetDrawColor(100, 150, 200);

// Calculer la hauteur nécessaire pour l'encadré
$boxHeight = 8; // Titre
$boxHeight += 5; // Client
$plate = $i['vehicle_plate_real'] ?: ($i['vehicle_plate'] ?? '');
if ($plate) $boxHeight += 5; // Immatriculation
if (!empty($i['vehicle_make_real'])) $boxHeight += 5; // Marque
if (!empty($i['vehicle_model_real'])) $boxHeight += 5; // Modèle
if (!empty($i['vehicle_vin_real'])) $boxHeight += 5; // VIN
$boxHeight += 4; // Padding

$pdf->Rect(10, $pdf->GetY(), 190, $boxHeight, 'DF');
$yStart = $pdf->GetY();
$pdf->SetY($yStart + 2);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(0, 50, 100);
$pdf->Cell(0,6,ud('INFORMATIONS CLIENT & VÉHICULE'),0,1,'C');
$pdf->SetTextColor(0, 0, 0);

// Client
$pdf->SetFont('Arial','B',9);
$pdf->Cell(35,5,ud('Client :'),0,0,'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(0,5,ud($i['client_name_display'] ?? ''),0,1,'L');

// Immatriculation
if ($plate) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(35,5,ud('Immatriculation :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,ud($plate),0,1,'L');
}

// Marque
if (!empty($i['vehicle_make_real'])) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(35,5,ud('Marque :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,ud($i['vehicle_make_real']),0,1,'L');
}

// Modèle
if (!empty($i['vehicle_model_real'])) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(35,5,ud('Modèle :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,ud($i['vehicle_model_real']),0,1,'L');
}

// VIN
if (!empty($i['vehicle_vin_real'])) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(35,5,ud('VIN :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,ud($i['vehicle_vin_real']),0,1,'L');
}

$pdf->Ln(8);

// Table header avec couleurs
$pdf->SetFont('Arial','B',10);
$pdf->SetFillColor(51, 51, 51);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetDrawColor(51, 51, 51);
$w = [8,22,82,28,18,30]; // colonnes: #, type, desc, pu, qty, total (sum ~188)
$pdf->Cell($w[0],8,ud('#'),1,0,'C',true);
$pdf->Cell($w[1],8,ud('Type'),1,0,'C',true);
$pdf->Cell($w[2],8,ud('Désignation'),1,0,'C',true);
$pdf->Cell($w[3],8,ud('Prix Unit.'),1,0,'C',true);
$pdf->Cell($w[4],8,ud('Qté'),1,0,'C',true);
$pdf->Cell($w[5],8,ud('Total'),1,1,'C',true);

$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetDrawColor(200, 200, 200);

// Contenu : services puis pièces avec alternance de couleurs
$parts_sum = 0.0;
$services_sum = 0.0;
$fill = false;
$line_no = 1;

foreach ($services as $s) {
    $desc = ud($s['name']);
    $pu = number_format((float)$s['unit_price'],2,',',' ');
    $qty = intval($s['quantity']);
    $total = number_format((float)$s['total'],2,',',' ');
    $services_sum += (float)$s['total'];

    if ($fill) $pdf->SetFillColor(250, 250, 250);
    $pdf->Cell($w[0],7,ud((string)$line_no),1,0,'C',$fill);
    $pdf->Cell($w[1],7,ud('Service'),1,0,'L',$fill);
    $pdf->Cell($w[2],7,$desc,1,0,'L',$fill);
    $pdf->Cell($w[3],7,ud($pu.' DA'),1,0,'R',$fill);
    $pdf->Cell($w[4],7,ud($qty),1,0,'C',$fill);
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell($w[5],7,ud($total.' DA'),1,1,'R',$fill);
    $pdf->SetFont('Arial','',9);
    $fill = !$fill;
}

foreach ($parts as $p) {
    $desc = ud($p['name']);
    $pu = number_format((float)$p['unit_price'],2,',',' ');
    $qty = intval($p['quantity']);
    $total = number_format((float)$p['total'],2,',',' ');
    $parts_sum += (float)$p['total'];

    if ($fill) $pdf->SetFillColor(250, 250, 250);
    $pdf->Cell($w[0],7,ud((string)$line_no),1,0,'C',$fill);
    $pdf->Cell($w[1],7,ud('Pièce'),1,0,'L',$fill);
    $pdf->Cell($w[2],7,$desc,1,0,'L',$fill);
    $pdf->Cell($w[3],7,ud($pu.' DA'),1,0,'R',$fill);
    $pdf->Cell($w[4],7,ud($qty),1,0,'C',$fill);
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell($w[5],7,ud($total.' DA'),1,1,'R',$fill);
    $pdf->SetFont('Arial','',9);
    $line_no++;
    $fill = !$fill;
}

// Totaux avec encadré
// Calcul des totaux avec TVA
$subtotal = $parts_sum + $services_sum; // HT
$vat_rate = floatval($settings['vat_rate'] ?? 0);
$vat_amount = round($subtotal * $vat_rate / 100.0, 2);
$total = round($subtotal + $vat_amount, 2); // TTC
$paid = (float)($i['amount_paid'] ?? 0.0);
$is_paid_flag = !empty($i['is_paid']);
$remaining = $total - $paid; // positive => reste à payer, negative => avance

$pdf->Ln(4);
$startX = 130;
$boxWidth = 70;

// Encadré totaux
$pdf->SetFillColor(245, 245, 245);
$pdf->SetDrawColor(150, 150, 150);
$pdf->Rect($startX, $pdf->GetY(), $boxWidth, 36, 'DF');

$pdf->SetFont('Arial','',10);
$pdf->SetX($startX);

$pdf->Cell($boxWidth/2,6,ud('Sous-total :'),0,0,'L');
$pdf->Cell($boxWidth/2,6,ud(number_format($subtotal,2,',',' ') . ' DA'),0,1,'R');

$pdf->SetX($startX);
$pdf->Cell($boxWidth/2,6,ud('TVA (' . rtrim(rtrim(number_format($vat_rate,2,',',' '),'0'),',') . '%) :'),0,0,'L');
$pdf->Cell($boxWidth/2,6,ud(number_format($vat_amount,2,',',' ') . ' DA'),0,1,'R');

$pdf->SetX($startX);
$pdf->SetFont('Arial','B',10);
$pdf->Cell($boxWidth/2,6,ud('Total TTC :'),0,0,'L');
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell($boxWidth/2,6,ud(number_format($total,2,',',' ') . ' DA'),0,1,'R');

$pdf->SetX($startX);
$pdf->Cell($boxWidth/2,6,ud('Montant payé :'),0,0,'L');
$pdf->SetFont('Arial','B',10);
$pdf->SetTextColor(0, 150, 0);
$pdf->Cell($boxWidth/2,6,ud(number_format($paid,2,',',' ') . ' DA'),0,1,'R');

$pdf->SetX($startX);
$pdf->SetDrawColor(51, 51, 51);
$pdf->Line($startX+2, $pdf->GetY(), $startX+$boxWidth-2, $pdf->GetY());
$pdf->Ln(2);
// Ligne de reste / avance
$pdf->SetX($startX);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(200, 0, 0);
// Show remaining amount or advance depending on amount_paid and is_paid flag
$is_any_payment = ($is_paid_flag || $paid > 0);
if ($is_any_payment) {
    if ($remaining > 0.0) {
        $pdf->Cell($boxWidth/2,8,ud('Reste à payer :'),0,0,'L');
        $pdf->Cell($boxWidth/2,8,ud(number_format($remaining,2,',',' ') . ' DA'),0,1,'R');
    } else {
        $pdf->Cell($boxWidth/2,8,ud('Avance :'),0,0,'L');
        $pdf->Cell($boxWidth/2,8,ud(number_format(abs($remaining),2,',',' ') . ' DA'),0,1,'R');
    }
} else {
    // default behaviour when no amount paid: show Reste à payer if total>0
    if ($total > 0) {
        $pdf->Cell($boxWidth/2,8,ud('Reste à payer :'),0,0,'L');
        $pdf->Cell($boxWidth/2,8,ud(number_format($total,2,',',' ') . ' DA'),0,1,'R');
    } else {
        $pdf->Cell($boxWidth/2,8,ud('Avance :'),0,0,'L');
        $pdf->Cell($boxWidth/2,8,ud('0,00 DA'),0,1,'R');
    }
}
$pdf->SetTextColor(0, 0, 0);

// Montant en lettres (affiché à gauche, à côté des totaux)
$words = amount_in_words_fr($total);
$pdf->Ln(2);
$pdf->SetFont('Arial','',9);
$pdf->SetX(10);
$pdf->MultiCell($startX-15,5,ud('Montant en lettres: ' . $words),0,'L');

$pdf->Ln(8);
$pdf->SetFont('Arial','I',10);
$pdf->SetTextColor(100, 100, 100);
$pdf->MultiCell(0,5,ud('Merci pour votre confiance. Pour toute question, n\'hésitez pas à nous contacter.'),0,'C');
$pdf->SetTextColor(0, 0, 0);

// If assignments exist, print technician names after totals
if (!empty($assignments)) {
    $pdf->Ln(6);
    $pdf->SetFillColor(255, 250, 230);
    $pdf->SetDrawColor(200, 180, 100);
    $yTech = $pdf->GetY();
    $techHeight = 8 + (count($assignments) * 5);
    $pdf->Rect(10, $yTech, 90, $techHeight, 'DF');
    $pdf->SetFont('Arial','B',10);
    $pdf->SetTextColor(150, 100, 0);
    $pdf->Cell(90,6,ud('Techniciens assignés'),0,1,'C');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial','',9);
    foreach ($assignments as $as) {
        $pdf->Cell(5,5,'',0,0);
        $pdf->Cell(0,5,ud('• ' . $as['employee_name']),0,1,'L');
    }
}

// Nettoie tout output accidentel avant d'envoyer le PDF
if (ob_get_length()) { @ob_end_clean(); }

// Output PDF inline
$safe_invoice = preg_replace('/[^A-Za-z0-9_\-]/', '_', $invoice_no);
$filename = 'facture_' . $safe_invoice . '.pdf';
$pdf->Output('I', $filename);
exit;
?>