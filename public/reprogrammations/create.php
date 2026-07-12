<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// Charger les clients et véhicules existants
$clients = $pdo->query('SELECT id, name FROM clients ORDER BY name')->fetchAll();
$vehicles = $pdo->query('SELECT id, client_id, plate, make, model, vin FROM vehicles ORDER BY plate')->fetchAll();

$errors = [];
$success = false;

// Initialiser les variables
$client_id = null;
$vehicle_id = null;
$client_nom = '';
$client_prenom = '';
$client_telephone = '';
$client_adresse = '';
$vehicule_marque = '';
$vehicule_modele = '';
$vehicule_annee = '';
$vehicule_immatriculation = '';
$vehicule_vin = '';
$vehicule_type_moteur = '';
$vehicule_puissance_origine = '';
$vehicule_couple_origine = '';
$type_intervention = '';
$type_intervention_autre = '';
$puissance_apres = '';
$couple_apres = '';
$gains_puissance = '';
$gains_couple = '';
$methode = '';
$outil_utilise = '';
$fichier_origine = '';
$fichier_modifie = '';
$observations = '';
$essai_routier = false;
$essai_banc = false;
$amount_paid = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer les données du formulaire
    $client_id = (isset($_POST['client_id']) && $_POST['client_id'] !== '') ? intval($_POST['client_id']) : null;
    $vehicle_id = (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] !== '') ? intval($_POST['vehicle_id']) : null;
    
    $client_nom = trim($_POST['client_nom'] ?? '');
    $client_prenom = trim($_POST['client_prenom'] ?? '');
    $client_telephone = trim($_POST['client_telephone'] ?? '');
    $client_adresse = trim($_POST['client_adresse'] ?? '');
    
    // Si un client existant est sélectionné, charger ses infos
    if ($client_id !== null) {
        $stmt = $pdo->prepare('SELECT name, phone, email, address FROM clients WHERE id = ? LIMIT 1');
        $stmt->execute([$client_id]);
        $client_data = $stmt->fetch();
        if ($client_data) {
            $client_nom = $client_data['name'];
            $client_prenom = '';
            $client_telephone = $client_data['phone'] ?? '';
            $client_adresse = $client_data['address'] ?? '';
        }
    }
    
    // Si un véhicule existant est sélectionné, charger ses infos
    if ($vehicle_id !== null) {
        $stmt = $pdo->prepare('SELECT plate, make, model, year, vin FROM vehicles WHERE id = ? LIMIT 1');
        $stmt->execute([$vehicle_id]);
        $vehicle_data = $stmt->fetch();
        if ($vehicle_data) {
            $vehicule_marque = $vehicle_data['make'] ?? '';
            $vehicule_modele = $vehicle_data['model'] ?? '';
            $vehicule_annee = $vehicle_data['year'] ?? '';
            $vehicule_immatriculation = $vehicle_data['plate'] ?? '';
            $vehicule_vin = $vehicle_data['vin'] ?? '';
        } else {
            $vehicule_marque = trim($_POST['vehicule_marque'] ?? '');
            $vehicule_modele = trim($_POST['vehicule_modele'] ?? '');
            $vehicule_annee = trim($_POST['vehicule_annee'] ?? '');
            $vehicule_immatriculation = trim($_POST['vehicule_immatriculation'] ?? '');
            $vehicule_vin = trim($_POST['vehicule_vin'] ?? '');
        }
    } else {
        $vehicule_marque = trim($_POST['vehicule_marque'] ?? '');
        $vehicule_modele = trim($_POST['vehicule_modele'] ?? '');
        $vehicule_annee = trim($_POST['vehicule_annee'] ?? '');
        $vehicule_immatriculation = trim($_POST['vehicule_immatriculation'] ?? '');
        $vehicule_vin = trim($_POST['vehicule_vin'] ?? '');
    }
    
    $vehicule_type_moteur = trim($_POST['vehicule_type_moteur'] ?? '');
    $vehicule_puissance_origine = trim($_POST['vehicule_puissance_origine'] ?? '');
    $vehicule_couple_origine = trim($_POST['vehicule_couple_origine'] ?? '');
    
    $type_intervention = trim($_POST['type_intervention'] ?? '');
    $type_intervention_autre = trim($_POST['type_intervention_autre'] ?? '');
    
    $puissance_apres = trim($_POST['puissance_apres'] ?? '');
    $couple_apres = trim($_POST['couple_apres'] ?? '');
    $gains_puissance = trim($_POST['gains_puissance'] ?? '');
    $gains_couple = trim($_POST['gains_couple'] ?? '');
    
    $methode = trim($_POST['methode'] ?? '');
    $outil_utilise = trim($_POST['outil_utilise'] ?? '');
    $fichier_origine = trim($_POST['fichier_origine'] ?? '');
    $fichier_modifie = trim($_POST['fichier_modifie'] ?? '');
    
    $observations = trim($_POST['observations'] ?? '');
    $essai_routier = isset($_POST['essai_routier']);
    $essai_banc = isset($_POST['essai_banc']);
    
    $amount_paid = trim($_POST['amount_paid'] ?? '');
    
    // Validations
    if ($type_intervention === 'autre' && empty($type_intervention_autre)) {
        $errors[] = 'Veuillez préciser le type d\'intervention si vous sélectionnez "Autre".';
    }
    
    // Normaliser le montant
    $amount_val = 0.00;
    if ($amount_paid !== '') {
        $ap = str_replace(' ', '', $amount_paid);
        $ap = str_replace(',', '.', $ap);
        if (is_numeric($ap)) {
            $amount_val = round((float)$ap, 2);
        } else {
            $errors[] = 'Montant invalide.';
        }
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // 1. Créer ou récupérer le client
            if ($client_id === null && !empty($client_nom)) {
                // Construire le nom complet (nom + prénom)
                $nom_complet = trim($client_nom . ' ' . $client_prenom);
                
                // Vérifier si un client avec ce nom et téléphone existe déjà
                $stmt = $pdo->prepare('SELECT id FROM clients WHERE name = ? AND phone = ? LIMIT 1');
                $stmt->execute([$nom_complet, $client_telephone]);
                $existing_client = $stmt->fetch();
                
                if ($existing_client) {
                    $client_id = $existing_client['id'];
                } else {
                    // Créer un nouveau client avec le nom complet
                    $stmt = $pdo->prepare('INSERT INTO clients (name, phone, address, created_at) VALUES (?, ?, ?, NOW())');
                    $stmt->execute([$nom_complet, $client_telephone, $client_adresse]);
                    $client_id = $pdo->lastInsertId();
                }
            } elseif ($client_id !== null && !empty($client_prenom)) {
                // Si un client existant est sélectionné et qu'un prénom est fourni, mettre à jour le nom complet
                try {
                    $nom_complet = trim($client_nom . ' ' . $client_prenom);
                    $updateStmt = $pdo->prepare('UPDATE clients SET name = ? WHERE id = ?');
                    $updateStmt->execute([$nom_complet, $client_id]);
                } catch (Exception $e) {
                    // Ignorer les erreurs de mise à jour
                }
            }
            
            // 2. Créer ou récupérer le véhicule
            if ($vehicle_id === null && (!empty($vehicule_immatriculation) || !empty($vehicule_vin) || !empty($vehicule_marque))) {
                // Vérifier si un véhicule avec cette immatriculation ou VIN existe déjà
                if (!empty($vehicule_immatriculation)) {
                    $stmt = $pdo->prepare('SELECT id FROM vehicles WHERE plate = ? LIMIT 1');
                    $stmt->execute([$vehicule_immatriculation]);
                    $existing_vehicle = $stmt->fetch();
                    
                    if ($existing_vehicle) {
                        $vehicle_id = $existing_vehicle['id'];
                    }
                } elseif (!empty($vehicule_vin)) {
                    $stmt = $pdo->prepare('SELECT id FROM vehicles WHERE vin = ? LIMIT 1');
                    $stmt->execute([$vehicule_vin]);
                    $existing_vehicle = $stmt->fetch();
                    
                    if ($existing_vehicle) {
                        $vehicle_id = $existing_vehicle['id'];
                    }
                }
                
                // Si aucun véhicule existant, créer un nouveau
                if ($vehicle_id === null) {
                    $stmt = $pdo->prepare('
                        INSERT INTO vehicles (client_id, plate, vin, make, model, year, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW())
                    ');
                    $stmt->execute([
                        $client_id,
                        $vehicule_immatriculation ?: null,
                        $vehicule_vin ?: null,
                        $vehicule_marque ?: null,
                        $vehicule_modele ?: null,
                        $vehicule_annee ?: null
                    ]);
                    $vehicle_id = $pdo->lastInsertId();
                }
            }
            
            // 3. Créer la reprogrammation avec les IDs liés
            $stmt = $pdo->prepare('
                INSERT INTO reprogrammations (
                    client_id, vehicle_id,
                    client_nom, client_prenom, client_telephone, client_adresse,
                    vehicule_marque, vehicule_modele, vehicule_annee, vehicule_immatriculation, vehicule_vin,
                    vehicule_type_moteur, vehicule_puissance_origine, vehicule_couple_origine,
                    type_intervention, type_intervention_autre,
                    puissance_apres, couple_apres, gains_puissance, gains_couple,
                    methode, outil_utilise, fichier_origine, fichier_modifie,
                    observations, essai_routier, essai_banc, amount_paid
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            
            $stmt->execute([
                $client_id, $vehicle_id,
                $client_nom, $client_prenom, $client_telephone, $client_adresse,
                $vehicule_marque, $vehicule_modele, $vehicule_annee ?: null, $vehicule_immatriculation, $vehicule_vin,
                $vehicule_type_moteur, $vehicule_puissance_origine, $vehicule_couple_origine,
                $type_intervention, $type_intervention_autre,
                $puissance_apres, $couple_apres, $gains_puissance, $gains_couple,
                $methode, $outil_utilise, $fichier_origine, $fichier_modifie,
                $observations, $essai_routier ? 1 : 0, $essai_banc ? 1 : 0, $amount_val
            ]);
            
            $new_id = $pdo->lastInsertId();
            $pdo->commit();
            
            redirectTo('reprogrammations/list.php?success=1');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mb-0"><i class="bi bi-cpu"></i> Nouvelle Reprogrammation</h2>
  <a class="btn btn-outline-secondary" href="<?=h(BASE_URL . 'reprogrammations/list.php')?>">
    <i class="bi bi-arrow-left"></i> Retour à la liste
  </a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle"></i>
    <?php foreach ($errors as $e) echo '<div>' . h($e) . '</div>'; ?>
  </div>
<?php endif; ?>

<form method="post" class="needs-validation" novalidate>
  
  <!-- Section Client -->
  <div class="card mb-4">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0"><i class="bi bi-person"></i> Informations Client</h5>
    </div>
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label">Rechercher un client existant (optionnel)</label>
        <div class="input-group mb-2">
          <input type="text" id="client-search" class="form-control" placeholder="Tapez le nom, téléphone ou email..." autocomplete="off">
          <button type="button" class="btn btn-success" onclick="openQuickClientModal()" title="Ajouter un client rapide">
            <i class="bi bi-plus-circle"></i>
          </button>
        </div>
        <div id="client-search-results" class="list-group mb-2" style="display: none; max-height: 200px; overflow-y: auto;"></div>
        <input type="hidden" id="client_id" name="client_id" value="<?=h($client_id ?? '')?>">
        <div id="client-selected-info" class="alert alert-info" style="<?= $client_id ? '' : 'display: none;' ?>">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <strong><i class="bi bi-person-check"></i> Client sélectionné:</strong>
              <span id="client-display-name"><?= $client_id ? h($client_nom) : '' ?></span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearClientSelection()">
              <i class="bi bi-x"></i> Désélectionner
            </button>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Nom</label>
          <input type="text" name="client_nom" id="client_nom" class="form-control" value="<?=h($client_nom)?>" placeholder="Nom du client">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Prénom</label>
          <input type="text" name="client_prenom" id="client_prenom" class="form-control" value="<?=h($client_prenom)?>" placeholder="Prénom">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Téléphone</label>
          <input type="tel" name="client_telephone" id="client_telephone" class="form-control" value="<?=h($client_telephone)?>" placeholder="Numéro de téléphone">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Adresse</label>
          <input type="text" name="client_adresse" id="client_adresse" class="form-control" value="<?=h($client_adresse)?>" placeholder="Adresse">
        </div>
      </div>
    </div>
  </div>

  <!-- Section Véhicule -->
  <div class="card mb-4">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0"><i class="bi bi-car-front"></i> Informations Véhicule</h5>
    </div>
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label">Rechercher un véhicule existant (optionnel)</label>
        <div class="input-group mb-2">
          <input type="text" id="vehicle-search" class="form-control" placeholder="Tapez l'immatriculation, VIN, marque ou modèle..." autocomplete="off">
          <button type="button" class="btn btn-success" onclick="openQuickVehicleModal()" title="Ajouter un véhicule rapide">
            <i class="bi bi-plus-circle"></i>
          </button>
        </div>
        <div id="vehicle-search-results" class="list-group mb-2" style="display: none; max-height: 200px; overflow-y: auto;"></div>
        <input type="hidden" id="vehicle_id" name="vehicle_id" value="<?=h($vehicle_id ?? '')?>">
        <div id="vehicle-selected-info" class="alert alert-success" style="<?= $vehicle_id ? '' : 'display: none;' ?>">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <strong><i class="bi bi-car-front-fill"></i> Véhicule sélectionné:</strong>
              <span id="vehicle-display-name"><?= $vehicle_id ? h("$vehicule_immatriculation - $vehicule_marque $vehicule_modele") : '' ?></span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearVehicleSelection()">
              <i class="bi bi-x"></i> Désélectionner
            </button>
          </div>
        </div>
      </div>
      
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Marque</label>
          <input type="text" name="vehicule_marque" id="vehicule_marque" class="form-control" value="<?=h($vehicule_marque)?>" placeholder="Marque du véhicule">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Modèle</label>
          <input type="text" name="vehicule_modele" id="vehicule_modele" class="form-control" value="<?=h($vehicule_modele)?>" placeholder="Modèle">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Année</label>
          <input type="text" name="vehicule_annee" id="vehicule_annee" class="form-control" value="<?=h($vehicule_annee)?>" placeholder="Année">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Immatriculation</label>
          <input type="text" name="vehicule_immatriculation" id="vehicule_immatriculation" class="form-control" value="<?=h($vehicule_immatriculation)?>" placeholder="Numéro de plaque">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">VIN (Numéro de châssis)</label>
          <input type="text" name="vehicule_vin" id="vehicule_vin" class="form-control" value="<?=h($vehicule_vin)?>" placeholder="VIN">
        </div>
      </div>
      
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Type moteur</label>
          <input type="text" name="vehicule_type_moteur" id="vehicule_type_moteur" class="form-control" value="<?=h($vehicule_type_moteur)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Puissance origine</label>
          <input type="text" name="vehicule_puissance_origine" id="vehicule_puissance_origine" class="form-control" value="<?=h($vehicule_puissance_origine)?>" placeholder="Non mentionnée">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Couple origine</label>
          <input type="text" name="vehicule_couple_origine" id="vehicule_couple_origine" class="form-control" value="<?=h($vehicule_couple_origine)?>" placeholder="Non mentionné">
        </div>
      </div>
    </div>
  </div>

  <!-- Section Type d'Intervention -->
  <div class="card mb-4">
    <div class="card-header bg-warning">
      <h5 class="mb-0"><i class="bi bi-tools"></i> Type d'Intervention</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Type</label>
          <select name="type_intervention" id="type_intervention" class="form-select">
            <option value="">-- Sélectionner --</option>
            <option value="stage1" <?= $type_intervention === 'stage1' ? 'selected' : '' ?>>Stage 1</option>
            <option value="stage2" <?= $type_intervention === 'stage2' ? 'selected' : '' ?>>Stage 2</option>
            <option value="stage3" <?= $type_intervention === 'stage3' ? 'selected' : '' ?>>Stage 3</option>
            <option value="egr_off" <?= $type_intervention === 'egr_off' ? 'selected' : '' ?>>EGR OFF</option>
            <option value="fap_off" <?= $type_intervention === 'fap_off' ? 'selected' : '' ?>>FAP OFF / DPF OFF</option>
            <option value="dtc_off" <?= $type_intervention === 'dtc_off' ? 'selected' : '' ?>>DTC OFF</option>
            <option value="e85" <?= $type_intervention === 'e85' ? 'selected' : '' ?>>Conversion E85</option>
            <option value="adblue_off" <?= $type_intervention === 'adblue_off' ? 'selected' : '' ?>>AdBlue OFF</option>
            <option value="immo_off" <?= $type_intervention === 'immo_off' ? 'selected' : '' ?>>IMMO OFF</option>
            <option value="autre" <?= $type_intervention === 'autre' ? 'selected' : '' ?>>Autre</option>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Précisions (si Autre)</label>
          <input type="text" name="type_intervention_autre" id="type_intervention_autre" class="form-control" value="<?=h($type_intervention_autre)?>" placeholder="Décrivez le type d'intervention">
        </div>
      </div>
    </div>
  </div>

  <!-- Section Résultats -->
  <div class="card mb-4">
    <div class="card-header bg-info text-white">
      <h5 class="mb-0"><i class="bi bi-graph-up"></i> Résultats de la Reprogrammation</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-3 mb-3">
          <label class="form-label">Puissance après</label>
          <input type="text" name="puissance_apres" class="form-control" value="<?=h($puissance_apres)?>" placeholder="Non mentionnée">
        </div>
        <div class="col-md-3 mb-3">
          <label class="form-label">Couple après</label>
          <input type="text" name="couple_apres" class="form-control" value="<?=h($couple_apres)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-3 mb-3">
          <label class="form-label">Gain puissance</label>
          <input type="text" name="gains_puissance" class="form-control" value="<?=h($gains_puissance)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-3 mb-3">
          <label class="form-label">Gain couple</label>
          <input type="text" name="gains_couple" class="form-control" value="<?=h($gains_couple)?>" placeholder="Non mentionné">
        </div>
      </div>
    </div>
  </div>

  <!-- Section Méthode et Outils -->
  <div class="card mb-4">
    <div class="card-header bg-secondary text-white">
      <h5 class="mb-0"><i class="bi bi-wrench"></i> Méthode et Outils</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Méthode de lecture/écriture</label>
          <select name="methode" class="form-select">
            <option value="">-- Non précisé --</option>
            <option value="obd" <?= $methode === 'obd' ? 'selected' : '' ?>>OBD</option>
            <option value="bdm" <?= $methode === 'bdm' ? 'selected' : '' ?>>BDM</option>
            <option value="boot" <?= $methode === 'boot' ? 'selected' : '' ?>>BOOT</option>
            <option value="bench" <?= $methode === 'bench' ? 'selected' : '' ?>>BENCH</option>
            <option value="autre" <?= $methode === 'autre' ? 'selected' : '' ?>>Autre</option>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Outil utilisé</label>
          <input type="text" name="outil_utilise" class="form-control" value="<?=h($outil_utilise)?>" placeholder="Non mentionné">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Fichier origine</label>
          <input type="text" name="fichier_origine" class="form-control" value="<?=h($fichier_origine)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Fichier modifié</label>
          <input type="text" name="fichier_modifie" class="form-control" value="<?=h($fichier_modifie)?>" placeholder="Non mentionné">
        </div>
      </div>
    </div>
  </div>

  <!-- Section Observations -->
  <div class="card mb-4">
    <div class="card-header bg-dark text-white">
      <h5 class="mb-0"><i class="bi bi-file-text"></i> Observations et Tests</h5>
    </div>
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label">Observations / Notes</label>
        <textarea name="observations" class="form-control" rows="4" placeholder="Non mentionnées"><?=h($observations)?></textarea>
      </div>
      <div class="row">
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="essai_routier" id="essai_routier" <?= $essai_routier ? 'checked' : '' ?>>
            <label class="form-check-label" for="essai_routier">
              <i class="bi bi-road"></i> Essai routier effectué
            </label>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="essai_banc" id="essai_banc" <?= $essai_banc ? 'checked' : '' ?>>
            <label class="form-check-label" for="essai_banc">
              <i class="bi bi-speedometer2"></i> Passage au banc effectué
            </label>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Section Prix -->
  <div class="card mb-4">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0"><i class="bi bi-cash"></i> Prix</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-4">
          <label class="form-label">Montant payé (DA)</label>
          <input type="text" name="amount_paid" class="form-control" value="<?=h($amount_paid)?>" placeholder="Non mentionné">
          <small class="text-muted">Utilisez virgule ou point pour les décimales</small>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-save"></i> Enregistrer
    </button>
    <a href="<?=h(BASE_URL . 'reprogrammations/list.php')?>" class="btn btn-secondary">
      <i class="bi bi-x-circle"></i> Annuler
    </a>
  </div>
</form>

<script>
// Recherche autocomplete de clients
let clientSearchTimeout;
const clientSearchInput = document.getElementById('client-search');
const clientSearchResults = document.getElementById('client-search-results');

if (clientSearchInput) {
  clientSearchInput.addEventListener('input', function() {
    clearTimeout(clientSearchTimeout);
    const query = this.value.trim();
    
    if (query.length < 2) {
      clientSearchResults.style.display = 'none';
      return;
    }
    
    clientSearchTimeout = setTimeout(() => {
      const url = `<?=BASE_URL?>ajax_search_clients.php?q=${encodeURIComponent(query)}`;
      console.log('Recherche client:', url);
      
      fetch(url)
        .then(r => {
          if (!r.ok) {
            throw new Error(`HTTP ${r.status}: ${r.statusText}`);
          }
          return r.json();
        })
        .then(clients => {
          console.log('Résultats clients:', clients);
          if (clients.error) {
            clientSearchResults.innerHTML = `<div class="list-group-item list-group-item-danger">${escapeHtml(clients.error)}</div>`;
            clientSearchResults.style.display = 'block';
            return;
          }
          if (clients.length > 0) {
            clientSearchResults.innerHTML = clients.map(c => `
              <button type="button" class="list-group-item list-group-item-action" onclick="selectClient(${c.id}, '${escapeHtml(c.name)}', '${escapeHtml(c.phone || '')}', '${escapeHtml(c.address || '')}')">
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
              </button>
            `).join('');
            clientSearchResults.style.display = 'block';
          } else {
            clientSearchResults.innerHTML = '<div class="list-group-item">Aucun client trouvé</div>';
            clientSearchResults.style.display = 'block';
          }
        })
        .catch(error => {
          console.error('Erreur recherche client:', error);
          clientSearchResults.innerHTML = `<div class="list-group-item list-group-item-danger">Erreur: ${escapeHtml(error.message)}</div>`;
          clientSearchResults.style.display = 'block';
        });
    }, 300);
  });
}

function selectClient(id, name, phone, address) {
  document.getElementById('client_id').value = id;
  document.getElementById('client_nom').value = name;
  document.getElementById('client_prenom').value = '';
  document.getElementById('client_telephone').value = phone;
  document.getElementById('client_adresse').value = address;
  document.getElementById('client-display-name').textContent = name;
  document.getElementById('client-selected-info').style.display = 'block';
  clientSearchResults.style.display = 'none';
  clientSearchInput.value = '';
  
  // Charger les véhicules du client
  loadClientVehicles(id);
}

function clearClientSelection() {
  document.getElementById('client_id').value = '';
  document.getElementById('client-selected-info').style.display = 'none';
  clearVehicleSelection();
}

// Recherche autocomplete de véhicules
let vehicleSearchTimeout;
const vehicleSearchInput = document.getElementById('vehicle-search');
const vehicleSearchResults = document.getElementById('vehicle-search-results');

if (vehicleSearchInput) {
  vehicleSearchInput.addEventListener('input', function() {
    clearTimeout(vehicleSearchTimeout);
    const query = this.value.trim();
    const clientId = document.getElementById('client_id').value;
    
    if (query.length < 2 && !clientId) {
      vehicleSearchResults.style.display = 'none';
      return;
    }
    
    vehicleSearchTimeout = setTimeout(() => {
      let url = `<?=BASE_URL?>ajax_search_vehicles.php?q=${encodeURIComponent(query)}`;
      if (clientId) url += `&client_id=${clientId}`;
      console.log('Recherche véhicule:', url);
      
      fetch(url)
        .then(r => {
          if (!r.ok) {
            throw new Error(`HTTP ${r.status}: ${r.statusText}`);
          }
          return r.json();
        })
        .then(vehicles => {
          console.log('Résultats véhicules:', vehicles);
          if (vehicles.error) {
            vehicleSearchResults.innerHTML = `<div class="list-group-item list-group-item-danger">${escapeHtml(vehicles.error)}</div>`;
            vehicleSearchResults.style.display = 'block';
            return;
          }
          if (vehicles.length > 0) {
            vehicleSearchResults.innerHTML = vehicles.map(v => `
              <button type="button" class="list-group-item list-group-item-action" onclick='selectVehicle(${JSON.stringify(v)})'>
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <strong>${escapeHtml(v.plate || 'Sans immatriculation')}</strong> - ${escapeHtml(v.make || '')} ${escapeHtml(v.model || '')}
                    ${v.vin ? `<br><small class="text-muted">VIN: ${escapeHtml(v.vin)}</small>` : ''}
                    ${v.client_name ? `<br><small class="text-muted"><i class="bi bi-person"></i> ${escapeHtml(v.client_name)}</small>` : ''}
                  </div>
                  <div>
                    ${v.total_interventions > 0 ? `<span class="badge bg-info">${v.total_interventions} intervention(s)</span>` : ''}
                  </div>
                </div>
              </button>
            `).join('');
            vehicleSearchResults.style.display = 'block';
          } else {
            vehicleSearchResults.innerHTML = '<div class="list-group-item">Aucun véhicule trouvé</div>';
            vehicleSearchResults.style.display = 'block';
          }
        })
        .catch(error => {
          console.error('Erreur recherche véhicule:', error);
          vehicleSearchResults.innerHTML = `<div class="list-group-item list-group-item-danger">Erreur: ${escapeHtml(error.message)}</div>`;
          vehicleSearchResults.style.display = 'block';
        });
    }, 300);
  });
}

function selectVehicle(vehicle) {
  document.getElementById('vehicle_id').value = vehicle.id;
  document.getElementById('vehicule_marque').value = vehicle.make || '';
  document.getElementById('vehicule_modele').value = vehicle.model || '';
  document.getElementById('vehicule_annee').value = vehicle.year || '';
  document.getElementById('vehicule_immatriculation').value = vehicle.plate || '';
  document.getElementById('vehicule_vin').value = vehicle.vin || '';
  
  const displayName = `${vehicle.plate || 'Sans immatriculation'} - ${vehicle.make || ''} ${vehicle.model || ''}`;
  document.getElementById('vehicle-display-name').textContent = displayName;
  document.getElementById('vehicle-selected-info').style.display = 'block';
  vehicleSearchResults.style.display = 'none';
  vehicleSearchInput.value = '';
  
  // Si le véhicule a un client et qu'aucun client n'est sélectionné, proposer de le sélectionner
  if (vehicle.client_id && !document.getElementById('client_id').value && vehicle.client_name) {
    if (confirm(`Voulez-vous également sélectionner le propriétaire du véhicule: ${vehicle.client_name}?`)) {
      selectClient(vehicle.client_id, vehicle.client_name, vehicle.client_phone || '', vehicle.client_address || '');
    }
  }
}

function clearVehicleSelection() {
  document.getElementById('vehicle_id').value = '';
  document.getElementById('vehicle-selected-info').style.display = 'none';
}

function loadClientVehicles(clientId) {
  if (!clientId) return;
  
  fetch(`<?=BASE_URL?>ajax_search_vehicles.php?client_id=${clientId}`)
    .then(r => r.json())
    .then(vehicles => {
      if (vehicles.length > 0) {
        vehicleSearchResults.innerHTML = `
          <div class="list-group-item list-group-item-info">
            <strong><i class="bi bi-info-circle"></i> Véhicules de ce client:</strong>
          </div>
        ` + vehicles.map(v => `
          <button type="button" class="list-group-item list-group-item-action" onclick='selectVehicle(${JSON.stringify(v)})'>
            <strong>${escapeHtml(v.plate || 'Sans immatriculation')}</strong> - ${escapeHtml(v.make || '')} ${escapeHtml(v.model || '')}
            ${v.vin ? `<br><small class="text-muted">VIN: ${escapeHtml(v.vin)}</small>` : ''}
          </button>
        `).join('');
        vehicleSearchResults.style.display = 'block';
      }
    });
}

function escapeHtml(text) {
  const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
  return text ? String(text).replace(/[&<>"']/g, m => map[m]) : '';
}

// Afficher le champ "Autre" uniquement si nécessaire
document.getElementById('type_intervention').addEventListener('change', function() {
  const autre = document.getElementById('type_intervention_autre');
  if (this.value === 'autre') {
    autre.required = true;
    autre.parentElement.classList.add('d-block');
  } else {
    autre.required = false;
  }
});

// Modal et fonctions pour création rapide de client
function openQuickClientModal() {
  const modal = document.createElement('div');
  modal.className = 'modal fade';
  modal.innerHTML = `
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="bi bi-person"></i> Ajouter un client rapide</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="quick-client-error" class="alert alert-danger" style="display:none;"></div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Nom *</label>
              <input type="text" id="quick-client-name" class="form-control" placeholder="Nom du client" autofocus>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Prénom</label>
              <input type="text" id="quick-client-firstname" class="form-control" placeholder="Prénom">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Téléphone</label>
            <input type="tel" id="quick-client-phone" class="form-control" placeholder="Ex: 0555123456">
          </div>
          <div class="mb-3">
            <label class="form-label">Adresse</label>
            <input type="text" id="quick-client-address" class="form-control" placeholder="Adresse complète">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-success" onclick="saveQuickClient()">
            <i class="bi bi-check-circle"></i> Créer
          </button>
        </div>
      </div>
    </div>
  `;
  document.body.appendChild(modal);
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
  modal.addEventListener('hidden.bs.modal', () => modal.remove());
}

function saveQuickClient() {
  const name = document.getElementById('quick-client-name').value.trim();
  const firstname = document.getElementById('quick-client-firstname').value.trim();
  const phone = document.getElementById('quick-client-phone').value.trim();
  const address = document.getElementById('quick-client-address').value.trim();
  const errorDiv = document.getElementById('quick-client-error');
  
  if (!name) {
    errorDiv.textContent = 'Le nom est requis';
    errorDiv.style.display = 'block';
    return;
  }
  
  const formData = new URLSearchParams();
  const fullName = firstname ? `${name} ${firstname}` : name;
  formData.append('name', fullName);
  formData.append('phone', phone);
  formData.append('address', address);
  
  fetch(`${BASE_URL}clients/ajax_quick_create.php`, {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      selectClient(data.id, data.name, phone, address);
      bootstrap.Modal.getInstance(document.querySelector('.modal.show')).hide();
    } else {
      errorDiv.textContent = data.error;
      errorDiv.style.display = 'block';
    }
  });
}

// Modal et fonctions pour création rapide de véhicule
function openQuickVehicleModal() {
  const modal = document.createElement('div');
  modal.className = 'modal fade';
  modal.innerHTML = `
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title"><i class="bi bi-car-front"></i> Ajouter un véhicule rapide</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="quick-vehicle-error" class="alert alert-danger" style="display:none;"></div>
          <div class="mb-3">
            <label class="form-label">Client (optionnel)</label>
            <select id="quick-vehicle-client" class="form-select">
              <option value="">-- Non mentionné --</option>
            </select>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Immatriculation</label>
              <input type="text" id="quick-vehicle-plate" class="form-control" placeholder="Ex: 123456-16">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">VIN</label>
              <input type="text" id="quick-vehicle-vin" class="form-control" placeholder="Numéro châssis">
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Marque</label>
              <input type="text" id="quick-vehicle-make" class="form-control" placeholder="Ex: Renault">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Modèle</label>
              <input type="text" id="quick-vehicle-model" class="form-control" placeholder="Ex: Clio">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Année</label>
              <input type="text" id="quick-vehicle-year" class="form-control" placeholder="Ex: 2020">
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Type moteur</label>
              <input type="text" id="quick-vehicle-engine-type" class="form-control" placeholder="Ex: 2.0 TDI">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Puissance origine</label>
              <input type="text" id="quick-vehicle-power" class="form-control" placeholder="Ex: 150 ch">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Couple origine</label>
              <input type="text" id="quick-vehicle-torque" class="form-control" placeholder="Ex: 320 Nm">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-success" onclick="saveQuickVehicle()">
            <i class="bi bi-check-circle"></i> Créer
          </button>
        </div>
      </div>
    </div>
  `;
  document.body.appendChild(modal);
  
  // Pre-select current client if any
  const currentClientId = document.getElementById('client_id').value;
  if (currentClientId) {
    modal.querySelector('#quick-vehicle-client').innerHTML += `<option value="${currentClientId}" selected>Client actuel</option>`;
  }
  
  const bsModal = new bootstrap.Modal(modal);
  bsModal.show();
  modal.addEventListener('hidden.bs.modal', () => modal.remove());
}

function saveQuickVehicle() {
  const client_id = document.getElementById('quick-vehicle-client').value;
  const plate = document.getElementById('quick-vehicle-plate').value.trim();
  const vin = document.getElementById('quick-vehicle-vin').value.trim();
  const make = document.getElementById('quick-vehicle-make').value.trim();
  const model = document.getElementById('quick-vehicle-model').value.trim();
  const year = document.getElementById('quick-vehicle-year').value.trim();
  const engineType = document.getElementById('quick-vehicle-engine-type').value.trim();
  const power = document.getElementById('quick-vehicle-power').value.trim();
  const torque = document.getElementById('quick-vehicle-torque').value.trim();
  const errorDiv = document.getElementById('quick-vehicle-error');
  
  if (!plate && !vin && !make) {
    errorDiv.textContent = 'Au moins un champ (plaque, VIN ou marque) est requis';
    errorDiv.style.display = 'block';
    return;
  }
  
  const formData = new URLSearchParams();
  if (client_id) formData.append('client_id', client_id);
  formData.append('plate', plate);
  formData.append('vin', vin);
  formData.append('make', make);
  formData.append('model', model);
  formData.append('year', year);
  
  fetch(`${BASE_URL}vehicles/ajax_quick_create.php`, {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      // Create vehicle object for selectVehicle function
      const vehicle = {
        id: data.id,
        plate: plate,
        vin: vin,
        make: make,
        model: model,
        year: year,
        client_id: client_id || null
      };
      selectVehicle(vehicle);
      
      // Fill reprogrammation-specific fields
      if (engineType) document.getElementById('vehicule_type_moteur').value = engineType;
      if (power) document.getElementById('vehicule_puissance_origine').value = power;
      if (torque) document.getElementById('vehicule_couple_origine').value = torque;
      
      bootstrap.Modal.getInstance(document.querySelector('.modal.show')).hide();
    } else {
      errorDiv.textContent = data.error;
      errorDiv.style.display = 'block';
    }
  });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
