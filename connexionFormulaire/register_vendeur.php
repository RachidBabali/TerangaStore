<?php
session_start();
require_once "../baseDonne/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Récupération des données du formulaire (Exactement comme tes "name" HTML)
    $nom_boutique    = trim($_POST['nom_boutique']);
    $nom_responsable = trim($_POST['nom_responsable']);
    $email           = trim($_POST['email']);
    $password        = $_POST['password'];
    $telephone       = trim($_POST['telephone']);
    $identite        = trim($_POST['identite']);

    // 2. Gestion de l'upload de la photo
    $photo_name = "default.png"; 
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $img_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        // On crée un nom unique pour éviter les doublons
        $photo_name = time() . "_vendeur." . $img_extension;
        
        // Déplacement du fichier vers le dossier uploads
        move_uploaded_file($_FILES['photo']['tmp_name'], "../uploads/" . $photo_name);
    }

    // 3. Hashage du mot de passe
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        // --- ÉTAPE A : Insertion dans la table 'users' (Cœur du système) ---
        $stmtUser = $pdo->prepare("INSERT INTO users (nom, email, telephone, password, role) VALUES (?, ?, ?, ?, 'vendeur')");
        $stmtUser->execute([$nom_responsable, $email, $telephone, $hashed_password]);
        
        // On récupère l'ID pour lier les deux tables
        $user_id = $pdo->lastInsertId();

        // --- ÉTAPE B : Insertion dans ta nouvelle table 'vendeurs' ---
        // Les colonnes correspondent mtn exactement à tes variables
        $sqlVendeur = "INSERT INTO vendeurs (user_id, email, password, nom_boutique, nom_responsable, telephone, identite, photo) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmtVendeur = $pdo->prepare($sqlVendeur);
        $stmtVendeur->execute([
            $user_id,
            $email,
            $hashed_password,
            $nom_boutique,
            $nom_responsable,
            $telephone,
            $identite,
            $photo_name
        ]);

       // Test de redirection forcée
$pdo->commit();

        // 3. Initialisation de la Session
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_nom'] = $nom_boutique;
        $_SESSION['role'] = 'vendeur';

        // 4. Redirection (On utilise le chemin relatif qui fonctionne avec ton arborescence)
        header("Location: ../actions/vendeur/dashboard_vendeur.php");
        exit();

    } catch (PDOException $e) {
        // En cas d'erreur, on annule tout
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Erreur lors de l'inscription : " . $e->getMessage());
    }
}