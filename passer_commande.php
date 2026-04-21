<?php
session_start();
require_once "baseDonne/db.php";

if (!empty($_SESSION['panier']) && isset($_SESSION['user_id'])) {
    
    try {
        $pdo->beginTransaction(); // Sécurité : tout passe ou rien ne passe

        foreach ($_SESSION['panier'] as $produit_id => $quantite) {
            
            // 1. Vérifier si le stock est suffisant
            $stmt = $pdo->prepare("SELECT stock FROM produits WHERE id = ?");
            $stmt->execute([$produit_id]);
            $produit = $stmt->fetch();

            if ($produit && $produit['stock'] >= $quantite) {
                // 2. Diminuer le stock
                $update = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
                $update->execute([$quantite, $produit_id]);
            } else {
                throw new Exception("Stock insuffisant pour un des articles.");
            }
        }

        // 3. Ici, tu ajouterais l'insertion dans une table 'commandes'
        
        $pdo->commit();
        unset($_SESSION['panier']); // On vide le panier après l'achat
        echo json_encode(['success' => true, 'message' => 'Commande validée !']);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}