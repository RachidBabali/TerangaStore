<?php
session_start();

/**
 * DECONNEXION PARTIELLE
 * On supprime uniquement les variables liées à l'identité de l'utilisateur.
 * On ne fait pas session_destroy() pour garder le panier ($_SESSION['panier']).
 */

// 1. On retire l'ID de l'utilisateur (le verrou de sécurité)
unset($_SESSION['user_id']);

// 2. On retire les informations d'affichage
unset($_SESSION['user_nom']);
unset($_SESSION['user_email']);

// 3. Si tu as défini un rôle (vendeur ou client)
if (isset($_SESSION['user_role'])) {
    unset($_SESSION['user_role']);
}

// Redirection immédiate vers la page d'accueil
header("Location: index.php");
exit();
?>