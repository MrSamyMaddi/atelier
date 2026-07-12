<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$errors = [];
$success = false;

// Génère un message explicatif automatiquement selon les relevés et méthodes
function generate_explanatory_message($data) {
    // helper pour parser les km en entier
    $p = function($s) {
        $s = trim((string)$s);
        if ($s === '') return null;
        $digits = preg_replace('/[^0-9]/', '', $s);
        if ($digits === '') return null;
        return intval($digits);
    };

    $km_comp = $p($data['km_compteur'] ?? null);
    $km_obd = $p($data['km_obd'] ?? null);
    $km_calc = $p($data['km_calculateur_moteur'] ?? null);
    $km_abs = $p($data['km_abs_bcm'] ?? null);

    $methodsArr = $data['methodes'] ?? [];
    $methods = [];
    foreach ($methodsArr as $k => $v) {
        if ($v) {
            if ($k === 'autre' && is_string($v) && $v !== '') $methods[] = $v;
            else $methods[] = ucfirst($k);
        }
    }
    $methodsStr = $methods ? implode(', ', $methods) : 'méthodes non précisées';

    $result = $data['resultat'] ?? '';

    // build base info
    $parts = [];
    if ($km_comp !== null) $parts[] = 'compteur: ' . number_format($km_comp,0,',',' ');
    if ($km_obd !== null) $parts[] = 'OBD: ' . number_format($km_obd,0,',',' ');
    if ($km_calc !== null) $parts[] = 'calculateur moteur: ' . number_format($km_calc,0,',',' ');
    if ($km_abs !== null) $parts[] = 'ABS/BCM: ' . number_format($km_abs,0,',',' ');
    $readings = $parts ? '(' . implode(' | ', $parts) . ')' : '';

    // thresholds
    $THRESH = 1000; // km considered significant difference

    if ($result === 'coherent') {
        return "Après examen ({$methodsStr}), les relevés {$readings} sont compatibles entre eux. L'état d'usure observé est cohérent avec ces valeurs. Le kilométrage semble authentique.";
    }

    if ($result === 'non_coherent') {
        // check for large differences
        $values = array_filter([$km_comp, $km_obd, $km_calc, $km_abs], function($v){ return $v !== null; });
        if (count($values) < 2) {
            return "Des incohérences ont été signalées mais les données disponibles sont partielles {$readings}. Des vérifications complémentaires sont recommandées.";
        }
        $max = max($values);
        $min = min($values);
        $diff = $max - $min;
        if ($diff >= $THRESH) {
            return "Des écarts significatifs (≈ " . number_format($diff,0,',',' ') . " km) ont été constatés entre les différentes sources de kilométrage {$readings}. Cela peut indiquer une manipulation du compteur. Nous recommandons des vérifications approfondies et/ou l'intervention d'un expert.";
        }
        return "Des incohérences mineures ont été relevées entre les sources de kilométrage {$readings}, ce qui rend la fiabilité du kilométrage incertaine. Des vérifications complémentaires sont recommandées.";
    }

    // impossible ou défaut
    return "Les informations disponibles ({$methodsStr}) sont insuffisantes ou contradictoires pour établir une conclusion fiable concernant le kilométrage. Des examens complémentaires sont recommandés.";
}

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
$km_compteur = '';
$km_obd = '';
$km_calculateur_moteur = '';
$km_abs_bcm = '';
$methode_obd = false;
$methode_calculateurs = false;
$methode_historique = false;
$methode_usure = false;
$methode_autre = false;
$methode_autre_texte = '';
$resultat = '';
$message_explicatif = '';
$prix = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer les IDs si sélectionnés
    $client_id = (isset($_POST['client_id']) && $_POST['client_id'] !== '') ? intval($_POST['client_id']) : null;
    $vehicle_id = (isset($_POST['vehicle_id']) && $_POST['vehicle_id'] !== '') ? intval($_POST['vehicle_id']) : null;
    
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
    
    $km_compteur = trim($_POST['km_compteur'] ?? '');
    $km_obd = trim($_POST['km_obd'] ?? '');
    $km_calculateur_moteur = trim($_POST['km_calculateur_moteur'] ?? '');
    $km_abs_bcm = trim($_POST['km_abs_bcm'] ?? '');
    
    $methode_obd = isset($_POST['methode_obd']);
    $methode_calculateurs = isset($_POST['methode_calculateurs']);
    $methode_historique = isset($_POST['methode_historique']);
    $methode_usure = isset($_POST['methode_usure']);
    $methode_autre = isset($_POST['methode_autre']);
    $methode_autre_texte = trim($_POST['methode_autre_texte'] ?? '');
    
    $resultat = trim($_POST['resultat'] ?? '');
    $message_explicatif = trim($_POST['message_explicatif'] ?? '');
    $prix_raw = trim($_POST['prix'] ?? '');
    $prix = $prix_raw;
    
    // Validation - seul le message explicatif est obligatoire
    // If message empty, try to generate it from the provided data
    if (empty($message_explicatif)) {
        $message_explicatif = generate_explanatory_message([
            'km_compteur' => $km_compteur,
            'km_obd' => $km_obd,
            'km_calculateur_moteur' => $km_calculateur_moteur,
            'km_abs_bcm' => $km_abs_bcm,
            'methodes' => [
                'obd' => $methode_obd,
                'calculateurs' => $methode_calculateurs,
                'historique' => $methode_historique,
                'usure' => $methode_usure,
                'autre' => $methode_autre ? $methode_autre_texte : ''
            ],
            'resultat' => $resultat
        ]);
    }

    if (empty($message_explicatif)) {
        $errors[] = 'Le message explicatif est obligatoire.';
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
            
            // Préparer les données pour JSON
            $data = [
                'client' => [
                    'nom' => $client_nom,
                    'prenom' => $client_prenom,
                    'telephone' => $client_telephone,
                    'adresse' => $client_adresse
                ],
                'vehicule' => [
                    'marque' => $vehicule_marque,
                    'modele' => $vehicule_modele,
                    'annee' => $vehicule_annee,
                    'immatriculation' => $vehicule_immatriculation,
                    'vin' => $vehicule_vin,
                    'type_moteur' => $vehicule_type_moteur
                ],
                'kilometrage' => [
                    'compteur' => $km_compteur,
                    'obd' => $km_obd,
                    'calculateur_moteur' => $km_calculateur_moteur,
                    'abs_bcm' => $km_abs_bcm
                ],
                'methodes' => [
                    'obd' => $methode_obd,
                    'calculateurs' => $methode_calculateurs,
                    'historique' => $methode_historique,
                    'usure' => $methode_usure,
                    'autre' => $methode_autre,
                    'autre_texte' => $methode_autre_texte
                ],
                'resultat' => $resultat,
                'message_explicatif' => $message_explicatif,
                'date_verification' => date('Y-m-d H:i:s')
                ];
        
            // Insérer ou mettre à jour dans la base de données
            // Ensure 'prix' column exists (best-effort)
            try {
                $pdo->exec("ALTER TABLE verifications_kilometrage ADD COLUMN IF NOT EXISTS prix DECIMAL(10,2) NULL");
            } catch (Exception $e) {
                // ignore
            }
            $params = [
                $client_nom, $client_prenom, $client_telephone, $client_adresse,
                $vehicule_marque, $vehicule_modele, $vehicule_annee, $vehicule_immatriculation, $vehicule_vin, $vehicule_type_moteur,
                $km_compteur, $km_obd, $km_calculateur_moteur, $km_abs_bcm,
                $methode_obd ? 1 : 0, $methode_calculateurs ? 1 : 0, $methode_historique ? 1 : 0, $methode_usure ? 1 : 0,
                $methode_autre ? 1 : 0, $methode_autre_texte,
                $resultat, $message_explicatif, isset($prix) && $prix !== '' ? str_replace(',', '.', $prix) : null, json_encode($data, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s')
            ];

            // check if update (verification_id passed via hidden input)
            $posted_id = isset($_POST['verification_id']) && $_POST['verification_id'] !== '' ? intval($_POST['verification_id']) : null;
            
            if ($posted_id) {
                $upd = $pdo->prepare('UPDATE verifications_kilometrage SET
                    client_id=?, vehicle_id=?,
                    client_nom=?, client_prenom=?, client_telephone=?, client_adresse=?,
                    vehicule_marque=?, vehicule_modele=?, vehicule_annee=?, vehicule_immatriculation=?, vehicule_vin=?, vehicule_type_moteur=?,
                    km_compteur=?, km_obd=?, km_calculateur_moteur=?, km_abs_bcm=?,
                    methode_obd=?, methode_calculateurs=?, methode_historique=?, methode_usure=?, methode_autre=?, methode_autre_texte=?,
                    resultat=?, message_explicatif=?, prix=?, data_json=?, created_at=?
                    WHERE id = ?');
                $upd->execute(array_merge([$client_id, $vehicle_id], $params, [$posted_id]));
                $verification_id = $posted_id;
                $success = true;
                // Synchroniser l'intervention liée (mettre à jour le total si existant, sinon créer une intervention liée)
                try {
                    // ensure interventions table has verification_id
                    $pdo->exec("ALTER TABLE interventions ADD COLUMN IF NOT EXISTS verification_id INT NULL");
                } catch (Exception $e) {
                    // ignore
                }
                try {
                    $pv = isset($prix) && $prix !== '' ? str_replace(',', '.', $prix) : null;
                    $intervention_total_val = is_numeric($pv) ? number_format((float)$pv, 2, '.', '') : null;
                    $desc = 'Vérification kilométrage' . ($resultat ? ' — Résultat: ' . $resultat : '');

                    $iStmt = $pdo->prepare('SELECT id FROM interventions WHERE verification_id = ? LIMIT 1');
                    $iStmt->execute([$verification_id]);
                    $iid = $iStmt->fetchColumn();
                    if ($iid) {
                        $u2 = $pdo->prepare('UPDATE interventions SET total = ?, description = ? WHERE id = ?');
                        $u2->execute([$intervention_total_val, $desc, $iid]);
                    } else {
                        // find or create category for verification
                        $category_id_for_verif = null;
                        try {
                            $catName = 'Vérification kilométrage';
                            $cstmt = $pdo->prepare('SELECT id FROM intervention_categories WHERE name = ? LIMIT 1');
                            $cstmt->execute([$catName]);
                            $category_id_for_verif = $cstmt->fetchColumn();
                            if (!$category_id_for_verif) {
                                $insCat = $pdo->prepare('INSERT INTO intervention_categories (name) VALUES (?)');
                                $insCat->execute([$catName]);
                                $category_id_for_verif = $pdo->lastInsertId();
                            }
                        } catch (Exception $ec) { $category_id_for_verif = null; }

                        $insI = $pdo->prepare('INSERT INTO interventions (vehicle_id, user_id, category_id, description, status, start_date, end_date, total, vehicle_plate, vehicle_vin, vehicle_client_name, verification_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $insI->execute([null, $_SESSION['user_id'] ?? null, $category_id_for_verif, $desc, 'completed', date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $intervention_total_val, $vehicule_immatriculation ?: null, $vehicule_vin ?: null, trim($client_nom . ' ' . $client_prenom) ?: null, $verification_id]);
                    }
                } catch (Exception $ie) {
                    // ignore
                }
            } else {
                $ins = $pdo->prepare('INSERT INTO verifications_kilometrage (client_id, vehicle_id, client_nom, client_prenom, client_telephone, client_adresse, vehicule_marque, vehicule_modele, vehicule_annee, vehicule_immatriculation, vehicule_vin, vehicule_type_moteur, km_compteur, km_obd, km_calculateur_moteur, km_abs_bcm, methode_obd, methode_calculateurs, methode_historique, methode_usure, methode_autre, methode_autre_texte, resultat, message_explicatif, prix, data_json, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute(array_merge([$client_id, $vehicle_id], $params));
                $verification_id = $pdo->lastInsertId();
                $success = true;
                // Create an intervention record for this verification (price not included in PDF)
                try {
                    $vehicle_plate = $vehicule_immatriculation ?: null;
                    $vehicle_vin = $vehicule_vin ?: null;
                    $vehicle_client_name = trim(($client_nom . ' ' . $client_prenom)) ?: null;
                    $intervention_total_val = null;
                    if (isset($prix) && $prix !== '') {
                        $pv = str_replace(',', '.', $prix);
                        if (is_numeric($pv)) $intervention_total_val = number_format((float)$pv, 2, '.', '');
                    }

                    $desc = 'Vérification kilométrage';
                    if ($resultat) $desc .= ' — Résultat: ' . $resultat;

                    // Find or create category "Vérification kilométrage"
                    $category_id_for_verif = null;
                    try {
                        $catName = 'Vérification kilométrage';
                        $cstmt = $pdo->prepare('SELECT id FROM intervention_categories WHERE name = ? LIMIT 1');
                        $cstmt->execute([$catName]);
                        $category_id_for_verif = $cstmt->fetchColumn();
                        if (!$category_id_for_verif) {
                            $insCat = $pdo->prepare('INSERT INTO intervention_categories (name) VALUES (?)');
                            $insCat->execute([$catName]);
                            $category_id_for_verif = $pdo->lastInsertId();
                        }
                    } catch (Exception $ec) {
                        $category_id_for_verif = null;
                    }

                    $istmt = $pdo->prepare('INSERT INTO interventions (vehicle_id, user_id, category_id, description, status, start_date, end_date, total, vehicle_plate, vehicle_vin, vehicle_client_name, verification_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $istmt->execute([
                        null,
                        $_SESSION['user_id'] ?? null,
                        $category_id_for_verif,
                        $desc,
                        'completed',
                        date('Y-m-d H:i:s'),
                        date('Y-m-d H:i:s'),
                        $intervention_total_val,
                        $vehicle_plate,
                        $vehicle_vin,
                        $vehicle_client_name,
                        $verification_id
                    ]);
                } catch (Exception $ie) {
                    // ignore intervention creation errors
                }
            }
            
            // Commit de la transaction
            $pdo->commit();
            
        } catch (PDOException $e) {
            // Rollback en cas d'erreur
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Table manquante ? créer puis réessayer insert
            if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), "no such table") !== false) {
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
                        prix DECIMAL(10,2) NULL,
                        methode_obd BOOLEAN DEFAULT 0,
                        methode_calculateurs BOOLEAN DEFAULT 0,
                        methode_historique BOOLEAN DEFAULT 0,
                        methode_usure BOOLEAN DEFAULT 0,
                        methode_autre BOOLEAN DEFAULT 0,
                        methode_autre_texte TEXT,
                        resultat VARCHAR(50),
                        message_explicatif TEXT,
                        data_json TEXT,
                        created_at DATETIME,
                        INDEX idx_created (created_at)
                    )");
                    if ($posted_id) {
                        $upd->execute(array_merge($params, [$posted_id]));
                        $verification_id = $posted_id;
                        $success = true;
                    } else {
                        $ins->execute($params);
                        $verification_id = $pdo->lastInsertId();
                        $success = true;
                    }
                } catch (PDOException $e2) {
                    $errors[] = 'Erreur lors de la création de la table : ' . $e2->getMessage();
                }
            } else {
                $errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
            }
        }

        // redirection selon action
        $action = $_POST['action'] ?? 'save';
        if ($success) {
            if ($action === 'save_pdf') {
                header('Location: verification_kilometrage_pdf.php?id=' . $verification_id);
                exit;
            } else {
                header('Location: verification_kilometrage_list.php');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">
                <i class="bi bi-speedometer2"></i> Vérification du Kilométrage
            </h1>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="verificationForm" class="needs-validation" novalidate>
                <!-- Section 1: Informations du client -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Informations du Client</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Rechercher un client existant (optionnel)</label>
                            <input type="text" id="client-search" class="form-control" placeholder="Tapez le nom, téléphone ou email..." autocomplete="off">
                            <div id="client-search-results" class="list-group mt-2" style="display: none; max-height: 200px; overflow-y: auto;"></div>
                            <input type="hidden" id="client_id" name="client_id" value="<?=h($client_id ?? '')?>">
                            <div id="client-selected-info" class="alert alert-info mt-2" style="<?= $client_id ? '' : 'display: none;' ?>">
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
                                <label for="client_nom" class="form-label">Nom</label>
                                <input type="text" class="form-control" id="client_nom" name="client_nom" 
                                       value="<?= htmlspecialchars($client_nom) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="client_prenom" class="form-label">Prénom</label>
                                <input type="text" class="form-control" id="client_prenom" name="client_prenom" 
                                       value="<?= htmlspecialchars($client_prenom) ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="client_telephone" class="form-label">Téléphone</label>
                                <input type="text" class="form-control" id="client_telephone" name="client_telephone" 
                                       value="<?= htmlspecialchars($client_telephone) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="client_adresse" class="form-label">Adresse</label>
                                <textarea class="form-control" id="client_adresse" name="client_adresse" 
                                          rows="2"><?= htmlspecialchars($client_adresse) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Informations du véhicule -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-car-front"></i> Informations du Véhicule</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Rechercher un véhicule existant (optionnel)</label>
                            <input type="text" id="vehicle-search" class="form-control" placeholder="Tapez l'immatriculation, VIN, marque ou modèle..." autocomplete="off">
                            <div id="vehicle-search-results" class="list-group mt-2" style="display: none; max-height: 200px; overflow-y: auto;"></div>
                            <input type="hidden" id="vehicle_id" name="vehicle_id" value="<?=h($vehicle_id ?? '')?>">
                            <div id="vehicle-selected-info" class="alert alert-success mt-2" style="<?= $vehicle_id ? '' : 'display: none;' ?>">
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
                                <label for="vehicule_marque" class="form-label">Marque</label>
                                <input type="text" class="form-control" id="vehicule_marque" name="vehicule_marque" 
                                       value="<?= htmlspecialchars($vehicule_marque) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="vehicule_modele" class="form-label">Modèle</label>
                                <input type="text" class="form-control" id="vehicule_modele" name="vehicule_modele" 
                                       value="<?= htmlspecialchars($vehicule_modele) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="vehicule_annee" class="form-label">Année</label>
                                <input type="text" class="form-control" id="vehicule_annee" name="vehicule_annee" 
                                       value="<?= htmlspecialchars($vehicule_annee) ?>">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="vehicule_immatriculation" class="form-label">Immatriculation</label>
                                <input type="text" class="form-control" id="vehicule_immatriculation" 
                                       name="vehicule_immatriculation" 
                                       value="<?= htmlspecialchars($vehicule_immatriculation) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="vehicule_vin" class="form-label">Numéro de châssis (VIN)</label>
                                <input type="text" class="form-control" id="vehicule_vin" name="vehicule_vin" 
                                       value="<?= htmlspecialchars($vehicule_vin) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="vehicule_type_moteur" class="form-label">Type moteur</label>
                                <input type="text" class="form-control" id="vehicule_type_moteur" 
                                       name="vehicule_type_moteur" 
                                       value="<?= htmlspecialchars($vehicule_type_moteur) ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Informations kilométrage -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-speedometer"></i> Informations Kilométrage</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="km_compteur" class="form-label">Kilométrage affiché au compteur</label>
                                <input type="text" class="form-control" id="km_compteur" name="km_compteur" 
                                       value="<?= htmlspecialchars($km_compteur) ?>" placeholder="Ex: 120000 km">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="km_obd" class="form-label">Kilométrage relevé par diagnostic OBD</label>
                                <input type="text" class="form-control" id="km_obd" name="km_obd" 
                                       value="<?= htmlspecialchars($km_obd) ?>" placeholder="Ex: 120500 km">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="km_calculateur_moteur" class="form-label">Kilométrage calculateur moteur</label>
                                <input type="text" class="form-control" id="km_calculateur_moteur" 
                                       name="km_calculateur_moteur" 
                                       value="<?= htmlspecialchars($km_calculateur_moteur) ?>" 
                                       placeholder="Ex: 120300 km">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="km_abs_bcm" class="form-label">Kilométrage ABS/BCM (si disponible)</label>
                                <input type="text" class="form-control" id="km_abs_bcm" name="km_abs_bcm" 
                                       value="<?= htmlspecialchars($km_abs_bcm) ?>" placeholder="Ex: 120400 km">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 4: Méthodes de vérification -->
                <div class="card mb-4">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="bi bi-check2-square"></i> Méthodes de Vérification</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="methode_obd" 
                                           name="methode_obd" <?= $methode_obd ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="methode_obd">
                                        Lecture OBD
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="methode_calculateurs" 
                                           name="methode_calculateurs" <?= $methode_calculateurs ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="methode_calculateurs">
                                        Comparaison des calculateurs
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="methode_historique" 
                                           name="methode_historique" <?= $methode_historique ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="methode_historique">
                                        Analyse historique entretien
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="methode_usure" 
                                           name="methode_usure" <?= $methode_usure ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="methode_usure">
                                        Analyse de l'état d'usure
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="methode_autre" 
                                           name="methode_autre" <?= $methode_autre ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="methode_autre">
                                        Autre
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <input type="text" class="form-control" id="methode_autre_texte" 
                                       name="methode_autre_texte" 
                                       value="<?= htmlspecialchars($methode_autre_texte) ?>" 
                                       placeholder="Précisez la méthode">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 5: Résultat de la vérification -->
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="bi bi-clipboard-check"></i> Résultat de la Vérification</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="resultat" id="resultat_coherent" 
                                       value="coherent" <?= $resultat === 'coherent' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="resultat_coherent">
                                    <strong class="text-success">Kilométrage cohérent</strong>
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="resultat" id="resultat_non_coherent" 
                                       value="non_coherent" <?= $resultat === 'non_coherent' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="resultat_non_coherent">
                                    <strong class="text-danger">Kilométrage non cohérent</strong>
                                </label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="resultat" id="resultat_impossible" 
                                       value="impossible" <?= $resultat === 'impossible' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="resultat_impossible">
                                    <strong class="text-warning">Impossible à déterminer</strong>
                                </label>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <label for="prix" class="form-label">Prix de la vérification (DZD)</label>
                                <input type="text" class="form-control" id="prix" name="prix" value="<?= htmlspecialchars($prix) ?>" placeholder="0.00">
                                <div class="form-text">Le prix sera enregistré et créé comme intervention séparée, il ne sera pas affiché dans le PDF.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 6: Message explicatif -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-textarea-t"></i> Message Explicatif <span class="text-danger">*</span></h5>
                    </div>
                    <div class="card-body">
                        <textarea class="form-control" id="message_explicatif" name="message_explicatif" 
                                  rows="6" required><?= htmlspecialchars($message_explicatif) ?></textarea>
                        <div class="form-text">
                            Veuillez expliquer clairement si le kilométrage est réel ou non, et les raisons de votre conclusion.
                        </div>
                    </div>
                </div>

                <!-- Section 7: Clause de responsabilité -->
                <div class="alert alert-secondary mb-4">
                    <h6 class="alert-heading"><i class="bi bi-info-circle"></i> Clause de responsabilité</h6>
                    <p class="mb-0">
                        Cette vérification est basée sur les informations disponibles au moment du contrôle 
                        et ne constitue pas une certification officielle.
                    </p>
                    <hr>
                    <p class="mb-0 text-end">
                        <strong>Signature et cachet de l'atelier</strong><br>
                        <small class="text-muted">Emplacement réservé</small>
                    </p>
                </div>

                <div class="d-flex gap-2 mb-4">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-file-pdf"></i> Générer le rapport PDF
                    </button>
                    <a href="<?= htmlspecialchars(BASE_URL . 'index.php') ?>" class="btn btn-secondary btn-lg">
                        <i class="bi bi-x-circle"></i> Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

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
  
  // Si le véhicule a un client et qu'aucun client n'est sélectionné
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

// Auto-remplissage du message explicatif selon le résultat
document.querySelectorAll('input[name="resultat"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const messageField = document.getElementById('message_explicatif');
        
        // Ne remplir que si le champ est vide
        if (!window.vk_msg_touched) {
            // generate contextual message from current fields
            const kmComp = document.getElementById('km_compteur').value || '';
            const kmObd = document.getElementById('km_obd').value || '';
            const kmCalc = document.getElementById('km_calculateur_moteur').value || '';
            const kmAbs = document.getElementById('km_abs_bcm').value || '';
            const methods = [];
            if (document.getElementById('methode_obd').checked) methods.push('Lecture OBD');
            if (document.getElementById('methode_calculateurs').checked) methods.push('Comparaison des calculateurs');
            if (document.getElementById('methode_historique').checked) methods.push('Analyse historique entretien');
            if (document.getElementById('methode_usure').checked) methods.push('Analyse de l\'etat d\'usure');
            if (document.getElementById('methode_autre').checked) methods.push(document.getElementById('methode_autre_texte').value || 'Autre');

            let generated = '';
            if (this.value === 'coherent') {
                generated = `Après analyse (${methods.join(', ') || 'méthodes non précisées'}), les relevés ${kmComp ? '(' + kmComp + ' compteur)' : ''} ${kmObd ? '(' + kmObd + ' OBD)' : ''} ${kmCalc ? '(' + kmCalc + ' calculateur moteur)' : ''} ${kmAbs ? '(' + kmAbs + ' ABS/BCM)' : ''} semblent cohérents entre eux. L'état d'usure est compatible avec le kilométrage affiché. Le kilométrage paraît authentique.`;
            } else if (this.value === 'non_coherent') {
                generated = `Après analyse (${methods.join(', ') || 'méthodes non précisées'}), des écarts significatifs ont été relevés entre les sources de kilométrage ${kmComp ? '(compteur: ' + kmComp + ')' : ''} ${kmObd ? '(OBD: ' + kmObd + ')' : ''} ${kmCalc ? '(calculateur: ' + kmCalc + ')' : ''} ${kmAbs ? '(ABS/BCM: ' + kmAbs + ')' : ''}. Ces incohérences peuvent indiquer une manipulation du compteur. Nous recommandons des vérifications complémentaires.`;
            } else if (this.value === 'impossible') {
                generated = `Les données disponibles (${methods.join(', ') || 'aucune'}) sont insuffisantes ou contradictoires pour déterminer l'authenticité du kilométrage. Des examens supplémentaires sont recommandés.`;
            }

            messageField.value = generated;
        }
    });
});

// Activer/désactiver le champ "Autre" selon la checkbox
document.getElementById('methode_autre').addEventListener('change', function() {
    const autreTexte = document.getElementById('methode_autre_texte');
    if (this.checked) {
        autreTexte.focus();
    } else {
        autreTexte.value = '';
    }
});

// Auto-génération dynamique lorsque les champs kilométrage changent
window.vk_msg_touched = false;
const messageField = document.getElementById('message_explicatif');
messageField.addEventListener('input', function() { window.vk_msg_touched = true; });

['km_compteur','km_obd','km_calculateur_moteur','km_abs_bcm','methode_obd','methode_calculateurs','methode_historique','methode_usure','methode_autre_texte'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', function() {
        // if user hasn't edited message, regenerate using currently selected result
        if (!window.vk_msg_touched) {
            const selected = document.querySelector('input[name="resultat"]:checked');
            if (selected) selected.dispatchEvent(new Event('change'));
        }
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
