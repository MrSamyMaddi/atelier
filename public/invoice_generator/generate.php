<?php
require_once __DIR__.'/templates.php';
require_once __DIR__.'/../../includes/db.php';

$atelier_name = trim($_POST['atelier_name'] ?? '');
$atelier_address = trim($_POST['atelier_address'] ?? '');
$atelier_id = trim($_POST['atelier_id'] ?? '');
$atelier_nif = trim($_POST['atelier_nif'] ?? '');
$atelier_nis = trim($_POST['atelier_nis'] ?? '');
$atelier_rib = trim($_POST['atelier_rib'] ?? '');
$atelier_rc = trim($_POST['atelier_rc'] ?? '');
$vat_rate = isset($_POST['vat_rate']) ? floatval($_POST['vat_rate']) : 0.0;
$client_name = trim($_POST['client_name'] ?? '');
$invoice_number = trim($_POST['invoice_number'] ?? unique_invoice_id());
$invoice_date = trim($_POST['invoice_date'] ?? date('Y-m-d'));
$random_design = isset($_POST['random_design']);

$lines = $_POST['lines'] ?? [];
$article_ai = trim($_POST['article_ai'] ?? '');
$payment_method = trim($_POST['payment_method'] ?? '');
$vehicle_make = trim($_POST['vehicle_make'] ?? '');
$vehicle_model = trim($_POST['vehicle_model'] ?? '');
$vehicle_plate = trim($_POST['vehicle_plate'] ?? '');
// Optional: article d'imposition numéro fourni par l'utilisateur (label will display as AI)
$article_ai = trim($_POST['article_ai'] ?? '');
// calculate totals
$subtotal = 0.0;
foreach($lines as $ln){
    $qty = floatval($ln['qty'] ?? 1);
    $unit = floatval($ln['unit'] ?? 0);
    $subtotal += $qty * $unit;
}
$tax = round($subtotal * ($vat_rate/100.0), 2); // TVA according to provided rate
$total = round($subtotal + $tax, 2);

$design = $random_design ? get_random_design() : get_random_design();

// Enregistrer la facture en base de données
try {
    $lines_json = json_encode($lines);
    $stmt = $pdo->prepare("
        INSERT INTO invoices (
            invoice_number, invoice_date, atelier_name, atelier_address, atelier_id, 
            atelier_nif, atelier_nis, atelier_rib, atelier_rc, client_name, 
            vehicle_make, vehicle_model, vehicle_plate, vat_rate, article_ai, 
            payment_method, design_template, subtotal, tax, total, lines_json
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            atelier_name=?, atelier_address=?, atelier_id=?, atelier_nif=?, atelier_nis=?, 
            atelier_rib=?, atelier_rc=?, client_name=?, vehicle_make=?, vehicle_model=?, 
            vehicle_plate=?, vat_rate=?, article_ai=?, payment_method=?, design_template=?, 
            subtotal=?, tax=?, total=?, lines_json=?, updated_at=NOW()
    ");
    
    $stmt->execute([
        $invoice_number, $invoice_date, $atelier_name, $atelier_address, $atelier_id,
        $atelier_nif, $atelier_nis, $atelier_rib, $atelier_rc, $client_name,
        $vehicle_make, $vehicle_model, $vehicle_plate, $vat_rate, $article_ai,
        $payment_method, $design['name'] ?? 'default', $subtotal, $tax, $total, $lines_json,
        $atelier_name, $atelier_address, $atelier_id, $atelier_nif, $atelier_nis,
        $atelier_rib, $atelier_rc, $client_name, $vehicle_make, $vehicle_model,
        $vehicle_plate, $vat_rate, $article_ai, $payment_method, $design['name'] ?? 'default',
        $subtotal, $tax, $total, $lines_json
    ]);
} catch (PDOException $e) {
    error_log("Erreur lors de la sauvegarde invoice: " . $e->getMessage());
}

?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Devis estimatif - <?php echo htmlspecialchars($invoice_date); ?></title>
  <link rel="stylesheet" href="styles.css">
  <style>
    :root{ --accent: <?php echo $design['accent'];?>; --text: <?php echo $design['text'];?>; --muted: <?php echo $design['muted'];?>; --font: <?php echo $design['font'];?>; }
  </style>
</head>
<body>
  <div class="invoice-wrap">
    <!-- watermark removed as requested -->
    <header class="inv-header">
      <div class="atelier">
        <h2><?php echo htmlspecialchars($atelier_name); ?></h2>
        <div class="muted"><?php echo nl2br(htmlspecialchars($atelier_address)); ?></div>
        <?php if($atelier_rc): ?><div class="muted">RC: <?php echo htmlspecialchars($atelier_rc); ?></div><?php endif; ?>
        <?php if($atelier_nif): ?><div class="muted">NIF: <?php echo htmlspecialchars($atelier_nif); ?></div><?php endif; ?>
        <?php if($atelier_nis): ?><div class="muted">NIS: <?php echo htmlspecialchars($atelier_nis); ?></div><?php endif; ?>
        <?php if($atelier_rib): ?><div class="muted">RIB: <?php echo htmlspecialchars($atelier_rib); ?></div><?php endif; ?>
        <?php if($article_ai): ?><div class="muted">AI: <?php echo htmlspecialchars($article_ai); ?></div><?php endif; ?>
      </div>
    </header>

    <h1 class="doc-title">DEVIS ESTIMATIF</h1>

    <section class="client">
      À :
      <div><?php echo htmlspecialchars($client_name); ?></div>
      <?php if($vehicle_make || $vehicle_model || $vehicle_plate): ?>
        <div class="client-vehicle">
          <?php if($vehicle_make): ?><div>Marque: <?php echo htmlspecialchars($vehicle_make); ?></div><?php endif; ?>
          <?php if($vehicle_model): ?><div>Modèle: <?php echo htmlspecialchars($vehicle_model); ?></div><?php endif; ?>
          <?php if($vehicle_plate): ?><div>Matricule: <?php echo htmlspecialchars($vehicle_plate); ?></div><?php endif; ?>
        </div>
      <?php endif; ?>
    </section>

    <table class="lines">
      <thead>
        <tr><th>#</th><th>Désignation</th><th>Qté</th><th>PU (DA)</th><th>Montant (DA)</th></tr>
      </thead>
      <tbody>
      <?php foreach($lines as $idx => $ln):
        $desc = htmlspecialchars($ln['desc'] ?? '');
        $qty = floatval($ln['qty'] ?? 1);
        $unit = floatval($ln['unit'] ?? 0);
        $amt = $qty * $unit;
      ?>
        <tr>
          <td class="no"><?php echo intval($idx) + 1;?></td>
          <td class="desc"><div class="desc-title"><?php echo $desc;?></div></td>
          <td class="r"><?php echo $qty;?></td>
          <td class="r"><?php echo number_format($unit,2);?> DA</td>
          <td class="r"><?php echo number_format($amt,2);?> DA</td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <div class="summary">
      <div class="in-words-box">
          <div class="in-words-label">ARRETE LE PRESENT BON DE COMMANDE A LA SOMME DE</div>
          <div class="in-words-value"><?php echo htmlspecialchars(number_to_words_fr($total)); ?></div>
        </div>
      <div class="totals-box">
          <div class="totals-row"><span>Sous-total</span><?php echo number_format($subtotal,2);?> DA</div>
          <div class="totals-row"><span>TVA (<?php echo number_format($vat_rate,2);?>%)</span><?php echo number_format($tax,2);?> DA</div>
          <div class="totals-row total"><span>Total</span><?php echo number_format($total,2);?> DA</div>
      </div>
    </div>
    <?php if($payment_method !== ''): ?>
      <div class="payment-method">Mode de paiement: <?php echo $payment_method === 'cash' ? 'Espèces' : ($payment_method === 'check' ? 'Chèque' : htmlspecialchars($payment_method)); ?></div>
    <?php endif; ?>

    <div class="actions">
      <button onclick="window.print()">Imprimer / Enregistrer en PDF</button>

      <form method="post" action="export.php" style="display:inline;margin-left:8px"> 
      <?php
      // pass scalar fields
      $scalar_fields = ['atelier_name','atelier_address','atelier_id','atelier_nif','atelier_nis','atelier_rib','atelier_rc','vat_rate','client_name','invoice_number','invoice_date','random_design','article_ai','payment_method','vehicle_make','vehicle_model','vehicle_plate'];
      foreach($scalar_fields as $f){
        $val = ${$f} ?? '';
        if($f === 'random_design'){
          if($random_design) echo '<input type="hidden" name="random_design" value="1">';
        } else {
          echo '<input type="hidden" name="'.htmlspecialchars($f).'" value="'.htmlspecialchars($val).'">';
        }
      }
      // pass lines as indexed inputs
      foreach($lines as $i => $ln){
        $desc = $ln['desc'] ?? '';
        $qty = $ln['qty'] ?? '';
        $unit = $ln['unit'] ?? '';
        echo '<input type="hidden" name="lines['.$i.'][desc]" value="'.htmlspecialchars($desc).'">';
        echo '<input type="hidden" name="lines['.$i.'][qty]" value="'.htmlspecialchars($qty).'">';
        echo '<input type="hidden" name="lines['.$i.'][unit]" value="'.htmlspecialchars($unit).'">';
      }
      ?>
      <input type="hidden" name="format" value="word">
      <button type="submit">Télécharger en Word</button>
      </form>

      <form method="post" action="export.php" style="display:inline;margin-left:8px"> 
      <?php
      foreach($scalar_fields as $f){
        $val = ${$f} ?? '';
        if($f === 'random_design'){
          if($random_design) echo '<input type="hidden" name="random_design" value="1">';
        } else {
          echo '<input type="hidden" name="'.htmlspecialchars($f).'" value="'.htmlspecialchars($val).'">';
        }
      }
      foreach($lines as $i => $ln){
        $desc = $ln['desc'] ?? '';
        $qty = $ln['qty'] ?? '';
        $unit = $ln['unit'] ?? '';
        echo '<input type="hidden" name="lines['.$i.'][desc]" value="'.htmlspecialchars($desc).'">';
        echo '<input type="hidden" name="lines['.$i.'][qty]" value="'.htmlspecialchars($qty).'">';
        echo '<input type="hidden" name="lines['.$i.'][unit]" value="'.htmlspecialchars($unit).'">';
      }
      ?>
      <input type="hidden" name="format" value="excel">
      <button type="submit">Télécharger en Excel</button>
      </form>

      <a href="index.php" style="margin-left:12px">Créer une autre facture</a>
    </div>
  </div>
</body>
</html>
