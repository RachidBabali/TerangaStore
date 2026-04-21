<?php
include '../../baseDonne/db.php';
session_start();

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // 1. On récupère d'abord le nom de l'image pour la supprimer du dossier
    $stmt = $pdo->prepare("SELECT image FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if ($product) {
        $image_path = "../../uploads/" . $product['image'];
        if (file_exists($image_path) && !empty($product['image'])) {
            unlink($image_path); // Supprime le fichier physique
        }

        // 2. On supprime la ligne dans la base de données
        $delete = $pdo->prepare("DELETE FROM produits WHERE id = ?");
        $delete->execute([$id]);
    }
}

// Redirection vers le dashboard
header("Location: dashboard_vendeur.php");
exit();