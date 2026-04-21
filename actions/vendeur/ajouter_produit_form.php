<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Produit | BABALI</title>
    <link rel="stylesheet" href="../../assets/css/ajouter_produit_from.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="form-wrapper">
    <div class="form-container">
        <div class="form-header">
            <i class="fa-solid fa-box-open"></i>
            <h2>Nouveau Produit</h2>
            <p>Remplissez les informations pour mettre votre article en ligne.</p>
        </div>

        <form action="../../actions/vendeur/ajouter_produit.php" method="POST" enctype="multipart/form-data">
            
            <div class="input-group">
                <label><i class="fa-solid fa-tag"></i> Nom du produit</label>
                <input type="text" name="nom" placeholder="Ex: Chaussures de sport Nike" required>
            </div>

            <div class="input-group">
                <label><i class="fa-solid fa-align-left"></i> Description</label>
                <textarea name="description" placeholder="Décrivez les caractéristiques de votre produit..." rows="4"></textarea>
            </div>

            <div class="input-row">
                <div class="input-group">
                    <label><i class="fa-solid fa-money-bill-wave"></i> Prix (FCFA)</label>
                    <input type="number" name="prix" placeholder="0.00" required>
                </div>
                <div class="input-group">
                    <label><i class="fa-solid fa-layer-group"></i> Stock</label>
                    <input type="number" name="stock" placeholder="Quantité" required>
                </div>
            </div>

            <div class="input-group">
                <label><i class="fa-solid fa-image"></i> Image du produit</label>
                <div class="file-upload">
                    <input type="file" name="image" id="imgInput" accept="image/*" required>
                    <div class="upload-content">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>Cliquez pour choisir une photo</span>
                    </div>
                    <img id="preview" src="#" alt="Aperçu" style="display:none;">
                </div>
            </div>

            <div class="form-actions">
                <a href="dashboard_vendeur.php" class="btn-cancel">Annuler</a>
                <button type="submit" class="btn-submit">Mettre en vente</button>
            </div>

        </form>
    </div>
</div>

<script>
    // Petit script pour l'aperçu de l'image
    const imgInput = document.getElementById('imgInput');
    const preview = document.getElementById('preview');
    const uploadContent = document.querySelector('.upload-content');

    imgInput.onchange = evt => {
        const [file] = imgInput.files;
        if (file) {
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
            uploadContent.style.display = 'none';
        }
    }
</script>

</body>
</html>