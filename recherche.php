<?php
session_start();
require_once 'baseDonne/db.php'; 

// 1. Logique de recherche
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$produits = [];

if ($search !== '') {
    $sql = "SELECT * FROM produits WHERE nom LIKE :search OR description LIKE :search ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['search' => "%$search%"]);
    $produits = $stmt->fetchAll();
}

// 2. Calcul du total pour le badge
$total_articles = 0;
if (isset($_SESSION['panier'])) {
    foreach ($_SESSION['panier'] as $qte) {
        $total_articles += $qte;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche - BABALI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./assets/css/recherche.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<header class="header">
    <div class="logo">BABALI</div>

    <form action="recherche.php" method="GET" class="search-box">
        <input type="text" name="q" placeholder="Rechercher un produit..." 
               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
        <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
    </form>

    <div class="icons">
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="cart" id="cart-trigger" style="cursor:pointer;">
                <i class="fa-solid fa-cart-shopping"></i>
                <span class="count" id="cart-count"><?php echo $total_articles; ?></span>
            </div>
            
            <div class="profile">
                <i class="fa-solid fa-circle-user" style="color:#f59e0b;"></i> 
                <span><?php echo htmlspecialchars($_SESSION['user_nom'] ?? 'Client'); ?></span>
            </div>

            <div class="logout">
                <a href="logout.php" style="color: white; text-decoration: none;">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        <?php else: ?>
            <div class="profile" id="openPopup" style="cursor:pointer;">
                <i class="fa-solid fa-user"></i> Connexion
            </div>
        <?php endif; ?>
    </div>
</header>

<div class="page-container" style="padding: 20px 5%;">
    <h2 style="margin-bottom: 30px;">Résultats pour : "<?php echo htmlspecialchars($search); ?>"</h2>

    <section class="products-grid">
        <?php if (empty($produits)): ?>
            <p>Aucun produit trouvé pour votre recherche.</p>
        <?php else: ?>
            <?php foreach ($produits as $p): ?>
                <div class="product-card">
                    <span class="category-tag"><?php echo htmlspecialchars($p['categorie'] ?? 'Divers'); ?></span>
                    <div class="image-container">
                        <img src="uploads/<?php echo $p['image']; ?>" alt="<?php echo htmlspecialchars($p['nom']); ?>">
                    </div>
                    <div class="product-info">
                        <div class="title-price">
                            <h3><?php echo htmlspecialchars($p['nom']); ?></h3>
                            <span class="price"><?php echo number_format($p['prix'], 0, '', ' '); ?> FCFA</span>
                        </div>
                        <div class="rating">
                            <i class="fa fa-star"></i> 5.0 <span class="reviews">(1.2k Avis)</span>
                        </div>
                        <div class="product-actions">
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <button class="btn-cart quick-add" data-id="<?php echo $p['id']; ?>">Ajouter au panier</button>
                            <?php else: ?>
                                <button class="btn-login-full" onclick="alert('Veuillez vous connecter')">Acheter</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<div id="cart-drawer" class="cart-drawer">
    <div style="padding: 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee;">
        <h3 style="margin:0;">Mon Panier</h3>
        <button id="close-cart" style="background: none; border: none; font-size: 28px; cursor: pointer;">&times;</button>
    </div>
    
    <div id="cart-items-container">
        <p class="empty-msg">Chargement du panier...</p>
    </div>

    <div class="cart-footer">
        <div style="display: flex; justify-content: space-between; padding: 20px; font-weight: bold; font-size: 1.1rem;">
            <span>Prix total des produits :</span>
            <span id="cart-total-amount">0 FCFA</span>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; padding: 0 20px 20px;">
            <button class="btn-free">livraison gratuit</button>
            <button class="btn-service">service client</button>
        </div>
    </div>
</div>

<div id="cart-overlay" class="cart-overlay"></div>

<script src="assets/js/index.js"></script>

</body>
</html>