<?php
// header.php - zone d'entête et nav (mis à jour pour ajouter Dépenses)
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/settings.php';
$user = current_user();
$settings = get_settings();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Atelier - Administration</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link href="<?=htmlspecialchars(BASE_URL . 'css/modal-styles.css')?>" rel="stylesheet">
  <style>
    body{padding-top:72px}
    .navbar .nav-link{display:flex;align-items:center;gap:0.4rem}
    .search-box{width:250px}
    .navbar-brand{font-weight:bold;font-size:1.3rem}
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?=htmlspecialchars(BASE_URL . 'index.php')?>">
      <i class="bi bi-tools"></i> <?=htmlspecialchars($settings['company_name'] ?? 'Atelier')?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?=htmlspecialchars(BASE_URL . 'index.php')?>"><i class="bi bi-house-door"></i> Accueil</a></li>
        <li class="nav-item"><a class="nav-link" href="<?=htmlspecialchars(BASE_URL . 'note.php')?>"><i class="bi bi-journal-text"></i> Notes</a></li>
        
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-car-front"></i> Atelier
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'interventions/list.php')?>"><i class="bi bi-wrench"></i> Interventions</a></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'vehicles/list.php')?>"><i class="bi bi-car-front"></i> Véhicules</a></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'parts/list.php')?>"><i class="bi bi-gear"></i> Pièces</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'interventions/verification_kilometrage_list.php')?>"><i class="bi bi-speedometer2"></i> Vérification Kilométrage</a></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'reprogrammations/list.php')?>"><i class="bi bi-cpu"></i> Reprogrammations</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'interventions/categories/list.php')?>"><i class="bi bi-tag"></i> Catégories</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'invoice_generator/list.php')?>"><i class="bi bi-file-earmark-pdf"></i> Générateur de Devis</a></li>
          </ul>
        </li>
        
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-people"></i> Contacts
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'clients/list.php')?>"><i class="bi bi-person"></i> Clients</a></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'employees/list.php')?>"><i class="bi bi-person-badge"></i> Employés</a></li>
          </ul>
        </li>
        
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-cash-stack"></i> Finances
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'financial_summary.php')?>"><i class="bi bi-graph-up-arrow"></i> Synthèse Financière</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'credit.php')?>"><i class="bi bi-credit-card"></i> Crédits</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'cash_transactions/list.php')?>"><i class="bi bi-piggy-bank"></i> Caisse & Avances</a></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'expenses/list.php')?>"><i class="bi bi-receipt"></i> Dépenses</a></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'expenses/categories/list.php')?>"><i class="bi bi-tags"></i> Catégories</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'salaries/list.php')?>"><i class="bi bi-wallet2"></i> Salaires</a></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'assets/list.php')?>"><i class="bi bi-tools"></i> Actifs & Amortissements</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'statistiques.php')?>"><i class="bi bi-graph-up"></i> Statistiques</a></li>
          </ul>
        </li>
      </ul>
      
      <ul class="navbar-nav me-2">
        <li class="nav-item"><a class="nav-link" href="<?=htmlspecialchars(BASE_URL . 'settings.php')?>"><i class="bi bi-gear"></i> Paramètres</a></li>
      </ul>

      <form class="d-flex me-3" action="<?=htmlspecialchars(BASE_URL . 'search.php')?>" method="get">
        <input class="form-control search-box" type="search" name="q" placeholder="Recherche globale..." aria-label="Search">
      </form>
      
      <ul class="navbar-nav">
        <?php if($user): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?=htmlspecialchars($user['full_name'] ?? $user['username'])?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?=htmlspecialchars(BASE_URL . 'logout.php')?>"><i class="bi bi-box-arrow-right"></i> Déconnexion</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?=htmlspecialchars(BASE_URL . 'login.php')?>">Connexion</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container">