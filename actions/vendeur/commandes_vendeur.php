<?php
include '../../baseDonne/db.php';
session_start();

// 1. Authentification & Profil
$user_id = $_SESSION['user_id'] ?? die("Accès refusé");
$stmt = $pdo->prepare("SELECT * FROM vendeurs WHERE user_id = ?");
$stmt->execute([$user_id]);
$vendeur = $stmt->fetch();

if (!$vendeur) die("Erreur : Profil vendeur non trouvé.");

$vendeur_id = $vendeur['id'];

// --- LOGIQUE DE MISE À JOUR DU STATUT ---
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status']; // 'valider' ou 'annulée'
    
    $update = $pdo->prepare("UPDATE commandes SET statut = ? WHERE id = ?");
    $update->execute([$new_status, $order_id]);
    header("Location: " . $_SERVER['PHP_SELF']); 
    exit();
}

// 2. Requête enrichie (On trie pour avoir les 'en cours' en premier)
// 2. Requête enrichie avec LEFT JOIN (pour ne pas perdre les commandes si le produit est supprimé)
$select_orders = $pdo->prepare("
    SELECT c.*, p.nom as produit_nom, p.image as produit_image
    FROM `commandes` c
    LEFT JOIN `produits` p ON c.produit_id = p.id
    WHERE c.vendeur_id = ? 
    ORDER BY CASE WHEN c.statut = 'en cours' THEN 1 ELSE 2 END, c.created_at DESC
");
// Note : j'ai aussi changé 'p.vendeur_id' par 'c.vendeur_id' pour plus de sécurité
$select_orders->execute([$vendeur_id]);?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Ventes | <?= htmlspecialchars($vendeur['nom_boutique']); ?></title>
    <link rel="stylesheet" href="../../assets/css/header.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --primary: #7c3aed; 
            --success: #10b981; 
            --danger: #ef4444; 
            --warning: #f59e0b; 
            --bg: #f8fafc; 
        }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: #1e293b; margin: 0; }
        
        .sales-container { max-width: 1200px; margin: 100px auto; padding: 20px; }
        .table-card { background: white; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); overflow: hidden; }
        
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #f1f5f9; padding: 15px; font-size: 0.85rem; text-transform: uppercase; color: #64748b; }
        td { padding: 15px; border-top: 1px solid #f1f5f9; vertical-align: middle; }
        
        .client-info { font-size: 0.9rem; }
        .client-name { font-weight: 600; display: block; }
        .client-tel { color: var(--primary); font-weight: 500; text-decoration: none; display: flex; align-items: center; gap: 5px; }
        
        .product-box { display: flex; align-items: center; gap: 12px; }
        .product-img { width: 45px; height: 45px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; }
        
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .status-encours { background: #fef3c7; color: #92400e; }
        .status-valider { background: #d1fae5; color: #065f46; }
        .status-annulee { background: #fee2e2; color: #991b1b; }

        .actions-group { display: flex; gap: 8px; }
        
        .btn-action { 
            border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; 
            font-size: 0.8rem; transition: 0.2s; color: white; display: flex; align-items: center; gap: 5px;
        }
        .btn-confirm { background: var(--success); }
        .btn-reject { background: var(--danger); }
        .btn-action:hover { opacity: 0.85; transform: translateY(-1px); }
        
        .address-box { max-width: 180px; font-size: 0.8rem; color: #64748b; line-height: 1.3; }
    </style>
</head>
<body>

    <?php include '../../includes/header.php'; ?>

    <div class="sales-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h2><i class="fa-solid fa-receipt" style="color: var(--primary);"></i> Gestion des Commandes</h2>
            <div class="stats" style="font-size: 0.9rem; color: #64748b;">
                Total commandes : <strong><?= $select_orders->rowCount(); ?></strong>
            </div>
        </div>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Détails Produit</th>
                        <th>Livraison</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($select_orders->rowCount() > 0): ?>
                        <?php while($order = $select_orders->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td>
                                    <div class="client-info">
                                        <span class="client-name"><?= htmlspecialchars($order['nom_client']); ?></span>
                                        <a href="tel:<?= $order['telephone']; ?>" class="client-tel">
                                            <i class="fa-solid fa-phone"></i> <?= htmlspecialchars($order['telephone']); ?>
                                        </a>
                                    </div>
                                </td>

                             <td>
    <div class="product-box">
        <?php 
            // Si le produit existe encore, on affiche son image, sinon une image par défaut
            $img = (!empty($order['produit_image'])) ? "../../uploads/".$order['produit_image'] : "../../assets/images/default-product.png";
        ?>
        <img src="<?= $img; ?>" class="product-img">
        <div>
            <div style="font-weight:500; font-size:0.9rem;">
                <?= ($order['produit_nom']) ? htmlspecialchars($order['produit_nom']) : "<span style='color:red;'>Produit supprimé</span>"; ?>
            </div>
            <small style="color:#64748b;">Qté: x<?= $order['quantite']; ?></small>
        </div>
    </div>
</td>

                                <td>
                                    <div class="address-box">
                                        <i class="fa-solid fa-location-dot" style="color:#94a3b8;"></i> 
                                        <?= htmlspecialchars($order['adresse']); ?>
                                    </div>
                                </td>

                                <td style="font-weight: 700; color: #1e293b;">
                                    <?= number_format($order['total'], 0, '.', ' '); ?> <small>FCFA</small>
                                </td>

                                <td>
                                    <?php 
                                        $st = strtolower($order['statut']); 
                                        if($st == 'en cours') echo '<span class="badge status-encours">⏳ En cours</span>';
                                        elseif($st == 'valider') echo '<span class="badge status-valider">✅ Validée</span>';
                                        else echo '<span class="badge status-annulee">❌ Annulée</span>';
                                    ?>
                                </td>

                                <td>
                                    <?php if($st == 'en cours'): ?>
                                        <div class="actions-group">
                                            <form method="POST" onsubmit="return confirm('Confirmer cette commande ?');">
                                                <input type="hidden" name="order_id" value="<?= $order['id']; ?>">
                                                <input type="hidden" name="new_status" value="valider">
                                                <button type="submit" name="update_status" class="btn-action btn-confirm" title="Valider">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </form>

                                            <form method="POST" onsubmit="return confirm('Refuser cette commande ?');">
                                                <input type="hidden" name="order_id" value="<?= $order['id']; ?>">
                                                <input type="hidden" name="new_status" value="annulée">
                                                <button type="submit" name="update_status" class="btn-action btn-reject" title="Refuser">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #cbd5e1; font-size: 0.8rem;">Traité</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center; padding: 60px; color: #94a3b8;">
                                <i class="fa-solid fa-inbox" style="font-size: 2.5rem; margin-bottom: 10px; display:block;"></i>
                                Aucune commande enregistrée.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>