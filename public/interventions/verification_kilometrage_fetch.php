<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

 $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
 if ($id <= 0) {
     echo json_encode(['success' => false, 'error' => 'ID invalide']);
     exit;
 }

 try {
    // ensure prix column exists
    try { $pdo->exec("ALTER TABLE verifications_kilometrage ADD COLUMN IF NOT EXISTS prix DECIMAL(10,2) NULL"); } catch (Exception $e) {}
    $stmt = $pdo->prepare('SELECT id, client_nom, client_prenom, client_telephone, client_adresse, vehicule_marque, vehicule_modele, vehicule_annee, vehicule_immatriculation, vehicule_vin, vehicule_type_moteur, km_compteur, km_obd, km_calculateur_moteur, km_abs_bcm, methode_obd, methode_calculateurs, methode_historique, methode_usure, methode_autre, methode_autre_texte, resultat, message_explicatif, prix FROM verifications_kilometrage WHERE id = :id');
     $stmt->execute([':id' => $id]);
     $row = $stmt->fetch(PDO::FETCH_ASSOC);
     if (!$row) {
         echo json_encode(['success' => false, 'error' => 'Non trouvé']);
         exit;
     }
     echo json_encode(['success' => true, 'data' => $row]);
 } catch (PDOException $e) {
     echo json_encode(['success' => false, 'error' => 'Erreur BD']);
 }
