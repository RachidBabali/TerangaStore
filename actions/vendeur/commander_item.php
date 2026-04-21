<?php
include '../../baseDonne/db.php';
session_start();

if (isset($_POST['valider_commande'])) {
    try {
        $user_id    = $_SESSION['user_id'] ?? null; 
        $produit_id = $_POST['produit_id'] ?? null;
        $nom_client = htmlspecialchars($_POST['nom'] ?? '');
        $telephone  = htmlspecialchars($_POST['tel'] ?? '');
        $adresse    = htmlspecialchars($_POST['adresse'] ?? '');
        $quantite   = isset($_POST['quantite']) ? (int)$_POST['quantite'] : 1;

        if (!$user_id) die("Veuillez vous connecter.");

        // 1. On récupère les infos de l'utilisateur dans 'users'
        $stmt_u = $pdo->prepare("SELECT email, password FROM users WHERE id = ?");
        $stmt_u->execute([$user_id]);
        $u = $stmt_u->fetch();

        if (!$u) die("Utilisateur non trouvé dans la table users.");

        // 2. On utilise REPLACE pour garantir l'existence du client (évite l'erreur 1452)
        $sql_c = "REPLACE INTO clients (id, nom_complet, email, telephone, password, user_id, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $pdo->prepare($sql_c)->execute([
            $user_id, $nom_client, $u['email'], $telephone, $u['password'], $user_id
        ]);

        // 3. Récupérer les infos du produit
        $stmt_p = $pdo->prepare("SELECT prix, stock, vendeur_id FROM produits WHERE id = ?");
        $stmt_p->execute([$produit_id]);
        $produit = $stmt_p->fetch();

        if ($produit && $produit['stock'] >= $quantite) {
            $vendeur_id = $produit['vendeur_id'];
            
            if (!$vendeur_id || $vendeur_id == 0) {
                die("Erreur : Ce produit n'a pas de vendeur valide.");
            }

            // --- LA SOLUTION POUR TES REVENUS ---
            $prix_au_moment_de_l_achat = $produit['prix']; 
            $total = $prix_au_moment_de_l_achat * $quantite;

            // 4. Insertion dans 'commandes' avec le PRIX UNITAIRE stocké
            $sql_cmd = "INSERT INTO commandes (client_id, vendeur_id, produit_id, prix_unitaire, nom_client, quantite, adresse, telephone, total, statut, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en cours', NOW())";
            
            $pdo->prepare($sql_cmd)->execute([
                $user_id, 
                $vendeur_id, 
                $produit_id, 
                $prix_au_moment_de_l_achat, // On enregistre le prix "en dur"
                $nom_client, 
                $quantite, 
                $adresse, 
                $telephone, 
                $total,
            ]);

            // 5. Mise à jour stock
            $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?")->execute([$quantite, $produit_id]);

            echo "<script>alert('Commande réussie ! Même si le produit est supprimé plus tard, votre somme restera affichée.'); window.location.href='../../index.php';</script>";
        } else {
            echo "Stock insuffisant ou produit inexistant.";
        }

    } catch (PDOException $e) {
        die("Erreur technique BABALI : " . $e->getMessage());
    }
}
?>