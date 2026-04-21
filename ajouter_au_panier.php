<?php
session_start();

// On prépare une réponse au format JSON pour le JavaScript
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produit_id'])) {
    
    $id = intval($_POST['produit_id']); // Sécurité : on force l'ID en nombre entier

    // 1. Si le panier n'existe pas encore dans la session, on le crée
    if (!isset($_SESSION['panier'])) {
        $_SESSION['panier'] = [];
    }

    // 2. Si le produit est déjà présent, on augmente la quantité
    if (isset($_SESSION['panier'][$id])) {
        $_SESSION['panier'][$id]++;
    } else {
        // Sinon, on l'ajoute avec une quantité de 1
        $_SESSION['panier'][$id] = 1;
    }

    // 3. On calcule le nouveau total d'articles pour mettre à jour l'icône
    $nouveauTotal = array_sum($_SESSION['panier']);

    // 4. On répond au JavaScript que tout s'est bien passé
    echo json_encode([
        'success' => true,
        'nouveauTotal' => $nouveauTotal,
        'message' => 'Produit ajouté au panier'
    ]);
    exit;
}

// Si quelqu'un essaie d'accéder au fichier directement ou sans ID
echo json_encode([
    'success' => false,
    'message' => 'Erreur : ID produit manquant'
]);