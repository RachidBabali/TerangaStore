<?php session_start(); ?>
<?php
require_once "baseDonne/db.php";

$produits = $pdo->query("SELECT * FROM produits ORDER BY id DESC");
$total_articles = 0;
// Le panier n'est comptabilisé que si l'utilisateur est connecté
if (isset($_SESSION['user_id']) && isset($_SESSION['panier'])) {
    $total_articles = array_sum($_SESSION['panier']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>TerangaStore - Boutique Officielle</title>
    <link rel="stylesheet" href="./assets/css/index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div id="orderModal" class="auth-popup" style="display:none; z-index: 9999;">
    <div class="form-box">
        <span class="close-btn" id="closeOrder">&times;</span>
        <form action="actions/vendeur/commander_item.php" method="POST">
            <h2>Finaliser la commande</h2>
            <p style="font-size: 0.8rem; color: #f59e0b; margin-bottom: 15px;">Paiement à la livraison</p>
            
            <input type="hidden" name="produit_id" id="modal_p_id">
            
            <input type="text" name="nom" placeholder="Ton Nom Complet" required>
            <input type="text" name="tel" placeholder="Ton Numéro de Téléphone" required>
            <textarea name="adresse" placeholder="Ton Adresse précise (Quartier, Rue...)" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 15px;"></textarea>

            <button type="submit" name="valider_commande" style="background: #7c3aed;">
                Confirmer la commande
            </button>
            <p style="font-size: 0.7rem; color: #94a3b8; margin-top: 10px;">Livraison garantie sous 72h</p>
        </form>
    </div>
</div>
 <div id="cart-overlay" class="cart-overlay"></div>

 <div id="cart-drawer" class="cart-drawer">
    <div class="cart-header">
        <h3>Mon Panier</h3>
        <button id="close-cart" class="close-btn">&times;</button>
    </div>

    <div id="cart-items-container" class="cart-content">
        <?php if (isset($_SESSION['user_id'])): ?>
            <p class="empty-msg">Votre panier est vide.</p>
        <?php else: ?>
            <p class="empty-msg" style="color: #f59e0b;">Connectez-vous pour voir vos articles.</p>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="cart-footer">
        <div class="cart-total">
            <span>Prix total des produit:</span>
            <span id="cart-total-amount">0 FCFA</span>
        </div>
        <div class="cart-actions">
            <button class="btn-cancel" id="clear-cart">livraison gratuit</button>
            <button class="btn-checkout"><a href="https://wa.me/221755288122">service client</a></button>
        </div>
 </div>
    <?php endif; ?>
</div>

<div class="auth-popup" id="authPopup" style="display:none;">
    <div class="form-box">
        <span class="close-btn" id="closeForm">&times;</span>

        <!-- LOGIN -->
        <form id="loginForm" action="connexionFormulaire/login.php" method="POST">
            <h2>Se connecter</h2>

            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Mot de passe" required>

            <button type="submit">Se connecter</button>

            <p>
                Pas de compte ? 
                <span id="showChoice" style="color:#f59e0b; cursor:pointer;">S'inscrire</span>
            </p>
        </form>

        <!-- CHOIX -->
        <div id="roleSelection" style="display:none; text-align:center;">
            <h2>Vous souhaitez...</h2>

            <div style="display:flex; gap:20px; justify-content:center; margin:20px 0;">
                <div id="chooseClient" style="border:2px solid #f59e0b; padding:15px; cursor:pointer;">
                    <i class="fa fa-shopping-bag"></i><br>Acheter
                </div>

                <div id="chooseVendeur" style="border:2px solid #f59e0b; padding:15px; cursor:pointer;">
                    <i class="fa fa-store"></i><br>Vendre
                </div>
            </div>

            <p><span id="backToLogin" style="cursor:pointer;">Retour</span></p>
        </div>

        <!-- CLIENT -->
<form id="registerFormClient" action="connexionFormulaire/register_client.php" method="POST" style="display:none;">
    <h2>Créer compte client</h2>

    <input type="text" name="nom" placeholder="Nom complet" required>

    <input type="email" name="email" placeholder="Email" required>

    <input type="text" name="tel" placeholder="Téléphone" required>

    <!-- MOT DE PASSE -->
    <input type="password" name="password" placeholder="Mot de passe" required>

    <!-- CONFIRMATION -->
    <input type="password" name="confirm_password" placeholder="Confirmer le mot de passe" required>

    <button type="submit">Créer mon compte</button>

    <p><span class="backToChoice" style="cursor:pointer;">Retour</span></p>
</form>
        <!-- VENDEUR -->
        <form id="registerFormVendeur" action="connexionFormulaire/register_vendeur.php" method="POST" enctype="multipart/form-data" style="display:none;">
            <h2>Créer compte vendeur</h2>

            <input type="text" name="nom_boutique" placeholder="Nom de la boutique" required>
            <input type="text" name="nom_responsable" placeholder="Nom du responsable" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="telephone" placeholder="Téléphone" required>
            <input type="text" name="identite" placeholder="CNI ou N° identité" required>

            <!-- IMAGE -->
            <label style="font-size:0.8rem;">Photo de profil</label>
            <input type="file" name="photo" accept="image/*">

            <!-- MOT DE PASSE -->
            <input type="password" name="password" placeholder="Mot de passe" required>

            <!-- CONFIRMATION -->
            <input type="password" name="confirm_password" placeholder="Confirmer le mot de passe" required>

            <button type="submit">Créer ma boutique</button>

            <p><span class="backToChoice" style="cursor:pointer;">Retour</span></p>
        </form>

    </div>
</div>


<header class="header">
    <div class="logo">TerangaStore</div>

    <form action="recherche.php" method="GET" class="search-box">
        <input type="text" name="q" placeholder="Rechercher un produit..." 
               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
        <button type="submit"><i class="fa fa-search"></i></button>
    </form>

    <div class="icons">
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="cart" id="cart-trigger" style="cursor:pointer;">
                <i class="fa fa-shopping-cart"></i>
                <span class="count" id="cart-count"><?php echo $total_articles; ?></span>
            </div>
            <div class="profile">
                <i class="fa fa-user-check" style="color:#f59e0b;"></i> <?php echo htmlspecialchars($_SESSION['user_nom'] ?? 'Client'); ?>
            </div>
            <div class="profile">
                <a href="logout.php" title="Déconnexion"><i class="fa fa-sign-out-alt"></i></a>
            </div>
        <?php else: ?>
            <div class="profile" id="openPopup" style="cursor:pointer;">
                <i class="fa fa-user"></i> Connexion
            </div>
        <?php endif; ?>
    </div>
</header>

<section class="hero">
  <div class="hero-container">
    <div class="hero-left">
      <h1>Bienvenue chez <span>TerangaStore</span></h1>
      <p>Découvrez les meilleurs produits au meilleur prix avec une qualité garantie</p>
      <div class="hero-buttons">
        <button class="btn-primary">Voir les produits</button>
        <button class="btn-secondary">Explorer</button>
      </div>
    </div>
    <div class="hero-right">
      <div class="image-grid">
        <img src="assets/img/produit1.jpg" class="img big">
        <img src="assets/img/produit2.jpg" class="img small">
        <img src="assets/img/produit3.jpg" class="img small">
      </div>
    </div>
  </div>
</section>



<section class="products-grid">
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
                        <?php if ($p['stock'] > 0): ?>
                            <button class="btn-cart quick-add" data-id="<?php echo $p['id']; ?>">Ajouter</button>
                            
                        <?php else: ?>
                            <button class="btn-login-full" style="background: #e2e8f0; color: #94a3b8; cursor: not-allowed;" disabled>
                                Rupture de stock
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="btn-login-full" onclick="document.getElementById('openPopup').click()">
                             Se connecter pour acheter
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<script src="./assets/js/index.js" defer></script>
</body>
</html>