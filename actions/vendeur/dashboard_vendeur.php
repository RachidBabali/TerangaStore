<?php
session_start();
require_once "../../baseDonne/db.php"; 

// 1. PROTECTION : Si pas connecté ou pas vendeur
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendeur') {
    header("Location: ../../index.php");
    exit();
}

// 2. RÉCUPÉRATION DES INFOS DU VENDEUR
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM vendeurs WHERE user_id = ?");
$stmt->execute([$user_id]);
$vendeur = $stmt->fetch();

if (!$vendeur) {
    die("Erreur : Profil vendeur introuvable.");
}

$vendeur_id_reel = $vendeur['id'];
$nom_boutique = $vendeur['nom_boutique'];

// --- 3. STATISTIQUES SÉCURISÉES (Même si le produit est supprimé) ---

// Nombre de produits en ligne
$count_p = $pdo->prepare("SELECT COUNT(*) FROM produits WHERE vendeur_id = ?");
$count_p->execute([$vendeur_id_reel]);
$total_produits = $count_p->fetchColumn();

// Nombre de ventes (Corrigé : On ne dépend plus de la table produits)
$count_c = $pdo->prepare("
    SELECT COUNT(*) 
    FROM commandes 
    WHERE vendeur_id = ? AND statut = 'valider'
");
$count_c->execute([$vendeur_id_reel]);
$total_commandes = $count_c->fetchColumn();

// Revenu Total (Corrigé : Utilise la colonne 'total' directe de la commande)
$sum_r = $pdo->prepare("
    SELECT SUM(total) 
    FROM commandes 
    WHERE vendeur_id = ? AND statut = 'valider'
");
$sum_r->execute([$vendeur_id_reel]);
$total_revenus = $sum_r->fetchColumn() ?: 0;

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?php echo htmlspecialchars($nom_boutique); ?></title>
    <link rel="stylesheet" href="../../assets/css/dashboard_vendeur.css">
    <link rel="stylesheet" href="../../assets/css/header.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<?php include '../../includes/header.php'; ?>

<div class="main-content">
    
    <div class="cards">
        <div class="card">
            <h3>Produits</h3>
            <p><?= $total_produits; ?></p>
        </div>
        <div class="card">
            <h3>Ventes</h3>
            <p><?= $total_commandes; ?></p>
        </div>
        <div class="card">
            <h3>Revenus</h3>
            <p><?= number_format($total_revenus, 0, '.', ' '); ?> <small>FCFA</small></p>
        </div>
        <div class="card">
            <h3>Statut Compte</h3>
            <p style="font-size: 1rem; color: #27ae60;"><i class="fa-solid fa-circle-check"></i> Actif</p>
        </div>
    </div>

    <div class="table-section">
        <div class="table-header-main">
            <h2>Mes Produits</h2>
            <div class="header-actions">
                <a href="ajouter_produit_form.php" class="btn-add-new">
                    <i class="fa fa-plus"></i> Ajouter un produit
                </a>
            </div>
        </div>

        <div class="custom-table-container">
            <table class="zeflow-style-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // IMPORTANT : J'ai supprimé le DELETE automatique pour protéger tes données !

                    $select_products = $pdo->prepare("SELECT * FROM `produits` WHERE vendeur_id = ? ORDER BY created_at DESC");
                    $select_products->execute([$vendeur_id_reel]);

                    if($select_products->rowCount() > 0){
                        while($fetch_products = $select_products->fetch(PDO::FETCH_ASSOC)){ 
                            $stock = (int)$fetch_products['stock'];
                            $status_label = ($stock <= 0) ? "Rupture" : (($stock < 5) ? "Besoin de stock" : "Disponible");
                            $status_class = ($stock <= 0) ? "status-need" : (($stock < 5) ? "status-need" : "status-done");
                            $p_id = $fetch_products['id'];
                    ?>
                    <tr>
                        <td>
                            <div class="product-cell">
                                <?php 
                                    $image_path = "../../uploads/" . $fetch_products['image']; 
                                    $img_src = (!empty($fetch_products['image']) && file_exists($image_path)) ? $image_path : "../../assets/images/default-product.png";
                                ?>
                                <img src="<?= $img_src; ?>" style="width: 40px; height: 40px; border-radius: 8px; object-fit: cover;">
                                <div class="product-name-info">
                                    <span class="p-name"><?= htmlspecialchars($fetch_products['nom']); ?></span>
                                    <span class="p-category"><?= mb_strimwidth($fetch_products['description'], 0, 30, "..."); ?></span> 
                                </div>
                            </div>
                        </td>
                        <td><strong><?= number_format($fetch_products['prix'], 0, '.', ' '); ?></strong> <small>FCFA</small></td>
                        <td><?= $stock; ?> unités</td>
                        <td><span class="badge-zeflow <?= $status_class; ?>"><?= $status_label; ?></span></td>
                        <td>
                            <div class="table-actions">
                                <a href="modifier_produit.php?id=<?= $p_id; ?>" class="btn-edit" title="Modifier"><i class="fa-solid fa-pen"></i></a>
                                <a href="supprimer_produit.php?id=<?= $p_id; ?>" onclick="return confirm('Supprimer ce produit ?');" class="btn-delete" title="Supprimer"><i class="fa-solid fa-trash" style="color:#ef4444;"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php
                        }
                    } else {
                        echo '<tr><td colspan="5" class="empty-msg" style="text-align:center; padding: 40px; color: #94a3b8;">Aucun produit en ligne.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../../assets/js/dashboard_vendeur.js"></script>
</body>
</html>