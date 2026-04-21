<?php
session_start();
require_once "baseDonne/db.php";

$response = ['items' => [], 'total' => 0];

if (isset($_SESSION['panier']) && !empty($_SESSION['panier'])) {
    $ids = array_keys($_SESSION['panier']);
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $produits = $stmt->fetchAll();

   foreach ($produits as $p) {
        $qte = $_SESSION['panier'][$p['id']];
        $sous_total = $p['prix'] * $qte;
        $response['total'] += $sous_total;
        
        $response['items'][] = [
            'id'    => $p['id'], // <--- IL MANQUAIT CETTE LIGNE ESSENTIELLE
            'nom'   => $p['nom'],
            'prix'  => number_format($p['prix'], 0, '', ' '),
            'image' => $p['image'],
            'qte'   => $qte
        ];
    }
}

echo json_encode($response);