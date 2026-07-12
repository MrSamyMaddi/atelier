<?php
// Génère le rapport PDF pour une vérification de kilométrage en utilisant FPDF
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
    echo "Vérification introuvable."; 
    exit; 
}

// Récupérer la vérification
$stmt = $pdo->prepare('SELECT * FROM verifications_kilometrage WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$v = $stmt->fetch();

if (!$v) { 
    http_response_code(404); 
    echo "Vérification introuvable."; 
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

// Charger FPDF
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
        // Si FPDF absent : afficher instructions
        ini_set('display_errors','1'); 
        error_reporting(E_ALL);
        echo '<h3>FPDF non installe</h3>';
        echo '<p>Installe FPDF via Composer : <code>composer require setasign/fpdf</code></p>';
        echo '<p>Ou telecharge <a href="http://www.fpdf.org">fpdf.php</a> et place-le dans <code>public/interventions/fpdf/fpdf.php</code>.</p>';
        exit;
    }
}

// Créer le PDF
ob_start();

$pdf = new FPDF('P','mm','A4');
$pdf->SetAutoPageBreak(true, 25);
$bottomMargin = 25;
$pdf->AddPage();

$settings = get_settings();

// Logo (si disponible) - version agrandie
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
// Logo agrandi en haut à gauche
if ($logo_file) {
    $pdf->Image($logo_file, 10, 10, 50); // Logo agrandi à 50mm
}

// En-tête du document à droite du logo
$pdf->SetXY(70, 15);
$pdf->SetFont('Arial','B',24);
$pdf->SetTextColor(51, 51, 51);
$pdf->Cell(0, 10, ud('VERIFICATION KILOMETRAGE'), 0, 1, 'R');
$pdf->SetXY(70, 25);
$pdf->SetFont('Arial','B',12);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 8, ud('Rapport N° VK-' . str_pad($v['id'], 6, '0', STR_PAD_LEFT)), 0, 1, 'R');

$pdf->SetTextColor(0, 0, 0); // Reset couleur
$pdf->Ln(15);

// Ligne de séparation élégante
$pdf->SetDrawColor(52, 152, 219);
$pdf->SetLineWidth(0.8);
$pdf->Line(10, 50, 200, 50);
$pdf->SetDrawColor(0, 0, 0);
$pdf->SetLineWidth(0.2);
$pdf->Ln(8);

// Informations de l'atelier dans un encadré
$pdf->SetFillColor(240, 240, 240);
$pdf->Rect(10, $pdf->GetY(), 95, 48, 'F');
$pdf->SetFont('Arial','B',11);
$pdf->Cell(95,6,ud($settings['company_name'] ?? 'AS Performance'),0,0,'L');
$pdf->SetFont('Arial','B',9);
$pdf->SetTextColor(52, 152, 219);
$pdf->Cell(0,6,ud('Date : ' . date('d/m/Y H:i', strtotime($v['created_at']))),0,1,'R');
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial','I',9);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(95,5,ud('Atelier de réparation mécanique'),0,1,'L');
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial','',9);
$pdf->Cell(95,5,ud($settings['company_address'] ?? ''),0,1,'L');
$pdf->Cell(95,5,ud('Tél : ' . ($settings['company_phone'] ?? '')),0,1,'L');

// Afficher RC / NIF / RIB directement sous le téléphone si renseignés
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

// Section 1: Informations du client dans un encadré moderne
$pdf->SetFillColor(230, 240, 255);
$pdf->SetDrawColor(52, 152, 219);
$clientBoxHeight = 32;
$pdf->Rect(10, $pdf->GetY(), 190, $clientBoxHeight, 'DF');
$yStart = $pdf->GetY();
$pdf->SetY($yStart + 2);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(0, 50, 100);
$pdf->Cell(0,6,ud('1. INFORMATIONS DU CLIENT'),0,1,'C');
$pdf->SetTextColor(0, 0, 0);

$pdf->SetFont('Arial','B',9);
$pdf->Cell(35, 5, ud('Nom :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(60, 5, display_or_na($v['client_nom']), 0, 0, 'L');
$pdf->SetFont('Arial','B',9);
$pdf->Cell(35, 5, ud('Prenom :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(0, 5, display_or_na($v['client_prenom']), 0, 1, 'L');

$pdf->SetFont('Arial','B',9);
$pdf->Cell(35, 5, ud('Telephone :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(60, 5, display_or_na($v['client_telephone']), 0, 0, 'L');
$pdf->SetFont('Arial','B',9);
$pdf->Cell(35, 5, ud('Adresse :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(0, 5, display_or_na($v['client_adresse']), 0, 1, 'L');

$pdf->Ln(8);

// Section 2: Informations du véhicule dans un encadré moderne
$pdf->SetFillColor(230, 255, 240);
$pdf->SetDrawColor(46, 204, 113);
$vehicleBoxHeight = 32;
$pdf->Rect(10, $pdf->GetY(), 190, $vehicleBoxHeight, 'DF');
$yStart = $pdf->GetY();
$pdf->SetY($yStart + 2);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(0, 100, 50);
$pdf->Cell(0,6,ud('2. INFORMATIONS DU VEHICULE'),0,1,'C');
$pdf->SetTextColor(0, 0, 0);

$pdf->SetFont('Arial','B',9);
$pdf->Cell(25, 5, ud('Marque :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(40, 5, display_or_na($v['vehicule_marque']), 0, 0, 'L');
$pdf->SetFont('Arial','B',9);
$pdf->Cell(25, 5, ud('Modele :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(40, 5, display_or_na($v['vehicule_modele']), 0, 0, 'L');
$pdf->SetFont('Arial','B',9);
$pdf->Cell(25, 5, ud('Annee :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(0, 5, display_or_na($v['vehicule_annee']), 0, 1, 'L');

$pdf->SetFont('Arial','B',9);
$pdf->Cell(25, 5, ud('Immatriculation :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(40, 5, display_or_na($v['vehicule_immatriculation']), 0, 0, 'L');
$pdf->SetFont('Arial','B',9);
$pdf->Cell(25, 5, ud('VIN :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(65, 5, display_or_na($v['vehicule_vin']), 0, 1, 'L');

$pdf->SetFont('Arial','B',9);
$pdf->Cell(25, 5, ud('Type moteur :'), 0, 0, 'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(0, 5, display_or_na($v['vehicule_type_moteur']), 0, 1, 'L');

$pdf->Ln(8);

// Section 3: Relevés kilométriques avec tableau stylisé
$pdf->SetFillColor(255, 248, 230);
$pdf->SetDrawColor(243, 156, 18);
$pdf->Rect(10, $pdf->GetY(), 190, 8, 'DF');
$yStart = $pdf->GetY();
$pdf->SetY($yStart + 1);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(150, 90, 0);
$pdf->Cell(0,6,ud('3. RELEVES KILOMETRIQUES'),0,1,'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(2);

// Tableau des kilométrages avec en-tête sombre
$pdf->SetFont('Arial','B',10);
$pdf->SetFillColor(51, 51, 51);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetDrawColor(51, 51, 51);
$pdf->Cell(120, 8, ud('Type de releve'), 1, 0, 'L', true);
$pdf->Cell(70, 8, ud('Valeur (km)'), 1, 1, 'C', true);

$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetDrawColor(200, 200, 200);
$fill = false;

$pdf->SetFillColor(250, 250, 250);
$pdf->Cell(120, 7, ud('Kilometrage affiche au compteur'), 1, 0, 'L', $fill);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(70, 7, display_or_na($v['km_compteur']), 1, 1, 'C', $fill);
$fill = !$fill;

$pdf->SetFont('Arial','',9);
$pdf->Cell(120, 7, ud('Kilometrage releve par diagnostic OBD'), 1, 0, 'L', $fill);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(70, 7, display_or_na($v['km_obd']), 1, 1, 'C', $fill);
$fill = !$fill;

$pdf->SetFont('Arial','',9);
$pdf->Cell(120, 7, ud('Kilometrage calculateur moteur'), 1, 0, 'L', $fill);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(70, 7, display_or_na($v['km_calculateur_moteur']), 1, 1, 'C', $fill);
$fill = !$fill;

$pdf->SetFont('Arial','',9);
$pdf->Cell(120, 7, ud('Kilometrage ABS/BCM'), 1, 0, 'L', $fill);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(70, 7, display_or_na($v['km_abs_bcm']), 1, 1, 'C', $fill);

$pdf->Ln(6);

// Section 4: Méthodes de vérification avec encadré
$pdf->SetFillColor(255, 248, 220);
$pdf->SetDrawColor(241, 196, 15);
$methBoxY = $pdf->GetY();
$pdf->SetY($methBoxY);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(200, 120, 0);
$pdf->Rect(10, $methBoxY, 190, 8, 'DF');
$pdf->SetY($methBoxY + 1);
$pdf->Cell(0, 6, ud('4. METHODES DE VERIFICATION UTILISEES'), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);

$pdf->SetFont('Arial','',10);
$methodes = [];
if ($v['methode_obd']) $methodes[] = 'Lecture OBD';
if ($v['methode_calculateurs']) $methodes[] = 'Comparaison des calculateurs';
if ($v['methode_historique']) $methodes[] = 'Analyse historique entretien';
if ($v['methode_usure']) $methodes[] = 'Analyse de l\'etat d\'usure';
if ($v['methode_autre'] && !empty($v['methode_autre_texte'])) {
    $methodes[] = 'Autre : ' . $v['methode_autre_texte'];
}

if (empty($methodes)) {
    $pdf->Cell(0, 6, ud('Aucune methode specifiee'), 0, 1, 'L');
} else {
    foreach ($methodes as $methode) {
        $pdf->Cell(10, 6, ud(''), 0, 0, 'L');
        $pdf->Cell(5, 6, ud(''), 0, 0, 'L');
        $pdf->SetFont('Arial','',10);
        // Symbole check
        $pdf->SetFont('ZapfDingbats','',10);
        $pdf->Cell(5, 6, chr(52), 0, 0, 'L'); // Checkmark
        $pdf->SetFont('Arial','',10);
        $pdf->Cell(0, 6, ud($methode), 0, 1, 'L');
    }
}

$pdf->Ln(4);

// Section 5: Résultat de la vérification avec encadré coloré selon résultat
$resultat_texte = 'Non specifie';
$resultat_color = [0, 0, 0];
$resultat_bg = [240, 240, 240];

if ($v['resultat'] === 'coherent') {
    $resultat_texte = 'KILOMETRAGE COHERENT';
    $resultat_color = [255, 255, 255];
    $resultat_bg = [46, 204, 113]; // Vert
} elseif ($v['resultat'] === 'non_coherent') {
    $resultat_texte = 'KILOMETRAGE NON COHERENT';
    $resultat_color = [255, 255, 255];
    $resultat_bg = [231, 76, 60]; // Rouge
} elseif ($v['resultat'] === 'impossible') {
    $resultat_texte = 'IMPOSSIBLE A DETERMINER';
    $resultat_color = [255, 255, 255];
    $resultat_bg = [243, 156, 18]; // Orange
}

$pdf->SetFillColor($resultat_bg[0], $resultat_bg[1], $resultat_bg[2]);
$pdf->SetDrawColor($resultat_bg[0], $resultat_bg[1], $resultat_bg[2]);
$resBoxY = $pdf->GetY();
$pdf->Rect(10, $resBoxY, 190, 18, 'DF');
$pdf->SetY($resBoxY + 2);
$pdf->SetFont('Arial','B',10);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 6, ud('5. RESULTAT DE LA VERIFICATION'), 0, 1, 'C');
$pdf->SetFont('Arial','B',14);
$pdf->SetTextColor($resultat_color[0], $resultat_color[1], $resultat_color[2]);
$pdf->Cell(0, 8, ud($resultat_texte), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);

// Ajouter une nouvelle page pour la section commentaire
$pdf->AddPage();
$pdf->Ln(5);

// Section 6: Message explicatif dans un encadré gris (page 2)
$pdf->SetFillColor(245, 245, 245);
$pdf->SetDrawColor(149, 165, 166);
$commBoxY = $pdf->GetY();
$pdf->Rect(10, $commBoxY, 190, 8, 'DF');
$pdf->SetY($commBoxY + 1);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(80, 80, 80);
$pdf->Cell(0, 6, ud('6. COMMENTAIRE DETAILLE'), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(2);

$pdf->SetFont('Arial','',9);
$pdf->MultiCell(0, 5, ud($v['message_explicatif']), 0, 'J');

$pdf->Ln(6);

// Section 7: Clause de responsabilité (boxed with inner padding)
// Section 7: Clause de responsabilité (boxed, computed height, stay on same page)
$pdf->SetDrawColor(200, 200, 200);
$pdf->SetLineWidth(0.5);
$boxX = 10;
$boxW = 190;
$pad = 6;
$textW = $boxW - ($pad * 2);

// Clause text (from settings if provided)
$clause = $settings['verification_clause'] ?? "Cette vérification est basée sur les informations disponibles au moment du contrôle et ne constitue pas une certification officielle.";

// Helper: compute number of lines for given width (handles newlines)
function vk_nb_lines($pdf, $w, $txt) {
    $txt = str_replace("\r", '', $txt);
    $paras = explode("\n", $txt);
    $lines = 0;
    foreach ($paras as $p) {
        $p = trim($p);
        if ($p === '') { $lines++; continue; }
        $words = preg_split('/\s+/', $p);
        $line = '';
        foreach ($words as $word) {
            $test = ($line === '') ? $word : $line . ' ' . $word;
            if ($pdf->GetStringWidth($test) <= $w) {
                $line = $test;
            } else {
                $lines++;
                $line = $word;
            }
        }
        if ($line !== '') $lines++;
    }
    return $lines;
}

$pdf->SetFont('Arial','B',10);
$titleH = 6; // height for title
$pdf->SetFont('Arial','',9);
$lineH = 5;
$para_lines = vk_nb_lines($pdf, $textW, ud($clause));
$boxH = $pad*2 + $titleH + ($para_lines * $lineH) + 2; // computed total height

// Ensure the box fits on current page; if not, add a page
$pageBottom = $pdf->GetPageHeight() - $bottomMargin;
if ($pdf->GetY() + $boxH > $pageBottom) {
    $pdf->AddPage();
}

$boxY = $pdf->GetY();

// Draw box border
$pdf->Rect($boxX, $boxY, $boxW, $boxH);

// Write inside box with padding
$pdf->SetXY($boxX + $pad, $boxY + $pad);
$pdf->SetFont('Arial','B',10);
$pdf->Cell($textW, $titleH, ud('CLAUSE DE RESPONSABILITE'), 0, 1, 'L');
$pdf->SetFont('Arial','',9);
$pdf->MultiCell($textW, $lineH, ud($clause), 0, 'L');

// Move cursor after the box
$pdf->SetY($boxY + $boxH + 4);


// Signature dans un cadre
$pdf->Ln(4);
$pdf->SetDrawColor(200, 200, 200);
$pdf->Line(140, $pdf->GetY(), 200, $pdf->GetY());
$pdf->Ln(2);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(0, 5, ud('Signature et cachet de l\'atelier'), 0, 1, 'R');
$pdf->Ln(15);
$pdf->SetFont('Arial','I',9);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 5, ud('Fait a ' . ($settings['company_city'] ?? '____________________') . ', le ' . date('d/m/Y')), 0, 1, 'R');
$pdf->SetTextColor(0, 0, 0);

// Footer professionnel
$pdf->SetY(-15);
$pdf->SetDrawColor(52, 152, 219);
$pdf->SetLineWidth(0.5);
$pdf->Line(10, $pdf->GetY() - 3, 200, $pdf->GetY() - 3);
$pdf->SetFont('Arial','I',8);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 5, ud($settings['company_name'] ?? 'AS Performance') . ' - ' . ud($settings['company_phone'] ?? ''), 0, 0, 'C');
$pdf->SetTextColor(0, 0, 0);

// Nettoyer et envoyer
if (ob_get_length()) { 
    @ob_end_clean(); 
}

$filename = 'verification_kilometrage_' . str_pad($v['id'], 6, '0', STR_PAD_LEFT) . '.pdf';
$pdf->Output('I', $filename);
exit;
?>
