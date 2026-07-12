<?php
require_once __DIR__.'/../../includes/auth.php';
require_once __DIR__.'/../../includes/db.php';
require_once __DIR__.'/templates.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
    $stmt->execute([$id]);
    $invoice = $stmt->fetch();
    
    if (!$invoice) {
        die("Facture non trouvée.");
    }
    
    $lines = json_decode($invoice['lines_json'], true) ?? [];
} catch (PDOException $e) {
    die("Erreur: " . $e->getMessage());
}

// Extraire les données
$atelier_name = $invoice['atelier_name'] ?? '';
$atelier_address = $invoice['atelier_address'] ?? '';
$atelier_id = $invoice['atelier_id'] ?? '';
$atelier_nif = $invoice['atelier_nif'] ?? '';
$atelier_nis = $invoice['atelier_nis'] ?? '';
$atelier_rib = $invoice['atelier_rib'] ?? '';
$atelier_rc = $invoice['atelier_rc'] ?? '';
$vat_rate = $invoice['vat_rate'] ?? 0.0;
$client_name = $invoice['client_name'] ?? '';
$invoice_number = $invoice['invoice_number'] ?? '';
$invoice_date = $invoice['invoice_date'] ?? '';
$article_ai = $invoice['article_ai'] ?? '';
$payment_method = $invoice['payment_method'] ?? '';
$vehicle_make = $invoice['vehicle_make'] ?? '';
$vehicle_model = $invoice['vehicle_model'] ?? '';
$vehicle_plate = $invoice['vehicle_plate'] ?? '';
$subtotal = $invoice['subtotal'] ?? 0.0;
$tax = $invoice['tax'] ?? 0.0;
$total = $invoice['total'] ?? 0.0;
$random_design = false; // Pas aléatoire pour les factures existantes

// Utiliser le design enregistré pour le design aléatoire
$design_name = $invoice['design_template'] ?? 'default';
$design = get_random_design();
if ($design_name && $design_name !== 'default') {
    $design['name'] = $design_name;
}
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Facture #<?php echo htmlspecialchars($invoice_number); ?></title>
  <link rel="stylesheet" href="styles.css">
  <style>
    :root{ --accent: <?php echo $design['accent'];?>; --text: <?php echo $design['text'];?>; --muted: <?php echo $design['muted'];?>; --font: <?php echo $design['font'];?>; }
  </style>
</head>
<body>
  <div class="invoice-wrap">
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

    <table class="summary-table" style="width:100%;border-collapse:collapse;margin-top:10px;">
      <tr>
        <td style="vertical-align:top;width:60%;padding-right:12px;">
          <div class="in-words-box" style="border:1px solid #eef2ff;padding:8px;border-radius:6px;">
            <div class="in-words-label">ARRETE LE PRESENT BON DE COMMANDE A LA SOMME DE</div>
            <div class="in-words-value"><?php echo htmlspecialchars(number_to_words_fr($total)); ?></div>
          </div>
        </td>
        <td style="vertical-align:top;width:40%;">
          <table style="width:100%;border-collapse:collapse;">
            <tr>
              <td style="text-align:left;padding:4px 8px;">Sous-total</td>
              <td style="text-align:right;padding:4px 8px;"><?php echo number_format($subtotal,2);?> DA</td>
            </tr>
            <tr>
              <td style="text-align:left;padding:4px 8px;">TVA (<?php echo number_format($vat_rate,2);?>%)</td>
              <td style="text-align:right;padding:4px 8px;"><?php echo number_format($tax,2);?> DA</td>
            </tr>
            <tr>
              <td style="text-align:left;padding:6px 8px;font-weight:bold;border-top:1px solid #ddd;">Total</td>
              <td style="text-align:right;padding:6px 8px;font-weight:bold;border-top:1px solid #ddd;"><?php echo number_format($total,2);?> DA</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>
    <?php if($payment_method !== ''): ?>
      <div class="payment-method">Mode de paiement: <?php echo $payment_method === 'cash' ? 'Espèces' : ($payment_method === 'check' ? 'Chèque' : htmlspecialchars($payment_method)); ?></div>
    <?php endif; ?>

    <div class="actions">
      <button onclick="window.print()">Imprimer / Enregistrer en PDF</button>
      <a href="export_by_id.php?id=<?php echo $id; ?>&format=word">Télécharger en Word</a>
      <a href="export_by_id.php?id=<?php echo $id; ?>&format=excel">Télécharger en Excel</a>
      <a href="edit.php?id=<?php echo $id; ?>">Modifier</a>
      <a href="list.php">Retour à la liste</a>
    </div>
  </div>
</body>
</html>
