<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Récupérer tous les clients avec statistiques
$stmt = $pdo->query('
    SELECT 
        c.*,
        (SELECT COUNT(*) FROM vehicles WHERE client_id = c.id) as nb_vehicles,
        (SELECT COUNT(*) FROM interventions WHERE vehicle_id IN (SELECT id FROM vehicles WHERE client_id = c.id)) as nb_interventions,
        (SELECT COUNT(*) FROM reprogrammations WHERE client_id = c.id OR vehicle_id IN (SELECT id FROM vehicles WHERE client_id = c.id)) as nb_reprogrammations,
        (SELECT COUNT(*) FROM verifications_kilometrage WHERE client_id = c.id OR vehicle_id IN (SELECT id FROM vehicles WHERE client_id = c.id)) as nb_verifications
    FROM clients c
    ORDER BY c.created_at DESC
');

$clients = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.25rem;
    margin-bottom: 2rem;
}
.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    padding: 1.5rem;
    color: white;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: rgba(255,255,255,0.1);
    transform: rotate(45deg);
    transition: all 0.5s ease;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}
.stat-card:hover::before {
    top: -60%;
    right: -60%;
}
.stat-card.clients { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.stat-card.vehicles { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.stat-card.interventions { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.stat-card.services { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    margin: 0.5rem 0;
    position: relative;
    z-index: 1;
}
.stat-label {
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    opacity: 0.95;
    position: relative;
    z-index: 1;
}
.stat-icon {
    font-size: 3rem;
    opacity: 0.2;
    position: absolute;
    bottom: -10px;
    right: 10px;
}
.search-bar {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    margin-bottom: 2rem;
}
.search-bar input {
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 0.75rem 1rem;
    font-size: 1rem;
    transition: all 0.3s ease;
}
.search-bar input:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
}
.client-card {
    background: white;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border: none;
    overflow: hidden;
    transition: all 0.3s ease;
    position: relative;
}
.client-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 4px;
    background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
}
.client-card:hover {
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    transform: translateY(-2px);
}
.client-header {
    display: flex;
    align-items: center;
    gap: 1rem;
}
.client-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    font-weight: 700;
    flex-shrink: 0;
}
.client-info h5 {
    margin-bottom: 0.25rem;
    color: #2d3748;
    font-weight: 600;
}
.client-contact {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}
.contact-item {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    color: #718096;
    font-size: 0.9rem;
}
.contact-item i {
    color: #667eea;
}
.stat-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}
.stat-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.2s ease;
}
.stat-badge:hover {
    transform: scale(1.05);
}
.stat-badge.vehicles {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}
.stat-badge.interventions {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
}
.stat-badge.reprog {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}
.stat-badge.verif {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    color: white;
}
.action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
.btn-modern {
    border-radius: 8px;
    padding: 0.5rem 1rem;
    font-weight: 500;
    transition: all 0.2s ease;
    border: none;
}
.btn-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
.btn-details {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}
.btn-edit {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}
.btn-delete {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
    color: white;
}
.details-section {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 1.5rem;
    margin-top: 1.5rem;
}
.item-card {
    background: white;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 0.75rem;
    border-left: 4px solid #e9ecef;
    transition: all 0.2s ease;
    cursor: pointer;
}
.item-card:hover {
    transform: translateX(8px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border-left-color: #667eea;
}
.loading-spinner {
    display: inline-block;
    width: 1.5rem;
    height: 1.5rem;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: #718096;
}
.empty-state i {
    font-size: 5rem;
    margin-bottom: 1rem;
    opacity: 0.3;
}
@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr 1fr;
    }
    .client-header {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="m-0" style="color: #2d3748;"><i class="bi bi-people-fill" style="color: #667eea;"></i> Gestion des Clients</h2>
    <p class="text-muted mb-0 mt-1">Liste complète de vos clients et leur historique</p>
  </div>
  <div>
    <button type="button" class="btn btn-modern btn-details" onclick="openCreateModal()">
      <i class="bi bi-plus-circle-fill"></i> Nouveau Client
    </button>
  </div>
</div>

<!-- Statistiques -->
<div class="stats-grid">
    <div class="stat-card clients">
        <i class="bi bi-people-fill stat-icon"></i>
        <div class="stat-number"><?= count($clients) ?></div>
        <div class="stat-label">Total Clients</div>
    </div>
    <div class="stat-card vehicles">
        <i class="bi bi-car-front-fill stat-icon"></i>
        <div class="stat-number"><?= array_sum(array_column($clients, 'nb_vehicles')) ?></div>
        <div class="stat-label">Total Véhicules</div>
    </div>
    <div class="stat-card interventions">
        <i class="bi bi-tools stat-icon"></i>
        <div class="stat-number"><?= array_sum(array_column($clients, 'nb_interventions')) ?></div>
        <div class="stat-label">Interventions</div>
    </div>
    <div class="stat-card services">
        <i class="bi bi-speedometer2 stat-icon"></i>
        <div class="stat-number"><?= array_sum(array_column($clients, 'nb_reprogrammations')) + array_sum(array_column($clients, 'nb_verifications')) ?></div>
        <div class="stat-label">Services Spéciaux</div>
    </div>
</div>

<!-- Barre de recherche -->
<div class="search-bar">
    <div class="input-group">
        <span class="input-group-text border-0 bg-transparent">
            <i class="bi bi-search" style="color: #667eea; font-size: 1.2rem;"></i>
        </span>
        <input type="search" class="form-control border-0" id="searchInput" 
               placeholder="Rechercher un client par nom, téléphone, email...">
    </div>
</div>

<div id="clientsList">
    <?php if (empty($clients)): ?>
        <div class="empty-state">
            <i class="bi bi-people"></i>
            <h4>Aucun client enregistré</h4>
            <p class="text-muted">Commencez par ajouter votre premier client</p>
        </div>
    <?php else: ?>
        <?php foreach($clients as $client): ?>
        <div class="client-card" data-client-id="<?= $client['id'] ?>" 
             data-search="<?= strtolower($client['name'] . ' ' . ($client['phone'] ?? '') . ' ' . ($client['email'] ?? '')) ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-5">
                        <div class="client-header">
                            <div class="client-avatar">
                                <?= strtoupper(substr($client['name'], 0, 2)) ?>
                            </div>
                            <div class="client-info">
                                <h5 class="mb-1"><?= htmlspecialchars($client['name']) ?></h5>
                                <div class="client-contact">
                                    <?php if (!empty($client['phone'])): ?>
                                        <span class="contact-item">
                                            <i class="bi bi-telephone-fill"></i>
                                            <?= htmlspecialchars($client['phone']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($client['email'])): ?>
                                        <span class="contact-item">
                                            <i class="bi bi-envelope-fill"></i>
                                            <?= htmlspecialchars($client['email']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-badges">
                            <span class="stat-badge vehicles">
                                <i class="bi bi-car-front-fill"></i> <?= $client['nb_vehicles'] ?> Véhicule(s)
                            </span>
                            <span class="stat-badge interventions">
                                <i class="bi bi-tools"></i> <?= $client['nb_interventions'] ?> Intervention(s)
                            </span>
                            <span class="stat-badge reprog">
                                <i class="bi bi-cpu-fill"></i> <?= $client['nb_reprogrammations'] ?> Reprog
                            </span>
                            <span class="stat-badge verif">
                                <i class="bi bi-speedometer2"></i> <?= $client['nb_verifications'] ?> Vérif
                            </span>
                        </div>
                    </div>
                    <div class="col-md-3 text-end">
                        <div class="action-buttons justify-content-end">
                            <button class="btn btn-modern btn-details btn-sm" onclick="toggleDetails(<?= $client['id'] ?>)">
                                <i class="bi bi-eye-fill"></i> Détails
                            </button>
                            <button class="btn btn-modern btn-edit btn-sm" onclick="openEditModal(<?= $client['id'] ?>)">
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button class="btn btn-modern btn-delete btn-sm" onclick="deleteClient(<?= $client['id'] ?>)">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Section des détails (cachée par défaut) -->
                <div id="details-<?= $client['id'] ?>" class="details-section" style="display: none;">
                    <div class="text-center py-3">
                        <div class="loading-spinner"></div> Chargement des détails...
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
// Recherche en temps réel
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;
    
    searchInput.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        const cards = document.querySelectorAll('.client-card');
        
        let visibleCount = 0;
        cards.forEach(card => {
            const searchText = card.getAttribute('data-search');
            if (searchText && searchText.includes(query)) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        // Afficher un message si aucun résultat
        const existingMsg = document.getElementById('no-results-msg');
        if (existingMsg) existingMsg.remove();
        
        if (visibleCount === 0 && query) {
            const msg = document.createElement('div');
            msg.id = 'no-results-msg';
            msg.className = 'alert alert-warning text-center';
            msg.innerHTML = '<i class="bi bi-search"></i> Aucun client ne correspond à votre recherche.';
            document.getElementById('clientsList').prepend(msg);
        }
    });
});

// Fonction pour afficher/masquer les détails
const loadedDetails = new Set();

function toggleDetails(clientId) {
    const detailsDiv = document.getElementById('details-' + clientId);
    
    if (detailsDiv.style.display === 'none') {
        detailsDiv.style.display = 'block';
        
        // Charger les détails si pas encore chargés
        if (!loadedDetails.has(clientId)) {
            loadClientDetails(clientId);
        }
    } else {
        detailsDiv.style.display = 'none';
    }
}

function loadClientDetails(clientId) {
    const detailsDiv = document.getElementById('details-' + clientId);
    
    fetch('<?= BASE_URL ?>clients/ajax_client_details.php?id=' + clientId)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                detailsDiv.innerHTML = '<div class="alert alert-danger">' + data.error + '</div>';
                return;
            }
            
            loadedDetails.add(clientId);
            
            let html = '<div class="row">';
            
            // Véhicules
            html += '<div class="col-md-12 mb-3"><h6 class="text-success"><i class="bi bi-car-front-fill"></i> Véhicules (' + data.totals.vehicles + ')</h6>';
            if (data.vehicles.length > 0) {
                data.vehicles.forEach(v => {
                    const vehicleUrl = '<?= BASE_URL ?>interventions/by_vehicle.php?id=' + v.id;
                    html += `
                        <div class="item-card" style="cursor: pointer;" onclick="window.location.href='` + vehicleUrl + `'">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${escapeHtml(v.plate || 'Sans immatriculation')}</strong> - 
                                    ${escapeHtml(v.make || '')} ${escapeHtml(v.model || '')} 
                                    ${v.year ? '(' + escapeHtml(v.year) + ')' : ''}
                                    ${v.vin ? '<br><small class="text-muted">VIN: ' + escapeHtml(v.vin) + '</small>' : ''}
                                </div>
                                <div>
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    `;
                });
            } else {
                html += '<p class="text-muted">Aucun véhicule enregistré</p>';
            }
            html += '</div>';
            
            // Interventions
            html += '<div class="col-md-12 mb-3"><h6 class="text-primary"><i class="bi bi-tools"></i> Interventions (' + data.totals.interventions + ')</h6>';
            if (data.interventions.length > 0) {
                data.interventions.forEach(i => {
                    const interventionUrl = '<?= BASE_URL ?>interventions/detail.php?id=' + i.id;
                    html += `
                        <div class="item-card intervention" style="cursor: pointer;" onclick="window.location.href='` + interventionUrl + `'">
                            <div class="d-flex justify-content-between">
                                <div>
                                    ${i.category_name ? '<span class="badge bg-primary">' + escapeHtml(i.category_name) + '</span> ' : ''}
                                    <strong>${escapeHtml(i.description || 'Intervention')}</strong>
                                    <br><small class="text-muted">${formatDate(i.start_date)}</small>
                                    ${i.status ? ' - <span class="badge bg-secondary">' + escapeHtml(i.status) + '</span>' : ''}
                                </div>
                                <div class="text-end">
                                    ${i.total ? '<strong>' + parseFloat(i.total).toLocaleString('fr-DZ') + ' DZD</strong><br>' : ''}
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    `;
                });
            } else {
                html += '<p class="text-muted">Aucune intervention</p>';
            }
            html += '</div>';
            
            // Reprogrammations
            html += '<div class="col-md-12 mb-3"><h6 style="color: #6f42c1;"><i class="bi bi-cpu-fill"></i> Reprogrammations (' + data.totals.reprogrammations + ')</h6>';
            if (data.reprogrammations.length > 0) {
                data.reprogrammations.forEach(r => {
                    const reprogUrl = '<?= BASE_URL ?>reprogrammations/detail.php?id=' + r.id;
                    html += `
                        <div class="item-card reprogrammation" style="cursor: pointer;" onclick="window.location.href='` + reprogUrl + `'">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong>${escapeHtml(r.vehicule_marque || '')} ${escapeHtml(r.vehicule_modele || '')}</strong>
                                    ${r.type_intervention ? ' - ' + escapeHtml(r.type_intervention) : ''}
                                    <br><small class="text-muted">${formatDate(r.created_at)}</small>
                                    ${r.puissance_apres || r.couple_apres ? '<br><small>Puissance: ' + escapeHtml(r.puissance_apres || '-') + ' | Couple: ' + escapeHtml(r.couple_apres || '-') + '</small>' : ''}
                                </div>
                                <div class="text-end">
                                    ${r.amount_paid ? '<strong>' + parseFloat(r.amount_paid).toLocaleString('fr-DZ') + ' DZD</strong><br>' : ''}
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    `;
                });
            } else {
                html += '<p class="text-muted">Aucune reprogrammation</p>';
            }
            html += '</div>';
            
            // Vérifications
            html += '<div class="col-md-12 mb-3"><h6 class="text-warning"><i class="bi bi-speedometer"></i> Vérifications Kilométrage (' + data.totals.verifications + ')</h6>';
            if (data.verifications.length > 0) {
                data.verifications.forEach(v => {
                    const resultColor = v.resultat === 'coherent' ? 'success' : (v.resultat === 'non_coherent' ? 'danger' : 'warning');
                    const verifUrl = '<?= BASE_URL ?>interventions/verification_kilometrage_pdf.php?id=' + v.id;
                    html += `
                        <div class="item-card verification" style="cursor: pointer;" onclick="window.location.href='` + verifUrl + `'">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong>${escapeHtml(v.vehicule_marque || '')} ${escapeHtml(v.vehicule_modele || '')} ${escapeHtml(v.vehicule_immatriculation || '')}</strong>
                                    <br><small class="text-muted">${formatDate(v.created_at)}</small>
                                    ${v.resultat ? '<br><span class="badge bg-' + resultColor + '">' + escapeHtml(v.resultat).toUpperCase() + '</span>' : ''}
                                </div>
                                <div class="text-end">
                                    ${v.prix ? '<strong>' + parseFloat(v.prix).toLocaleString('fr-DZ') + ' DZD</strong><br>' : ''}
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    `;
                });
            } else {
                html += '<p class="text-muted">Aucune vérification</p>';
            }
            html += '</div>';
            
            html += '</div>';
            
            detailsDiv.innerHTML = html;
        })
        .catch(error => {
            console.error('Erreur:', error);
            detailsDiv.innerHTML = '<div class="alert alert-danger">Erreur lors du chargement des détails</div>';
        });
}

function escapeHtml(text) {
    const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
    return text ? String(text).replace(/[&<>"']/g, m => map[m]) : '';
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleDateString('fr-FR', { year: 'numeric', month: 'long', day: 'numeric' });
}

function openCreateModal() {
    ModalUtils.loadModal('<?= BASE_URL ?>clients/ajax_create.php', 'Ajouter un client');
}

function openEditModal(id) {
    ModalUtils.loadModal('<?= BASE_URL ?>clients/ajax_edit.php?id=' + id, 'Modifier le client');
}

function deleteClient(id) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer ce client ?')) {
        return;
    }
    
    fetch('<?= BASE_URL ?>clients/ajax_delete.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'id=' + id
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Client supprimé avec succès');
            location.reload();
        } else {
            alert(data.message || 'Erreur lors de la suppression');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur lors de la suppression');
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>