<?php
// Génère le rapport PDF pour une reprogrammation
ini_set('display_startup_errors', '0');
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();
require_once __DIR__ . '/../../includes/settings.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { 
    http_response_code(400); 
    echo "Reprogrammation introuvable."; 
    exit; 
}

// Récupérer la reprogrammation
$stmt = $pdo->prepare('SELECT * FROM reprogrammations WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) { 
    http_response_code(404); 
    echo "Reprogrammation introuvable."; 
    exit; 
}

// Fonction de conversion sûre UTF-8 -> ISO-8859-1 (pour FPDF)
function ud($s) {
    $s = (string)$s;
    if (function_exists('iconv')) {
        $res = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s);
        if ($res !== false && $res !== null) return $res;
    }
    if (function_exists('mb_convert_encoding')) {
        $res = @mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
        if ($res !== false && $res !== null) return $res;
    }
    if (function_exists('utf8_decode')) return @utf8_decode($s);
    return $s;
}

// Fonction pour afficher "Non mentionné(e)" si vide
function display_or_na($value, $suffix = '') {
    $val = trim($value);
    if (empty($val)) {
        return 'Non mentionne(e)';
    }
    return ud($val . $suffix);
}

// Fonction pour obtenir le libellé du type d'intervention
function get_intervention_label($type, $autre = '') {
    $labels = [
        'stage1' => 'Stage 1',
        'stage2' => 'Stage 2',
        'stage3' => 'Stage 3',
        'egr_off' => 'EGR OFF',
        'fap_off' => 'FAP OFF / DPF OFF',
        'dtc_off' => 'DTC OFF',
        'e85' => 'Conversion E85',
        'adblue_off' => 'AdBlue OFF',
        'immo_off' => 'IMMO OFF',
        'autre' => $autre ?: 'Autre'
    ];
    return $labels[$type] ?? $type;
}

function get_methode_label($methode) {
    $labels = [
        'obd' => 'OBD',
        'bdm' => 'BDM',
        'boot' => 'BOOT',
        'bench' => 'BENCH',
        'autre' => 'Autre'
    ];
    return $labels[$methode] ?? $methode;
}

// Charger FPDF
if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    if (!class_exists('FPDF') && class_exists('\setasign\Fpdf\Fpdf')) {
        class_alias('\setasign\Fpdf\Fpdf', 'FPDF');
    }
}

if (!class_exists('FPDF')) {
    if (file_exists(__DIR__ . '/../interventions/fpdf/fpdf.php')) {
        require_once __DIR__ . '/../interventions/fpdf/fpdf.php';
    } else {
        ini_set('display_errors','1'); 
        error_reporting(E_ALL);
        echo '<h3>FPDF non installe</h3>';
        echo '<p>Installe FPDF via Composer : <code>composer require setasign/fpdf</code></p>';
        exit;
    }
}

// Créer le PDF
ob_start();

$pdf = new FPDF('P','mm','A4');
$pdf->SetAutoPageBreak(true, 25);
$pdf->AddPage();

$settings = get_settings();

// Logo (si disponible)
$logo_rel = $settings['logo'] ?? '';
$logo_file = '';
if ($logo_rel) {
    // Le logo est relatif à public/, on est dans public/reprogrammations/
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
// Fallback
if (!$logo_file) {
    $default_logo = __DIR__ . '/../img/logo.png';
    if (file_exists($default_logo)) {
        $logo_file = $default_logo;
    }
}

// En-tête avec logo agrandi
if ($logo_file) {
    $pdf->Image($logo_file, 10, 10, 50);
}

// Titre REPROGRAMMATION à droite du logo
$pdf->SetXY(70, 15);
$pdf->SetFont('Arial','B',24);
$pdf->SetTextColor(51, 51, 51);
$pdf->Cell(0, 10, ud('REPROGRAMMATION'), 0, 1, 'R');
$pdf->SetXY(70, 25);
$pdf->SetFont('Arial','B',12);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 8, ud('N° ' . $r['id']), 0, 1, 'R');

$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(15);

// Bloc informations entreprise
$pdf->SetFillColor(240, 240, 240);
$pdf->Rect(10, $pdf->GetY(), 95, 48, 'F');
$pdf->SetFont('Arial','B',11);
$pdf->Cell(95,6,ud($settings['company_name'] ?? 'AS Performance'),0,0,'L');
$pdf->SetFont('Arial','B',9);
$pdf->SetTextColor(200, 0, 0);
$pdf->Cell(0,6,ud('Date : '.date('d/m/Y', strtotime($r['created_at']))),0,1,'R');
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial','I',9);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(95,5,ud('Atelier de reparation mecanique'),0,1,'L');
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial','',9);
$pdf->Cell(95,5,ud($settings['company_address'] ?? ''),0,0,'L');
$pdf->Cell(0,5,ud('ID : #'.$r['id']),0,1,'R');
$pdf->Cell(95,5,ud('Tel : ' . ($settings['company_phone'] ?? '')),0,0,'L');
$intervention_label = get_intervention_label($r['type_intervention'], $r['type_intervention_autre']);
$pdf->Cell(0,5,ud('Type : ' . $intervention_label),0,1,'R');
$pdf->Cell(95,5,ud($settings['fiscal_info'] ?? ''),0,1,'L');

// Afficher RC / NIF / RIB dans le bloc entreprise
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

$pdf->Ln(8);

// Encadré Client & Véhicule
$pdf->SetFillColor(230, 240, 255);
$pdf->SetDrawColor(100, 150, 200);

$client_display = trim(($r['client_nom'] ?? '') . ' ' . ($r['client_prenom'] ?? ''));
$plate = $r['vehicule_immatriculation'] ?? '';
$vehicule_display = trim(($r['vehicule_marque'] ?? '') . ' ' . ($r['vehicule_modele'] ?? ''));

$boxHeight = 8; // Titre
$boxHeight += 5; // Client
if ($plate) $boxHeight += 5;
if ($vehicule_display) $boxHeight += 5;
if ($r['vehicule_annee']) $boxHeight += 5;
if ($r['vehicule_vin']) $boxHeight += 5;
if ($r['vehicule_type_moteur']) $boxHeight += 5;
$boxHeight += 4;

$pdf->Rect(10, $pdf->GetY(), 190, $boxHeight, 'DF');
$yStart = $pdf->GetY();
$pdf->SetY($yStart + 2);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(0, 50, 100);
$pdf->Cell(0,6,ud('INFORMATIONS CLIENT & VEHICULE'),0,1,'C');
$pdf->SetTextColor(0, 0, 0);

// Client
$pdf->SetFont('Arial','B',9);
$pdf->Cell(40,5,ud('Client :'),0,0,'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(0,5,display_or_na($client_display),0,1,'L');

// Immatriculation
if ($plate) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(40,5,ud('Immatriculation :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,display_or_na($plate),0,1,'L');
}

// Véhicule
if ($vehicule_display) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(40,5,ud('Vehicule :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,display_or_na($vehicule_display),0,1,'L');
}

// Année
if ($r['vehicule_annee']) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(40,5,ud('Annee :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,display_or_na($r['vehicule_annee']),0,1,'L');
}

// VIN
if ($r['vehicule_vin']) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(40,5,ud('VIN :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,display_or_na($r['vehicule_vin']),0,1,'L');
}

// Type moteur
if ($r['vehicule_type_moteur']) {
    $pdf->SetFont('Arial','B',9);
    $pdf->Cell(40,5,ud('Type moteur :'),0,0,'L');
    $pdf->SetFont('Arial','',9);
    $pdf->Cell(0,5,display_or_na($r['vehicule_type_moteur']),0,1,'L');
}

$pdf->Ln(8);

// Caractéristiques d'origine
if ($r['vehicule_puissance_origine'] || $r['vehicule_couple_origine']) {
    $pdf->SetFont('Arial','B',11);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(0,7,ud('CARACTERISTIQUES D\'ORIGINE'),0,1,'L',true);
    $pdf->SetFont('Arial','',9);
    
    if ($r['vehicule_puissance_origine']) {
        $pdf->Cell(50,6,ud('Puissance :'),0,0,'L');
        $pdf->Cell(0,6,display_or_na($r['vehicule_puissance_origine']),0,1,'L');
    }
    if ($r['vehicule_couple_origine']) {
        $pdf->Cell(50,6,ud('Couple :'),0,0,'L');
        $pdf->Cell(0,6,display_or_na($r['vehicule_couple_origine']),0,1,'L');
    }
    $pdf->Ln(4);
}

// Résultats de la reprogrammation
if ($r['puissance_apres'] || $r['couple_apres'] || $r['gains_puissance'] || $r['gains_couple']) {
    $pdf->SetFont('Arial','B',11);
    $pdf->SetFillColor(144, 238, 144);
    $pdf->Cell(0,7,ud('RESULTATS APRES REPROGRAMMATION'),0,1,'L',true);
    $pdf->SetFont('Arial','',9);
    
    if ($r['puissance_apres']) {
        $pdf->Cell(50,6,ud('Puissance apres :'),0,0,'L');
        $pdf->SetFont('Arial','B',9);
        $pdf->Cell(0,6,display_or_na($r['puissance_apres']),0,1,'L');
        $pdf->SetFont('Arial','',9);
    }
    if ($r['couple_apres']) {
        $pdf->Cell(50,6,ud('Couple apres :'),0,0,'L');
        $pdf->SetFont('Arial','B',9);
        $pdf->Cell(0,6,display_or_na($r['couple_apres']),0,1,'L');
        $pdf->SetFont('Arial','',9);
    }
    if ($r['gains_puissance']) {
        $pdf->Cell(50,6,ud('Gain puissance :'),0,0,'L');
        $pdf->SetTextColor(0, 150, 0);
        $pdf->SetFont('Arial','B',9);
        $pdf->Cell(0,6,display_or_na($r['gains_puissance']),0,1,'L');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial','',9);
    }
    if ($r['gains_couple']) {
        $pdf->Cell(50,6,ud('Gain couple :'),0,0,'L');
        $pdf->SetTextColor(0, 150, 0);
        $pdf->SetFont('Arial','B',9);
        $pdf->Cell(0,6,display_or_na($r['gains_couple']),0,1,'L');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial','',9);
    }
    $pdf->Ln(4);
}

// Méthode et outils
if ($r['methode'] || $r['outil_utilise'] || $r['fichier_origine'] || $r['fichier_modifie']) {
    $pdf->SetFont('Arial','B',11);
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Cell(0,7,ud('METHODE ET OUTILS'),0,1,'L',true);
    $pdf->SetFont('Arial','',9);
    
    if ($r['methode']) {
        $pdf->Cell(50,6,ud('Methode :'),0,0,'L');
        $pdf->Cell(0,6,ud(get_methode_label($r['methode'])),0,1,'L');
    }
    if ($r['outil_utilise']) {
        $pdf->Cell(50,6,ud('Outil utilise :'),0,0,'L');
        $pdf->Cell(0,6,display_or_na($r['outil_utilise']),0,1,'L');
    }
    if ($r['fichier_origine']) {
        $pdf->Cell(50,6,ud('Fichier origine :'),0,0,'L');
        $pdf->SetFont('Arial','I',8);
        $pdf->Cell(0,6,display_or_na($r['fichier_origine']),0,1,'L');
        $pdf->SetFont('Arial','',9);
    }
    if ($r['fichier_modifie']) {
        $pdf->Cell(50,6,ud('Fichier modifie :'),0,0,'L');
        $pdf->SetFont('Arial','I',8);
        $pdf->Cell(0,6,display_or_na($r['fichier_modifie']),0,1,'L');
        $pdf->SetFont('Arial','',9);
    }
    $pdf->Ln(4);
}

// Observations
if ($r['observations']) {
    $pdf->SetFont('Arial','B',11);
    $pdf->SetFillColor(255, 250, 205);
    $pdf->Cell(0,7,ud('OBSERVATIONS'),0,1,'L',true);
    $pdf->SetFont('Arial','',9);
    $pdf->MultiCell(0,5,display_or_na($r['observations']));
    $pdf->Ln(2);
}

// Tests effectués
if ($r['essai_routier'] || $r['essai_banc']) {
    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(0,6,ud('TESTS EFFECTUES :'),0,1,'L');
    $pdf->SetFont('Arial','',9);
    if ($r['essai_routier']) {
        $pdf->Cell(10,5,'',0,0);
        $pdf->Cell(0,5,ud('- Essai routier effectue'),0,1,'L');
    }
    if ($r['essai_banc']) {
        $pdf->Cell(10,5,'',0,0);
        $pdf->Cell(0,5,ud('- Passage au banc effectue'),0,1,'L');
    }
    $pdf->Ln(4);
}

// Prix
$pdf->SetFillColor(144, 238, 144);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,ud('MONTANT : ' . number_format((float)$r['amount_paid'], 2, ',', ' ') . ' DA'),1,1,'C',true);

$pdf->Ln(8);

// Footer avec mentions légales
$pdf->SetFont('Arial','I',8);
$pdf->SetTextColor(100, 100, 100);
$pdf->MultiCell(0,4,ud('Ce document atteste de la reprogrammation effectuee sur le vehicule mentionne. Les gains de performance sont indicatifs et peuvent varier selon les conditions d\'utilisation.'));

ob_end_clean();
$pdf->Output('I', 'Reprogrammation_' . $r['id'] . '_' . date('Ymd') . '.pdf');
