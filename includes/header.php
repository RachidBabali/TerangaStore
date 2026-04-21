<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// On vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../connexionFormulaire/login.php");
    exit();
}

$notif_count = 0;
$nom_boutique_display = 'Boutique'; // Valeur par défaut

// On s'assure que la connexion DB existe. 
if (!isset($pdo)) {
    include_once '../../baseDonne/db.php';
}

if (isset($pdo)) {
    // 1. Récupérer l'ID vendeur de l'utilisateur connecté
    $stmt_v = $pdo->prepare("SELECT id, nom_boutique FROM vendeurs WHERE user_id = ?");
    $stmt_v->execute([$_SESSION['user_id']]);
    $v_info = $stmt_v->fetch();

    if ($v_info) {
        $v_id = $v_info['id'];
        $nom_boutique_display = $v_info['nom_boutique'];

        // 2. Compter les commandes avec le statut exact 'en cours'
        $stmt_count = $pdo->prepare("
            SELECT COUNT(*) 
            FROM commandes c 
            JOIN produits p ON c.produit_id = p.id 
            WHERE p.vendeur_id = ? AND c.statut = 'en cours'
        "); 
        $stmt_count->execute([$v_id]);
        $notif_count = $stmt_count->fetchColumn();
    }
}
?>

<header class="admin-header">
    <div class="header-main">
        <div class="header-left">
            
              <h2>TerangaStore</h2>  
          
        </div>

        <nav class="header-menu">
            <ul>
                <li><a href="dashboard_vendeur.php"><i class="fa-solid fa-house"></i> Dashboard</a></li>
                <li><a href="statistiques_vendeur.php"><i class="fa-solid fa-chart-line"></i> Analytiques</a></li>
                <li><a href="commandes_vendeur.php" class="nav-sales">
                    <i class="fa-solid fa-cart-shopping"></i> Mes commandes
                    <?php if($notif_count > 0): ?>
                        <span class="badge-notif"><?= $notif_count ?></span>
                    <?php endif; ?>
                </a></li>
            </ul>
        </nav>

        <div class="header-right">
            <div class="user-badge">
                <i class="fa-solid fa-store"></i>
                <span><?= htmlspecialchars($nom_boutique_display); ?></span>
            </div>
            <a href="../../logout.php" class="logout-link" title="Déconnexion" onclick="return confirm('Se déconnecter ?');">
                <i class="fa-solid fa-power-off"></i>
            </a>
        </div>
    </div>
</header>