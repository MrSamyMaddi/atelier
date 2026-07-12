<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Pagination
$per_page = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Compter le nombre total (crée la table si elle n'existe pas)
try {
    $count_stmt = $pdo->query('SELECT COUNT(*) FROM verifications_kilometrage');
    $total = (int)$count_stmt->fetchColumn();
} catch (PDOException $e) {
    // Table manquante : créer la table minimale puis continuer
            try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS verifications_kilometrage (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_nom VARCHAR(255),
            client_prenom VARCHAR(255),
            client_telephone VARCHAR(50),
            client_adresse TEXT,
            vehicule_marque VARCHAR(255),
            vehicule_modele VARCHAR(255),
            vehicule_annee VARCHAR(10),
            vehicule_immatriculation VARCHAR(50),
            vehicule_vin VARCHAR(50),
            vehicule_type_moteur VARCHAR(255),
            km_compteur VARCHAR(50),
            km_obd VARCHAR(50),
            km_calculateur_moteur VARCHAR(50),
            km_abs_bcm VARCHAR(50),
            methode_obd BOOLEAN DEFAULT 0,
            methode_calculateurs BOOLEAN DEFAULT 0,
            methode_historique BOOLEAN DEFAULT 0,
            methode_usure BOOLEAN DEFAULT 0,
            methode_autre BOOLEAN DEFAULT 0,
            prix DECIMAL(10,2) NULL,
            methode_autre_texte TEXT,
            resultat VARCHAR(50),
            message_explicatif TEXT,
            data_json TEXT,
            created_at DATETIME,
            INDEX idx_created (created_at)
        )");
    } catch (PDOException $e2) {
        // Si la création échoue, propager l'erreur pour debugging
        throw $e2;
    }

    // Réinitialiser à zéro après création
    $total = 0;
}

$total_pages = ($total > 0) ? ceil($total / $per_page) : 0;

// Récupérer les vérifications (LIMIT/OFFSET assemblés avec des entiers pour éviter les erreurs de syntaxe)
$limit = (int)$per_page;
$off = (int)$offset;
// Ensure 'prix' column exists (best-effort)
try {
    $pdo->exec("ALTER TABLE verifications_kilometrage ADD COLUMN IF NOT EXISTS prix DECIMAL(10,2) NULL");
} catch (Exception $e) {
    // ignore - older MariaDB/MySQL may not support IF NOT EXISTS; we'll ignore
}
$sql = "SELECT id, client_nom, client_prenom, vehicule_marque, vehicule_modele, 
        vehicule_immatriculation, resultat, prix, created_at
    FROM verifications_kilometrage
    ORDER BY created_at DESC
    LIMIT $limit OFFSET $off";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$verifications = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <?php if (isset($_GET['deleted'])): ?>
                <?php if ($_GET['deleted'] == '1'): ?>
                    <div class="alert alert-success">Vérification supprimée avec succès.</div>
                <?php else: ?>
                    <div class="alert alert-danger">La suppression a échoué.</div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'edit'): ?>
                <div class="alert alert-info alert-dismissible fade show">
                    <i class="bi bi-info-circle-fill"></i> 
                    <strong>Pour modifier une vérification kilométrage :</strong> Utilisez le bouton "Modifier" (crayon) dans la liste ci-dessous.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1><i class="bi bi-speedometer2"></i> Vérifications du Kilométrage</h1>
                <a href="verification_kilometrage.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Nouvelle vérification
                </a>
            </div>

                        <form method="get" class="mb-3" id="vk_searchForm" onsubmit="return false;">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="search" class="form-control" id="vk_searchInput" placeholder="Rechercher client, véhicule, immatriculation ou résultat..." autocomplete="off">
                                <button class="btn btn-outline-secondary" id="vk_clearBtn" style="display:none;">
                                    <i class="bi bi-x-circle"></i> Effacer
                                </button>
                            </div>
                        </form>

                        <?php if (empty($verifications)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Aucune vérification enregistrée pour le moment.
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>N° Rapport</th>
                                        <th>Date</th>
                                        <th>Client</th>
                                        <th>Véhicule</th>
                                        <th>Immatriculation</th>
                                        <th>Résultat</th>
                                        <th>Prix</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($verifications as $v): ?>
                                        <tr>
                                            <td>
                                                <strong>VK-<?= str_pad($v['id'], 6, '0', STR_PAD_LEFT) ?></strong>
                                            </td>
                                            <td><?= date('d/m/Y H:i', strtotime($v['created_at'])) ?></td>
                                            <td>
                                                <?php 
                                                $client_display = trim(($v['client_nom'] ?? '') . ' ' . ($v['client_prenom'] ?? ''));
                                                echo $client_display ? htmlspecialchars($client_display) : '<em class="text-muted">Non mentionné</em>';
                                                ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $vehicule_display = trim(($v['vehicule_marque'] ?? '') . ' ' . ($v['vehicule_modele'] ?? ''));
                                                echo $vehicule_display ? htmlspecialchars($vehicule_display) : '<em class="text-muted">Non mentionné</em>';
                                                ?>
                                            </td>
                                            <td>
                                                <?php 
                                                echo $v['vehicule_immatriculation'] 
                                                    ? htmlspecialchars($v['vehicule_immatriculation']) 
                                                    : '<em class="text-muted">Non mentionné</em>';
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($v['resultat'] === 'coherent'): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle"></i> Cohérent
                                                    </span>
                                                <?php elseif ($v['resultat'] === 'non_coherent'): ?>
                                                    <span class="badge bg-danger">
                                                        <i class="bi bi-x-circle"></i> Non cohérent
                                                    </span>
                                                <?php elseif ($v['resultat'] === 'impossible'): ?>
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="bi bi-question-circle"></i> Indéterminé
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Non spécifié</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?= isset($v['prix']) && $v['prix'] !== null ? number_format((float)$v['prix'], 2, ',', ' ') . ' DZD' : '<em class="text-muted">—</em>' ?>
                                            </td>
                                            <td>
                                                <a href="verification_kilometrage_pdf.php?id=<?= $v['id'] ?>" 
                                                   class="btn btn-sm btn-primary me-1" 
                                                   target="_blank"
                                                   title="Voir le rapport PDF">
                                                    <i class="bi bi-file-pdf"></i>
                                                </a>

                                                <button type="button" class="btn btn-sm btn-outline-secondary me-1 vk-edit-btn" data-id="<?= $v['id'] ?>" title="Modifier">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>

                                                <button type="button" class="btn btn-sm btn-danger vk-delete-btn" data-id="<?= $v['id'] ?>" title="Supprimer">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Formulaire de suppression réutilisable -->
                        <form id="vk_deleteForm" method="post" action="verification_kilometrage_delete.php" style="display:none;">
                            <input type="hidden" name="id" id="vk_deleteId">
                        </form>

                        <!-- Modal d'édition (popup) -->
                        <div class="modal fade" id="vkEditModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Modifier la vérification</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form id="vk_editForm">
                                            <input type="hidden" name="id" id="vk_edit_id">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Nom client</label>
                                                    <input class="form-control" name="client_nom" id="vk_client_nom">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Prénom client</label>
                                                    <input class="form-control" name="client_prenom" id="vk_client_prenom">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Téléphone</label>
                                                    <input class="form-control" name="client_telephone" id="vk_client_telephone">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Adresse</label>
                                                    <input class="form-control" name="client_adresse" id="vk_client_adresse">
                                                </div>

                                                <div class="col-md-4">
                                                    <label class="form-label">Marque</label>
                                                    <input class="form-control" name="vehicule_marque" id="vk_vehicule_marque">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Modèle</label>
                                                    <input class="form-control" name="vehicule_modele" id="vk_vehicule_modele">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Année</label>
                                                    <input class="form-control" name="vehicule_annee" id="vk_vehicule_annee">
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label">Immatriculation</label>
                                                    <input class="form-control" name="vehicule_immatriculation" id="vk_vehicule_immatriculation">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">VIN</label>
                                                    <input class="form-control" name="vehicule_vin" id="vk_vehicule_vin">
                                                </div>
                                                <div class="col-md-12">
                                                    <label class="form-label">Type moteur</label>
                                                    <input class="form-control" name="vehicule_type_moteur" id="vk_vehicule_type_moteur">
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">KM Compteur</label>
                                                    <input class="form-control" name="km_compteur" id="vk_km_compteur">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">KM OBD</label>
                                                    <input class="form-control" name="km_obd" id="vk_km_obd">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">KM Calculateur</label>
                                                    <input class="form-control" name="km_calculateur_moteur" id="vk_km_calculateur_moteur">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">KM ABS/BCM</label>
                                                    <input class="form-control" name="km_abs_bcm" id="vk_km_abs_bcm">
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label">Méthodes utilisées</label>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input" type="checkbox" id="vk_methode_obd" name="methode_obd" value="1">
                                                        <label class="form-check-label" for="vk_methode_obd">Lecture OBD</label>
                                                    </div>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input" type="checkbox" id="vk_methode_calculateurs" name="methode_calculateurs" value="1">
                                                        <label class="form-check-label" for="vk_methode_calculateurs">Comparaison des calculateurs</label>
                                                    </div>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input" type="checkbox" id="vk_methode_historique" name="methode_historique" value="1">
                                                        <label class="form-check-label" for="vk_methode_historique">Analyse historique entretien</label>
                                                    </div>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input" type="checkbox" id="vk_methode_usure" name="methode_usure" value="1">
                                                        <label class="form-check-label" for="vk_methode_usure">Analyse de l'état d'usure</label>
                                                    </div>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input" type="checkbox" id="vk_methode_autre" name="methode_autre" value="1">
                                                        <label class="form-check-label" for="vk_methode_autre">Autre</label>
                                                    </div>
                                                    <input class="form-control mt-2" name="methode_autre_texte" id="vk_methode_autre_texte" placeholder="Préciser autre méthode">
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label">Résultat</label>
                                                    <select class="form-select" name="resultat" id="vk_resultat">
                                                        <option value="">--</option>
                                                        <option value="coherent">Cohérent</option>
                                                        <option value="non_coherent">Non cohérent</option>
                                                        <option value="impossible">Indéterminé</option>
                                                    </select>
                                                </div>

                                                <div class="col-md-3">
                                                    <label class="form-label">Prix (DZD)</label>
                                                    <input class="form-control" name="prix" id="vk_prix" placeholder="0.00">
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label">Message explicatif</label>
                                                    <textarea class="form-control" name="message_explicatif" id="vk_message_explicatif" rows="5"></textarea>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                        <button type="button" class="btn btn-primary" id="vk_saveBtn">Enregistrer</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Navigation des pages">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page - 1 ?>">Précédent</a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page + 1 ?>">Suivant</a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>

                                <script>
                                // Dynamic search for verification list
                                document.addEventListener('DOMContentLoaded', function() {
                                    const searchInput = document.getElementById('vk_searchInput');
                                    const clearBtn = document.getElementById('vk_clearBtn');
                                    const tbody = document.querySelector('table tbody');

                                    if (!searchInput || !tbody) return;

                                    searchInput.addEventListener('input', function() {
                                        const query = this.value.toLowerCase().trim();
                                        clearBtn.style.display = query ? 'block' : 'none';

                                        const rows = tbody.querySelectorAll('tr');
                                        let visibleCount = 0;

                                        rows.forEach(row => {
                                            const hasColspan = row.querySelector('td[colspan]');
                                            if (hasColspan) return;

                                            const text = row.textContent.toLowerCase();
                                            if (text.includes(query)) {
                                                row.style.display = '';
                                                visibleCount++;
                                            } else {
                                                row.style.display = 'none';
                                            }
                                        });
                                    });

                                    clearBtn.addEventListener('click', function(e) {
                                        e.preventDefault();
                                        searchInput.value = '';
                                        searchInput.dispatchEvent(new Event('input'));
                                        searchInput.focus();
                                    });
                                });
                                </script>

                                <script>
                                // Delete handler for verifications (confirmation then submit hidden form)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const deleteForm = document.getElementById('vk_deleteForm');
                                    const deleteIdInput = document.getElementById('vk_deleteId');

                                    document.querySelectorAll('.vk-delete-btn').forEach(btn => {
                                        btn.addEventListener('click', function() {
                                            const id = this.getAttribute('data-id');
                                            if (!id) return;
                                            if (confirm('Confirmer la suppression de cette vérification ? Cette action est irréversible.')) {
                                                deleteIdInput.value = id;
                                                deleteForm.submit();
                                            }
                                        });
                                    });
                                
                                    // Edition en modal : fetch data and populate modal
                                    const editModalEl = document.getElementById('vkEditModal');
                                    const vkEditModal = editModalEl ? new bootstrap.Modal(editModalEl) : null;

                                    document.querySelectorAll('.vk-edit-btn').forEach(btn => {
                                        btn.addEventListener('click', function(e) {
                                            e.preventDefault();
                                            const id = this.getAttribute('data-id');
                                            if (!id) return;
                                            fetch('verification_kilometrage_fetch.php?id=' + encodeURIComponent(id), {credentials: 'same-origin'})
                                                .then(r => r.json())
                                                .then(json => {
                                                    if (!json.success) {
                                                        alert('Impossible de charger la vérification');
                                                        return;
                                                    }
                                                    const d = json.data;
                                                    document.getElementById('vk_edit_id').value = d.id;
                                                    document.getElementById('vk_client_nom').value = d.client_nom || '';
                                                    document.getElementById('vk_client_prenom').value = d.client_prenom || '';
                                                    document.getElementById('vk_client_telephone').value = d.client_telephone || '';
                                                    document.getElementById('vk_client_adresse').value = d.client_adresse || '';
                                                    document.getElementById('vk_vehicule_marque').value = d.vehicule_marque || '';
                                                    document.getElementById('vk_vehicule_modele').value = d.vehicule_modele || '';
                                                    document.getElementById('vk_vehicule_annee').value = d.vehicule_annee || '';
                                                    document.getElementById('vk_vehicule_immatriculation').value = d.vehicule_immatriculation || '';
                                                    document.getElementById('vk_vehicule_vin').value = d.vehicule_vin || '';
                                                    document.getElementById('vk_vehicule_type_moteur').value = d.vehicule_type_moteur || '';
                                                    document.getElementById('vk_km_compteur').value = d.km_compteur || '';
                                                    document.getElementById('vk_km_obd').value = d.km_obd || '';
                                                    document.getElementById('vk_km_calculateur_moteur').value = d.km_calculateur_moteur || '';
                                                    document.getElementById('vk_km_abs_bcm').value = d.km_abs_bcm || '';
                                                    document.getElementById('vk_methode_obd').checked = !!d.methode_obd;
                                                    document.getElementById('vk_methode_calculateurs').checked = !!d.methode_calculateurs;
                                                    document.getElementById('vk_methode_historique').checked = !!d.methode_historique;
                                                    document.getElementById('vk_methode_usure').checked = !!d.methode_usure;
                                                    document.getElementById('vk_methode_autre').checked = !!d.methode_autre;
                                                    document.getElementById('vk_methode_autre_texte').value = d.methode_autre_texte || '';
                                                    document.getElementById('vk_resultat').value = d.resultat || '';
                                                    document.getElementById('vk_message_explicatif').value = d.message_explicatif || '';
                                                    document.getElementById('vk_prix').value = d.prix !== undefined && d.prix !== null ? d.prix : '';
                                                    if (vkEditModal) vkEditModal.show();
                                                }).catch(() => alert('Erreur réseau'));
                                        });
                                    });

                                    // Auto-génération du message explicatif dans le modal
                                    let vk_modal_msg_touched = false;
                                    const vk_modal_message_field = document.getElementById('vk_message_explicatif');

                                    function vk_generate_modal_message() {
                                        if (vk_modal_msg_touched) return;
                                        const sel = document.getElementById('vk_resultat');
                                        if (!sel) return;

                                        const kmComp = (document.getElementById('vk_km_compteur') || {}).value || '';
                                        const kmObd = (document.getElementById('vk_km_obd') || {}).value || '';
                                        const kmCalc = (document.getElementById('vk_km_calculateur_moteur') || {}).value || '';
                                        const kmAbs = (document.getElementById('vk_km_abs_bcm') || {}).value || '';
                                        const methods = [];
                                        if (document.getElementById('vk_methode_obd') && document.getElementById('vk_methode_obd').checked) methods.push('Lecture OBD');
                                        if (document.getElementById('vk_methode_calculateurs') && document.getElementById('vk_methode_calculateurs').checked) methods.push('Comparaison des calculateurs');
                                        if (document.getElementById('vk_methode_historique') && document.getElementById('vk_methode_historique').checked) methods.push('Analyse historique entretien');
                                        if (document.getElementById('vk_methode_usure') && document.getElementById('vk_methode_usure').checked) methods.push('Analyse de l\'etat d\'usure');
                                        if (document.getElementById('vk_methode_autre') && document.getElementById('vk_methode_autre').checked) methods.push(document.getElementById('vk_methode_autre_texte').value || 'Autre');

                                        let generated = '';
                                        const value = sel.value;
                                        if (value === 'coherent') {
                                            generated = `Après analyse (${methods.join(', ') || 'méthodes non précisées'}), les relevés ${kmComp ? '(' + kmComp + ' compteur)' : ''} ${kmObd ? '(' + kmObd + ' OBD)' : ''} ${kmCalc ? '(' + kmCalc + ' calculateur moteur)' : ''} ${kmAbs ? '(' + kmAbs + ' ABS/BCM)' : ''} semblent cohérents entre eux. L'état d'usure est compatible avec le kilométrage affiché. Le kilométrage paraît authentique.`;
                                        } else if (value === 'non_coherent') {
                                            generated = `Après analyse (${methods.join(', ') || 'méthodes non précisées'}), des écarts significatifs ont été relevés entre les sources de kilométrage ${kmComp ? '(compteur: ' + kmComp + ')' : ''} ${kmObd ? '(OBD: ' + kmObd + ')' : ''} ${kmCalc ? '(calculateur: ' + kmCalc + ')' : ''} ${kmAbs ? '(ABS/BCM: ' + kmAbs + ')' : ''}. Ces incohérences peuvent indiquer une manipulation du compteur. Nous recommandons des vérifications complémentaires.`;
                                        } else if (value === 'impossible') {
                                            generated = `Les données disponibles (${methods.join(', ') || 'aucune'}) sont insuffisantes ou contradictoires pour déterminer l'authenticité du kilométrage. Des examens supplémentaires sont recommandés.`;
                                        }

                                        if (vk_modal_message_field && !vk_modal_msg_touched) vk_modal_message_field.value = generated;
                                    }

                                    // Attacher listeners sur champs du modal
                                    ['vk_km_compteur','vk_km_obd','vk_km_calculateur_moteur','vk_km_abs_bcm','vk_methode_obd','vk_methode_calculateurs','vk_methode_historique','vk_methode_usure','vk_methode_autre_texte','vk_resultat'].forEach(id => {
                                        const el = document.getElementById(id);
                                        if (!el) return;
                                        const ev = (el.tagName === 'INPUT' && el.type === 'checkbox') ? 'change' : 'input';
                                        el.addEventListener(ev, function() {
                                            if (!vk_modal_msg_touched) vk_generate_modal_message();
                                        });
                                    });

                                    if (vk_modal_message_field) {
                                        vk_modal_message_field.addEventListener('input', function() { vk_modal_msg_touched = true; });
                                    }

                                    // Save from modal via AJAX
                                    const saveBtn = document.getElementById('vk_saveBtn');
                                    if (saveBtn) {
                                        saveBtn.addEventListener('click', function() {
                                            const form = document.getElementById('vk_editForm');
                                            const formData = new FormData(form);
                                            fetch('verification_kilometrage_update.php', {
                                                method: 'POST',
                                                credentials: 'same-origin',
                                                body: formData
                                            }).then(r => r.json()).then(json => {
                                                if (json.success) {
                                                    if (vkEditModal) vkEditModal.hide();
                                                    // reload to reflect changes
                                                    location.reload();
                                                } else {
                                                    alert('Erreur lors de la sauvegarde');
                                                }
                                            }).catch(() => alert('Erreur réseau lors de la sauvegarde'));
                                        });
                                    }
                                });
                                </script>

                <div class="mt-3">
                    <p class="text-muted">
                        <i class="bi bi-info-circle"></i> 
                        Total : <?= $total ?> vérification(s) enregistrée(s)
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
