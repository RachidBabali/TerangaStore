<?php
include '../../baseDonne/db.php';
session_start();

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
$stmt->execute([$id]);
$produit = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = $_POST['nom'];
    $prix = $_POST['prix'];
    $stock = $_POST['stock'];

    $update = $pdo->prepare("UPDATE produits SET nom = ?, prix = ?, stock = ? WHERE id = ?");
    $update->execute([$nom, $prix, $stock, $id]);

    header("Location: dashboard_vendeur.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="../../assets/css/modifier_produit.css">

    <title>Modifier <?= htmlspecialchars($produit['nom']) ?> | BABALI</title>
    </head>
<body>

<div class="form-container">
    <h2>Modifier le produit</h2>
    
    <form method="POST" style="display: flex; flex-direction: column;">
        
        <div class="input-group">
            <label for="nom">Nom du produit</label>
            <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($produit['nom']) ?>" required placeholder="Ex: iPhone 15 Pro">
        </div>

        <div class="input-group">
            <label for="prix">Prix (FCFA)</label>
            <input type="number" id="prix" name="prix" value="<?= $produit['prix'] ?>" required>
        </div>

        <div class="input-group">
            <label for="stock">Quantité en stock</label>
            <input type="number" id="stock" name="stock" value="<?= $produit['stock'] ?>" required>
        </div>

        <button type="submit" class="btn-save">
            Enregistrer les modifications
        </button>
        
        <a href="dashboard_vendeur.php" class="btn-cancel">Annuler et revenir</a>
    </form>
</div>

</body>
</html>