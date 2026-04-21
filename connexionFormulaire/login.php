<?php
session_start();
require_once "../baseDonne/db.php";

/**
 * CONFIGURATION DE L'ADMIN (HORS BASE DE DONNÉES)
 * On définit l'accès ici pour qu'il soit indépendant de MySQL.
 */
$ADMIN_EMAIL = "admin@babali.com";
$ADMIN_PASSWORD_PLUIRE = "admin123"; // Ton mot de passe en clair pour le test

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Nettoyage des entrées
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Vérification des champs vides
    if (empty($email) || empty($password)) {
        echo "<script>alert('Veuillez remplir tous les champs'); window.history.back();</script>";
        exit();
    }
 
    // --- ÉTAPE 1 : VÉRIFICATION DE L'ADMIN (PRIORITAIRE) ---
    if ($email === $ADMIN_EMAIL && $password === $ADMIN_PASSWORD_PLUIRE) {
        $_SESSION['user_id'] = 0; // ID spécial pour l'admin
        $_SESSION['user_nom'] = "Rachid Admin";
        $_SESSION['role'] = 'admin';

 header("Location: ../actions/admin/dashboard_admin.php");
        exit();
    }

    // --- ÉTAPE 2 : SI CE N'EST PAS L'ADMIN, ON CHERCHE EN BDD ---
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // On vérifie si l'utilisateur existe en BDD et si le MDP est haché correctement
        if ($user && password_verify($password, $user['password'])) {
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['role'] = $user['role']; 

            // Redirection selon le rôle trouvé en BDD
            switch ($_SESSION['role']) {
                case 'vendeur':
                    header("Location: ../actions/vendeur/dashboard_vendeur.php");
                    break;
                case 'client':
                    header("Location: ../index.php");
                    break;
                default:
                    header("Location: ../index.php");
                    break;
            }
            exit();

        } else {
            // Si on arrive ici, c'est que ni l'admin ni la BDD n'ont reconnu les accès
            echo "<script>alert('Email ou mot de passe incorrect'); window.history.back();</script>";
            exit();
        }

    } catch (PDOException $e) {
        // En cas d'erreur avec la base de données
        die("Erreur de connexion à la base de données : " . $e->getMessage());
    }
}
?>