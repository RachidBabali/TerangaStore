<?php
// 1. Démarrage de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. SÉCURITÉ STRICTE : Seul le rôle 'admin' est autorisé
// Si l'utilisateur n'est pas connecté OU n'est pas admin -> redirection
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // On remonte de deux niveaux pour atteindre le dossier connexionFormulaire
    header("Location: ../../connexionFormulaire/login.php");
    exit();
}

// 3. Récupérer le nom pour l'affichage
$nom_affichage =  'Administrateur';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/sidebar_admin.css">
    <title>TerangaStore - Administration</title>
</head>
<body>

<div class="admin-layout">
    <aside class="sidebar-admin">
        <div class="sidebar-header">
            <a href="dashboard_admin.php" class="sidebar-logo">TerangaStore</a>
            <p class="sidebar-role">Panel Contrôle</p>
        </div>

       <nav class="sidebar-nav">
    <ul>
        <li class="<?= ($current_page == 'dashboard_admin.php') ? 'active' : ''; ?>">
            <a href="dashboard_admin.php">
                <i class="fa-solid fa-gauge-high"></i> <span>Dashboard</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'gestion_vendeurs.php') ? 'active' : ''; ?>">
            <a href="gestion_vendeurs.php">
                <i class="fa-solid fa-shop"></i> <span>Vendeurs</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'tous_produits.php') ? 'active' : ''; ?>">
            <a href="tous_produits.php">
                <i class="fa-solid fa-boxes-stacked"></i> <span>Produits</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'rapports_ventes.php') ? 'active' : ''; ?>">
            <a href="rapports_ventes.php">
                <i class="fa-solid fa-sack-dollar"></i> <span>Rapports</span>
            </a>
        </li>

        <li class="<?= ($current_page == 'settings.php') ? 'active' : ''; ?>">
            <a href="settings.php">
                <i class="fa-solid fa-gears"></i> <span>Configuration</span>
            </a>
        </li>
    </ul>
</nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="avatar-circle">
                    <?= strtoupper(substr($nom_affichage, 0, 1)); ?>
                </div>
                <div class="user-details">
                    <p class="u-name"><?= htmlspecialchars($nom_affichage); ?></p>
                    <p class="u-status">En ligne</p>
                </div>
            </div>
            <a href="../../logout.php" class="logout-link" title="Déconnexion">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </aside>