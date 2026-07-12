# Synchronisation des Clients et Véhicules

## Description
Ce système permet de synchroniser les clients et véhicules entre les interventions, reprogrammations et vérifications kilométriques. Les clients et véhicules qui ont déjà été ajoutés dans l'une de ces sections peuvent être facilement retrouvés et réutilisés dans les autres.

## Modifications apportées

### 1. Structure de base de données
- Ajout de colonnes `client_id` et `vehicle_id` dans les tables:
  - `reprogrammations`
  - `verifications_kilometrage`
- Ces colonnes font référence aux tables centralisées `clients` et `vehicles`
- Script d'installation: `tools/add_client_vehicle_references.php`

### 2. Points d'accès AJAX
Nouveaux fichiers créés dans `/public/`:
- `ajax_search_clients.php` - Recherche de clients par nom, téléphone ou email
- `ajax_search_vehicles.php` - Recherche de véhicules par immatriculation, VIN, marque ou modèle
- `ajax_get_client_details.php` - Récupération des détails d'un client
- `ajax_get_vehicle_details.php` - Récupération des détails d'un véhicule

### 3. Formulaires modifiés

#### Reprogrammations (`/public/reprogrammations/create.php`)
- Ajout d'une recherche autocomplete pour les clients
- Ajout d'une recherche autocomplete pour les véhicules
- Auto-remplissage des champs client/véhicule à partir de la sélection
- Affichage du nombre d'interventions et véhicules associés au client
- Sauvegarde des références `client_id` et `vehicle_id` dans la base

#### Vérifications kilométriques (`/public/interventions/verification_kilometrage.php`)
- Ajout d'une recherche autocomplete pour les clients
- Ajout d'une recherche autocomplete pour les véhicules
- Auto-remplissage des champs client/véhicule à partir de la sélection
- Proposition automatique de sélectionner le propriétaire lors du choix d'un véhicule
- Sauvegarde des références `client_id` et `vehicle_id` dans la base

## Utilisation

### Pour ajouter une reprogrammation ou vérification kilométrique:

1. **Recherche de client existant:**
   - Commencez à taper dans le champ de recherche client
   - Les résultats s'affichent automatiquement après 2 caractères
   - Cliquez sur le client souhaité pour auto-remplir ses informations
   - Vous pouvez voir combien d'interventions et de véhicules sont associés à ce client

2. **Recherche de véhicule existant:**
   - Commencez à taper dans le champ de recherche véhicule
   - Les résultats s'affichent automatiquement
   - Si un client est déjà sélectionné, seuls ses véhicules seront proposés
   - Cliquez sur le véhicule souhaité pour auto-remplir ses informations
   - Si le véhicule a un propriétaire et qu'aucun client n'est sélectionné, vous serez invité à le sélectionner également

3. **Création rapide:**
   - Vous pouvez toujours créer rapidement un nouveau client ou véhicule via les boutons "+"
   - Les nouveaux clients/véhicules seront immédiatement disponibles dans la base centralisée

## Avantages

1. **Cohérence des données:** Les informations client et véhicule sont centralisées
2. **Gain de temps:** Plus besoin de ressaisir les informations à chaque fois
3. **Historique complet:** Visualisation du nombre d'interventions précédentes
4. **Recherche rapide:** Autocomplete avec affichage immédiat des résultats
5. **Flexibilité:** Possibilité de modifier les informations même après sélection

## Installation

Pour mettre à jour une installation existante:

```bash
cd c:\xampp\htdocs\atelier
C:\xampp\php\php.exe tools/add_client_vehicle_references.php
```

Le script va:
- Ajouter les colonnes `client_id` et `vehicle_id` aux tables concernées
- Créer les index appropriés
- Ajouter les contraintes de clé étrangère

## Structure des données

### Table reprogrammations
```sql
client_id INT(11) NULL - Référence au client dans la table clients
vehicle_id INT(11) NULL - Référence au véhicule dans la table vehicles
```

### Table verifications_kilometrage
```sql
client_id INT(11) NULL - Référence au client dans la table clients
vehicle_id INT(11) NULL - Référence au véhicule dans la table vehicles
```

Les anciennes colonnes texte (client_nom, vehicule_marque, etc.) sont conservées pour:
- Compatibilité avec les données existantes
- Permettre des modifications ponctuelles
- Générer les PDFs et rapports

## Notes techniques

- La recherche démarre après 2 caractères tapés
- Un délai de 300ms (debounce) est appliqué pour éviter trop de requêtes
- Les résultats sont limités à 20 entrées max
- Les caractères spéciaux sont échappés pour la sécurité
- Les colonnes client_id et vehicle_id peuvent être NULL (optionnel)

## Compatibilité

✅ Compatible avec les interventions existantes
✅ Compatible avec les reprogrammations existantes  
✅ Compatible avec les vérifications existantes
✅ Ne casse pas les fonctionnalités actuelles
✅ Migration transparente des données

---
Date de création: 16 janvier 2026
