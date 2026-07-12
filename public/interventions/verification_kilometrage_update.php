<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Méthode invalide']);
    exit;
}

// ensure prix column exists
try { $pdo->exec("ALTER TABLE verifications_kilometrage ADD COLUMN IF NOT EXISTS prix DECIMAL(10,2) NULL"); } catch (Exception $e) {}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID invalide']);
    exit;
}

// Normalize checkbox values: present => 1, absent => 0
$methode_obd = isset($_POST['methode_obd']) ? 1 : 0;
$methode_calculateurs = isset($_POST['methode_calculateurs']) ? 1 : 0;
$methode_historique = isset($_POST['methode_historique']) ? 1 : 0;
$methode_usure = isset($_POST['methode_usure']) ? 1 : 0;
$methode_autre = isset($_POST['methode_autre']) ? 1 : 0;

$fields = [
    'client_nom' => $_POST['client_nom'] ?? null,
    'client_prenom' => $_POST['client_prenom'] ?? null,
    'client_telephone' => $_POST['client_telephone'] ?? null,
    'client_adresse' => $_POST['client_adresse'] ?? null,
    'vehicule_marque' => $_POST['vehicule_marque'] ?? null,
    'vehicule_modele' => $_POST['vehicule_modele'] ?? null,
    'vehicule_annee' => $_POST['vehicule_annee'] ?? null,
    'vehicule_immatriculation' => $_POST['vehicule_immatriculation'] ?? null,
    'vehicule_vin' => $_POST['vehicule_vin'] ?? null,
    'vehicule_type_moteur' => $_POST['vehicule_type_moteur'] ?? null,
    'km_compteur' => $_POST['km_compteur'] ?? null,
    'km_obd' => $_POST['km_obd'] ?? null,
    'km_calculateur_moteur' => $_POST['km_calculateur_moteur'] ?? null,
    'km_abs_bcm' => $_POST['km_abs_bcm'] ?? null,
    'methode_obd' => $methode_obd,
    'methode_calculateurs' => $methode_calculateurs,
    'methode_historique' => $methode_historique,
    'methode_usure' => $methode_usure,
    'methode_autre' => $methode_autre,
    'methode_autre_texte' => $_POST['methode_autre_texte'] ?? null,
    'prix' => isset($_POST['prix']) && $_POST['prix'] !== '' ? str_replace(',', '.', trim($_POST['prix'])) : null,
    'resultat' => $_POST['resultat'] ?? null,
    'message_explicatif' => $_POST['message_explicatif'] ?? null,
];

try {
    $sql = 'UPDATE verifications_kilometrage SET
        client_nom = :client_nom,
        client_prenom = :client_prenom,
        client_telephone = :client_telephone,
        client_adresse = :client_adresse,
        vehicule_marque = :vehicule_marque,
        vehicule_modele = :vehicule_modele,
        vehicule_annee = :vehicule_annee,
        vehicule_immatriculation = :vehicule_immatriculation,
        vehicule_vin = :vehicule_vin,
        vehicule_type_moteur = :vehicule_type_moteur,
        km_compteur = :km_compteur,
        km_obd = :km_obd,
        km_calculateur_moteur = :km_calculateur_moteur,
        km_abs_bcm = :km_abs_bcm,
        methode_obd = :methode_obd,
        methode_calculateurs = :methode_calculateurs,
        methode_historique = :methode_historique,
        methode_usure = :methode_usure,
        methode_autre = :methode_autre,
        methode_autre_texte = :methode_autre_texte,
        prix = :prix,
        resultat = :resultat,
        message_explicatif = :message_explicatif
        WHERE id = :id';

    $stmt = $pdo->prepare($sql);
    $params = $fields;
    $params['id'] = $id;
    $stmt->execute($params);
    // Sync interventions total/description for this verification
    try {
        // ensure interventions table has verification_id
        $pdo->exec("ALTER TABLE interventions ADD COLUMN IF NOT EXISTS verification_id INT NULL");
    } catch (Exception $e) {}

    try {
        $pv = $params['prix'] ?? null;
        $intervention_total_val = is_numeric($pv) ? number_format((float)$pv, 2, '.', '') : null;
        $desc = 'Vérification kilométrage' . ($params['resultat'] ? ' — Résultat: ' . $params['resultat'] : '');

        $iStmt = $pdo->prepare('SELECT id FROM interventions WHERE verification_id = ? LIMIT 1');
        $iStmt->execute([$id]);
        $iid = $iStmt->fetchColumn();
        if ($iid) {
            $u2 = $pdo->prepare('UPDATE interventions SET total = ?, description = ? WHERE id = ?');
            $u2->execute([$intervention_total_val, $desc, $iid]);
        } else {
            // find or create category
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
            $insI->execute([null, $_SESSION['user_id'] ?? null, $category_id_for_verif, $desc, 'pending', date('Y-m-d H:i:s'), null, $intervention_total_val, null, null, null, $id]);
        }
    } catch (Exception $e) {
        // ignore sync errors
    }
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur BD']);
}
