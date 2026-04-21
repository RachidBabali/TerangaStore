<?php
session_start();
require_once "../../baseDonne/db.php";

// 1. PROTECTION : On vérifie si c'est bien un vendeur
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendeur') {
    header("Location: ../../index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // On récupère l'ID du vendeur (celui de la table 'vendeurs')
    $user_id = $_SESSION['user_id'];
    $stmtVendeur = $pdo->prepare("SELECT id FROM vendeurs WHERE user_id = ?");
    $stmtVendeur->execute([$user_id]);
    $vendeur = $stmtVendeur->fetch();

    if (!$vendeur) {
        die("Erreur : Compte vendeur non configuré.");
    }

    $vendeur_id_reel = $vendeur['id']; // C'est cet ID qu'on mettra dans la table produits
    $nom = htmlspecialchars($_POST['nom']);
    $desc = htmlspecialchars($_POST['description']);
    $prix = floatval($_POST['prix']);
    $stock = intval($_POST['stock']);

    // 2. GESTION DE L'IMAGE
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        
        // On génère un nom unique pour éviter d'écraser une image existante
        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $nouveauNomImage = time() . "_" . bin2hex(random_bytes(5)) . "." . $extension;
        
        $target = "../../uploads/" . $nouveauNomImage;

        // On vérifie si le dossier uploads existe, sinon on le crée
        if (!is_dir("../../uploads/")) {
            mkdir("../../uploads/", 0777, true);
        }

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            
            // 3. INSERTION EN BDD
            $sql = "INSERT INTO produits (nom, description, prix, stock, image, vendeur_id) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([$nom, $desc, $prix, $stock, $nouveauNomImage, $vendeur_id_reel])) {
                // Succès ! On redirige vers le dashboard
                header("Location: ../../actions/vendeur/dashboard_vendeur.php?msg=produit_ajoute");
                exit();
            } else {
                echo "Erreur SQL : Impossible d'enregistrer le produit.";
            }
        } else {
            echo "Erreur : Impossible de déplacer l'image vers le dossier uploads.";
        }
    } else {
        echo "Erreur : Veuillez choisir une image valide.";
    }
}