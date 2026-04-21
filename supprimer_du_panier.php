<?php
session_start();
$response = ['success' => false, 'nouveauTotal' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produit_id'])) {
    $id = $_POST['produit_id'];

    // On s'assure que l'ID est bien traité comme la clé du panier
    if (isset($_SESSION['panier'])) {
        foreach ($_SESSION['panier'] as $key => $value) {
            if ($key == $id) { // Comparaison souple (==) au cas où l'un est string et l'autre int
                unset($_SESSION['panier'][$key]);
                $response['success'] = true;
                break;
            }
        }
    }

    if (isset($_SESSION['panier'])) {
        $response['nouveauTotal'] = array_sum($_SESSION['panier']);
    }
}

header('Content-Type: application/json');
echo json_encode($response);
exit();