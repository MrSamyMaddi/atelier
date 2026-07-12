<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    redirectTo('reprogrammations/list.php');
}

$stmt = $pdo->prepare('SELECT * FROM reprogrammations WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$reprog = $stmt->fetch();

if (!$reprog) {
    redirectTo('reprogrammations/list.php');
}

$errors = [];

// Initialiser les variables avec les valeurs existantes
$client_nom = $reprog['client_nom'];
$client_prenom = $reprog['client_prenom'];
$client_telephone = $reprog['client_telephone'];
$client_adresse = $reprog['client_adresse'];
$vehicule_marque = $reprog['vehicule_marque'];
$vehicule_modele = $reprog['vehicule_modele'];
$vehicule_annee = $reprog['vehicule_annee'];
$vehicule_immatriculation = $reprog['vehicule_immatriculation'];
$vehicule_vin = $reprog['vehicule_vin'];
$vehicule_type_moteur = $reprog['vehicule_type_moteur'];
$vehicule_puissance_origine = $reprog['vehicule_puissance_origine'];
$vehicule_couple_origine = $reprog['vehicule_couple_origine'];
$type_intervention = $reprog['type_intervention'];
$type_intervention_autre = $reprog['type_intervention_autre'];
$puissance_apres = $reprog['puissance_apres'];
$couple_apres = $reprog['couple_apres'];
$gains_puissance = $reprog['gains_puissance'];
$gains_couple = $reprog['gains_couple'];
$methode = $reprog['methode'];
$outil_utilise = $reprog['outil_utilise'];
$fichier_origine = $reprog['fichier_origine'];
$fichier_modifie = $reprog['fichier_modifie'];
$observations = $reprog['observations'];
$essai_routier = $reprog['essai_routier'];
$essai_banc = $reprog['essai_banc'];
$amount_paid = number_format((float)$reprog['amount_paid'], 2, ',', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer les données du formulaire
    $client_nom = trim($_POST['client_nom'] ?? '');
    $client_prenom = trim($_POST['client_prenom'] ?? '');
    $client_telephone = trim($_POST['client_telephone'] ?? '');
    $client_adresse = trim($_POST['client_adresse'] ?? '');
    
    $vehicule_marque = trim($_POST['vehicule_marque'] ?? '');
    $vehicule_modele = trim($_POST['vehicule_modele'] ?? '');
    $vehicule_annee = trim($_POST['vehicule_annee'] ?? '');
    $vehicule_immatriculation = trim($_POST['vehicule_immatriculation'] ?? '');
    $vehicule_vin = trim($_POST['vehicule_vin'] ?? '');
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
    if (empty($type_intervention)) {
        $errors[] = 'Le type d\'intervention est requis.';
    }
    
    if ($type_intervention === 'autre' && empty($type_intervention_autre)) {
        $errors[] = 'Veuillez préciser le type d\'intervention.';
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
            $stmt = $pdo->prepare('
                UPDATE reprogrammations SET
                    client_nom = ?, client_prenom = ?, client_telephone = ?, client_adresse = ?,
                    vehicule_marque = ?, vehicule_modele = ?, vehicule_annee = ?, vehicule_immatriculation = ?, vehicule_vin = ?,
                    vehicule_type_moteur = ?, vehicule_puissance_origine = ?, vehicule_couple_origine = ?,
                    type_intervention = ?, type_intervention_autre = ?,
                    puissance_apres = ?, couple_apres = ?, gains_puissance = ?, gains_couple = ?,
                    methode = ?, outil_utilise = ?, fichier_origine = ?, fichier_modifie = ?,
                    observations = ?, essai_routier = ?, essai_banc = ?, amount_paid = ?
                WHERE id = ?
            ');
            
            $stmt->execute([
                $client_nom, $client_prenom, $client_telephone, $client_adresse,
                $vehicule_marque, $vehicule_modele, $vehicule_annee ?: null, $vehicule_immatriculation, $vehicule_vin,
                $vehicule_type_moteur, $vehicule_puissance_origine, $vehicule_couple_origine,
                $type_intervention, $type_intervention_autre,
                $puissance_apres, $couple_apres, $gains_puissance, $gains_couple,
                $methode, $outil_utilise, $fichier_origine, $fichier_modifie,
                $observations, $essai_routier ? 1 : 0, $essai_banc ? 1 : 0, $amount_val,
                $id
            ]);
            
            redirectTo('reprogrammations/detail.php?id=' . $id . '&updated=1');
        } catch (PDOException $e) {
            $errors[] = 'Erreur lors de la mise à jour : ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h2 class="mb-0"><i class="bi bi-pencil"></i> Modifier Reprogrammation #<?=h($id)?></h2>
  <div>
    <a class="btn btn-outline-info" href="<?=h(BASE_URL . 'reprogrammations/detail.php?id=' . $id)?>">
      <i class="bi bi-eye"></i> Voir détails
    </a>
    <a class="btn btn-outline-secondary" href="<?=h(BASE_URL . 'reprogrammations/list.php')?>">
      <i class="bi bi-arrow-left"></i> Retour à la liste
    </a>
  </div>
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
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Nom</label>
          <input type="text" name="client_nom" class="form-control" value="<?=h($client_nom)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Prénom</label>
          <input type="text" name="client_prenom" class="form-control" value="<?=h($client_prenom)?>" placeholder="Non mentionné">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Téléphone</label>
          <input type="text" name="client_telephone" class="form-control" value="<?=h($client_telephone)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Adresse</label>
          <input type="text" name="client_adresse" class="form-control" value="<?=h($client_adresse)?>" placeholder="Non mentionnée">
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
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Marque</label>
          <input type="text" name="vehicule_marque" class="form-control" value="<?=h($vehicule_marque)?>" placeholder="Non mentionnée">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Modèle</label>
          <input type="text" name="vehicule_modele" class="form-control" value="<?=h($vehicule_modele)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Année</label>
          <input type="text" name="vehicule_annee" class="form-control" value="<?=h($vehicule_annee)?>" placeholder="Non mentionnée">
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Immatriculation</label>
          <input type="text" name="vehicule_immatriculation" class="form-control" value="<?=h($vehicule_immatriculation)?>" placeholder="Non mentionnée">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">VIN</label>
          <input type="text" name="vehicule_vin" class="form-control" value="<?=h($vehicule_vin)?>" placeholder="Non mentionné">
        </div>
      </div>
      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="form-label">Type moteur</label>
          <input type="text" name="vehicule_type_moteur" class="form-control" value="<?=h($vehicule_type_moteur)?>" placeholder="Non mentionné">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Puissance origine</label>
          <input type="text" name="vehicule_puissance_origine" class="form-control" value="<?=h($vehicule_puissance_origine)?>" placeholder="Non mentionnée">
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Couple origine</label>
          <input type="text" name="vehicule_couple_origine" class="form-control" value="<?=h($vehicule_couple_origine)?>" placeholder="Non mentionné">
        </div>
      </div>
    </div>
  </div>

  <!-- Section Type d'Intervention -->
  <div class="card mb-4">
    <div class="card-header bg-warning">
      <h5 class="mb-0"><i class="bi bi-tools"></i> Type d'Intervention <span class="text-danger">*</span></h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Type <span class="text-danger">*</span></label>
          <select name="type_intervention" id="type_intervention" class="form-select" required>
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
      <i class="bi bi-save"></i> Enregistrer les modifications
    </button>
    <a href="<?=h(BASE_URL . 'reprogrammations/detail.php?id=' . $id)?>" class="btn btn-secondary">
      <i class="bi bi-x-circle"></i> Annuler
    </a>
  </div>
</form>

<script>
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
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
