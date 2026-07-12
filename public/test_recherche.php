<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test Recherche Client</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Test Recherche Client</h2>
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Rechercher un client</label>
                    <input type="text" id="client-search" class="form-control" placeholder="Tapez le nom, téléphone ou email..." autocomplete="off">
                    <div id="client-search-results" class="list-group mt-2" style="display: none; max-height: 200px; overflow-y: auto;"></div>
                </div>
                <div id="result" class="alert alert-info" style="display: none;"></div>
            </div>
        </div>
    </div>

<script>
let clientSearchTimeout;
const clientSearchInput = document.getElementById('client-search');
const clientSearchResults = document.getElementById('client-search-results');
const resultDiv = document.getElementById('result');

function escapeHtml(text) {
  const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
  return text ? String(text).replace(/[&<>"']/g, m => map[m]) : '';
}

if (clientSearchInput) {
  console.log('✓ Input client-search trouvé');
  clientSearchInput.addEventListener('input', function() {
    console.log('✓ Event input déclenché, valeur:', this.value);
    clearTimeout(clientSearchTimeout);
    const query = this.value.trim();
    
    if (query.length < 2) {
      clientSearchResults.style.display = 'none';
      resultDiv.style.display = 'none';
      return;
    }
    
    clientSearchTimeout = setTimeout(() => {
      const url = `/atelier/public/ajax_search_clients.php?q=${encodeURIComponent(query)}`;
      console.log('🔍 Recherche client:', url);
      resultDiv.innerHTML = `Recherche en cours pour "${escapeHtml(query)}"...`;
      resultDiv.className = 'alert alert-info';
      resultDiv.style.display = 'block';
      
      fetch(url)
        .then(r => {
          console.log('📥 Response status:', r.status, r.statusText);
          if (!r.ok) {
            throw new Error(`HTTP ${r.status}: ${r.statusText}`);
          }
          return r.json();
        })
        .then(clients => {
          console.log('✅ Résultats clients:', clients);
          resultDiv.innerHTML = `${clients.length} client(s) trouvé(s)`;
          resultDiv.className = 'alert alert-success';
          
          if (clients.error) {
            clientSearchResults.innerHTML = `<div class="list-group-item list-group-item-danger">${escapeHtml(clients.error)}</div>`;
            clientSearchResults.style.display = 'block';
            return;
          }
          if (clients.length > 0) {
            clientSearchResults.innerHTML = clients.map(c => `
              <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <strong>${escapeHtml(c.name)}</strong>
                    ${c.phone ? `<br><small class="text-muted"><i class="bi bi-telephone"></i> ${escapeHtml(c.phone)}</small>` : ''}
                  </div>
                  <div class="text-end">
                    <span class="badge bg-primary">${c.total_interventions} intervention(s)</span>
                    ${c.total_vehicles > 0 ? `<br><span class="badge bg-success">${c.total_vehicles} véhicule(s)</span>` : ''}
                  </div>
                </div>
              </div>
            `).join('');
            clientSearchResults.style.display = 'block';
          } else {
            clientSearchResults.innerHTML = '<div class="list-group-item">Aucun client trouvé</div>';
            clientSearchResults.style.display = 'block';
          }
        })
        .catch(error => {
          console.error('❌ Erreur recherche client:', error);
          resultDiv.innerHTML = `Erreur: ${escapeHtml(error.message)}`;
          resultDiv.className = 'alert alert-danger';
          clientSearchResults.innerHTML = `<div class="list-group-item list-group-item-danger">Erreur: ${escapeHtml(error.message)}</div>`;
          clientSearchResults.style.display = 'block';
        });
    }, 300);
  });
} else {
  console.error('❌ Input client-search NON trouvé!');
}

console.log('✓ Script chargé');
</script>
</body>
</html>
