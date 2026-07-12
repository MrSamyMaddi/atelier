<?php
require_once __DIR__.'/../../includes/header.php';
?>
<div class="container-fluid mt-5">
  <div class="row">
    <div class="col-lg-10 offset-lg-1">
      <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
          <h2 class="mb-0"><i class="bi bi-file-earmark-pdf"></i> Générateur de factures</h2>
        </div>
        <div class="card-body">
          <form action="generate.php" method="post" id="invoiceForm">
            
            <!-- Atelier -->
            <div class="row mb-4">
              <div class="col-12">
                <h5 class="text-primary"><i class="bi bi-building"></i> Informations de l'atelier</h5>
                <hr>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Nom de l'atelier <span class="text-danger">*</span></label>
                <input type="text" name="atelier_name" class="form-control" required value="Atelier Exemple">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Adresse</label>
                <input type="text" name="atelier_address" class="form-control" value="1 rue Exemple, 75000 Paris">
              </div>
              <div class="col-md-3 mb-3">
                <label class="form-label">RC (Registre)</label>
                <input type="text" name="atelier_rc" class="form-control" placeholder="ex: 12B34-56789">
              </div>
              <div class="col-md-3 mb-3">
                <label class="form-label">NIF (Numéro fiscal)</label>
                <input type="text" name="atelier_nif" class="form-control" placeholder="ex: 1234567890123">
              </div>
              <div class="col-md-3 mb-3">
                <label class="form-label">NIS (Identifiant)</label>
                <input type="text" name="atelier_nis" class="form-control" placeholder="ex: 987654321">
              </div>
              <div class="col-md-3 mb-3">
                <label class="form-label">RIB (Bancaire)</label>
                <input type="text" name="atelier_rib" class="form-control" placeholder="FR76 3000...">
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">AI (Article imposition)</label>
                <input type="text" name="article_ai" class="form-control" placeholder="ex: AI-12345">
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">TVA (%)</label>
                <input type="number" name="vat_rate" class="form-control" step="0.01" min="0" max="100" value="0" id="vatRate">
              </div>
            </div>

            <!-- Client & Facture -->
            <div class="row mb-4">
              <div class="col-12">
                <h5 class="text-primary"><i class="bi bi-person"></i> Client & Facture</h5>
                <hr>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Nom du client <span class="text-danger">*</span></label>
                <input type="text" name="client_name" class="form-control" required value="Client Test">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Numéro de facture <span class="text-danger">*</span></label>
                <input type="text" name="invoice_number" class="form-control" required value="SPEC-">
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Marque véhicule</label>
                <input type="text" name="vehicle_make" class="form-control" placeholder="Ex: Renault">
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Modèle véhicule</label>
                <input type="text" name="vehicle_model" class="form-control" placeholder="Ex: Clio">
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Matricule</label>
                <input type="text" name="vehicle_plate" class="form-control" placeholder="Ex: 123-ABC-45">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Date</label>
                <input type="date" name="invoice_date" class="form-control" value="<?php echo date('Y-m-d');?>">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Mode de paiement</label>
                <select name="payment_method" class="form-control">
                  <option value="">-- Non précisé --</option>
                  <option value="cash">Espèces</option>
                  <option value="check">Chèque</option>
                </select>
              </div>
            </div>

            <!-- Lignes -->
            <div class="row mb-4">
              <div class="col-12">
                <h5 class="text-primary"><i class="bi bi-list"></i> Lignes de facture</h5>
                <hr>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered">
                    <thead class="table-light">
                      <tr>
                        <th>Désignation</th>
                        <th style="width:80px;">Qté</th>
                        <th style="width:120px;">PU (DA)</th>
                        <th style="width:120px;">Montant (DA)</th>
                        <th style="width:60px;"></th>
                      </tr>
                    </thead>
                    <tbody id="linesBody">
                      <tr class="line-row">
                        <td><input type="text" name="lines[0][desc]" class="form-control form-control-sm" placeholder="Désignation" required value="Révision"></td>
                        <td><input type="number" name="lines[0][qty]" class="form-control form-control-sm qty-input" step="1" min="1" value="1"></td>
                        <td><input type="number" name="lines[0][unit]" class="form-control form-control-sm unit-input" step="0.01" min="0" placeholder="0.00" value="80.00"></td>
                        <td><span class="line-amount">80.00</span> DA</td>
                        <td><button type="button" class="btn btn-sm btn-danger btnRemove">✕</button></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <button type="button" class="btn btn-sm btn-success" id="btnAddLine"><i class="bi bi-plus-circle"></i> Ajouter une ligne</button>
              </div>
            </div>

            <!-- Résumé des totaux -->
            <div class="row mb-4">
              <div class="col-12">
                <div class="card bg-light">
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-6">
                        <h6>Sous-total</h6>
                        <h5 id="subtotalDisplay">80.00 DA</h5>
                      </div>
                      <div class="col-md-6">
                        <h6>TVA</h6>
                        <h5 id="taxDisplay">0.00 DA</h5>
                      </div>
                      <div class="col-md-6 mt-3 border-top pt-3">
                        <h6 class="fw-bold">TOTAL</h6>
                        <h4 class="text-primary fw-bold" id="totalDisplay">80.00 DA</h4>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Options -->
            <div class="row mb-4">
              <div class="col-12">
                <h5 class="text-primary"><i class="bi bi-palette"></i> Options</h5>
                <hr>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="random_design" id="randomDesign" checked>
                  <label class="form-check-label" for="randomDesign">
                    Appliquer un design aléatoire
                  </label>
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="row">
              <div class="col-12">
                <button type="submit" class="btn btn-lg btn-primary"><i class="bi bi-file-pdf"></i> Générer la facture</button>
                <a href="list.php" class="btn btn-lg btn-secondary"><i class="bi bi-list"></i> Voir mes factures</a>
              </div>
            </div>

          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  let lineIdx = 1;
  
  function updateTotals() {
    let subtotal = 0;
    const rows = document.querySelectorAll('.line-row');
    
    rows.forEach(function(row) {
      const qtyInput = row.querySelector('.qty-input');
      const unitInput = row.querySelector('.unit-input');
      const amountSpan = row.querySelector('.line-amount');
      
      const qty = parseFloat(qtyInput.value) || 0;
      const unit = parseFloat(unitInput.value) || 0;
      const amount = qty * unit;
      
      amountSpan.textContent = amount.toFixed(2);
      subtotal += amount;
    });
    
    const vatRate = parseFloat(document.getElementById('vatRate').value) || 0;
    const tax = subtotal * (vatRate / 100);
    const total = subtotal + tax;
    
    document.getElementById('subtotalDisplay').textContent = subtotal.toFixed(2) + ' DA';
    document.getElementById('taxDisplay').textContent = tax.toFixed(2) + ' DA';
    document.getElementById('totalDisplay').textContent = total.toFixed(2) + ' DA';
  }
  
  function addLine() {
    const tbody = document.getElementById('linesBody');
    const tr = document.createElement('tr');
    tr.className = 'line-row';
    tr.innerHTML = '<td><input type="text" name="lines[' + lineIdx + '][desc]" class="form-control form-control-sm" placeholder="Désignation" required></td>' +
      '<td><input type="number" name="lines[' + lineIdx + '][qty]" class="form-control form-control-sm qty-input" step="1" min="1" value="1"></td>' +
      '<td><input type="number" name="lines[' + lineIdx + '][unit]" class="form-control form-control-sm unit-input" step="0.01" min="0" placeholder="0.00" value="0.00"></td>' +
      '<td><span class="line-amount">0.00</span> DA</td>' +
      '<td><button type="button" class="btn btn-sm btn-danger btnRemove">✕</button></td>';
    tbody.appendChild(tr);
    
    tr.querySelector('.btnRemove').addEventListener('click', function(e) {
      e.preventDefault();
      tr.remove();
      updateTotals();
    });
    
    tr.querySelectorAll('.qty-input, .unit-input').forEach(function(inp) {
      inp.addEventListener('change', updateTotals);
    });
    
    lineIdx++;
    updateTotals();
  }
  
  // Initialiser
  document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('btnAddLine').addEventListener('click', function(e) {
      e.preventDefault();
      addLine();
    });
    
    document.querySelectorAll('.btnRemove').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        btn.closest('tr').remove();
        updateTotals();
      });
    });
    
    document.querySelectorAll('.qty-input, .unit-input').forEach(function(inp) {
      inp.addEventListener('change', updateTotals);
    });
    
    document.getElementById('vatRate').addEventListener('change', updateTotals);
    
    updateTotals();
  });
})();
</script>

<?php require_once __DIR__.'/../../includes/footer.php'; ?>
