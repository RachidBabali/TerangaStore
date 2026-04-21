<?php
session_start();
require_once "../../baseDonne/db.php"; 

// 1. PROTECTION & PROFIL
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendeur') {
    header("Location: ../../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupération de l'ID réel du vendeur
$stmt = $pdo->prepare("SELECT * FROM vendeurs WHERE user_id = ?");
$stmt->execute([$user_id]);
$vendeur = $stmt->fetch();

if (!$vendeur) {
    die("Erreur : Profil vendeur introuvable.");
}

$v_id = $vendeur['id'];
$nom_boutique = $vendeur['nom_boutique'];

// --- 2. CALCULS DES CHIFFRES CLÉS (TEMPS RÉEL) ---

// Ventes Aujourd'hui
$stmt_today = $pdo->prepare("SELECT SUM(total) FROM commandes WHERE vendeur_id = ? AND statut = 'valider' AND DATE(created_at) = CURDATE()");
$stmt_today->execute([$v_id]);
$ventes_aujourdhui = $stmt_today->fetchColumn() ?: 0;

// Produits Actifs
$stmt_prod = $pdo->prepare("SELECT COUNT(*) FROM produits WHERE vendeur_id = ?");
$stmt_prod->execute([$v_id]);
$total_produits_actifs = $stmt_prod->fetchColumn();

// Commandes sur les 7 derniers jours
$stmt_7d = $pdo->prepare("SELECT COUNT(*) FROM commandes WHERE vendeur_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt_7d->execute([$v_id]);
$commandes_7j = $stmt_7d->fetchColumn();

// Clients Uniques
$stmt_clients = $pdo->prepare("SELECT COUNT(DISTINCT client_id) FROM commandes WHERE vendeur_id = ?");
$stmt_clients->execute([$v_id]);
$clients_uniques = $stmt_clients->fetchColumn();

// --- 3. DONNÉES POUR LES GRAPHIQUES ---

// Revenus des 7 derniers jours
$stmt_days = $pdo->prepare("
    SELECT DATE(created_at) as date_v, SUM(total) as total_v
    FROM commandes 
    WHERE vendeur_id = ? AND statut = 'valider'
    GROUP BY DATE(created_at) 
    ORDER BY DATE(created_at) ASC 
    LIMIT 7
");
$stmt_days->execute([$v_id]);
$data_days = $stmt_days->fetchAll(PDO::FETCH_ASSOC);

$labels_days = []; $totals_days = [];
foreach ($data_days as $row) {
    $labels_days[] = date("d M", strtotime($row['date_v']));
    $totals_days[] = $row['total_v'];
}

// Top 3 Produits (Best Sellers)
$stmt_best = $pdo->prepare("
    SELECT p.nom, SUM(c.quantite) as total_q
    FROM commandes c
    JOIN produits p ON c.produit_id = p.id
    WHERE c.vendeur_id = ? AND c.statut = 'valider'
    GROUP BY p.id
    ORDER BY total_q DESC
    LIMIT 3
");
$stmt_best->execute([$v_id]);
$data_best = $stmt_best->fetchAll(PDO::FETCH_ASSOC);

$labels_best = []; $totals_best = [];
foreach ($data_best as $row) {
    $labels_best[] = mb_strimwidth($row['nom'], 0, 15, "...");
    $totals_best[] = $row['total_q'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytique | <?= htmlspecialchars($nom_boutique); ?></title>
    <link rel="stylesheet" href="../../assets/css/header.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --bg-color: #f4f7fe;
            --card-bg: #ffffff;
            --text-main: #2d3436;
            --text-sub: #8b95a5;
            --color-1: #4e73df; --color-2: #1cc88a; --color-3: #f6c23e; --color-4: #e74a3b;
        }

        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-color); color: var(--text-main); margin: 0; padding-bottom: 50px; }
        
        .analytics-grid {
            max-width: 1400px;
            margin: 110px auto 0;
            padding: 0 20px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(78, 115, 223, 0.05);
            display: flex; align-items: center; gap: 20px;
        }

        .stat-icon {
            width: 55px; height: 55px; border-radius: 15px;
            display: flex; align-items: center; justify-content: center; font-size: 1.3rem;
        }
        .icon-blue { background: rgba(78,115,223,0.1); color: var(--color-1); }
        .icon-green { background: rgba(28,200,138,0.1); color: var(--color-2); }
        .icon-yellow { background: rgba(246,194,62,0.1); color: var(--color-3); }
        .icon-red { background: rgba(231,74,59,0.1); color: var(--color-4); }

        .stat-info h3 { margin: 0; font-size: 0.85rem; color: var(--text-sub); font-weight: 500; }
        .stat-info p { margin: 5px 0 0; font-size: 1.4rem; font-weight: 700; }

        .chart-section { grid-column: span 3; background: var(--card-bg); border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); }
        .donut-section { grid-column: span 1; background: var(--card-bg); border-radius: 20px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.02); }

        .chart-header h2 { margin: 0; font-size: 1.1rem; font-weight: 600; }
        .chart-subtitle { color: var(--text-sub); font-size: 0.8rem; }

        @media (max-width: 1024px) { .analytics-grid { grid-template-columns: repeat(2, 1fr); } .chart-section, .donut-section { grid-column: span 2; } }
        @media (max-width: 600px) { .analytics-grid { grid-template-columns: 1fr; } .chart-section, .donut-section { grid-column: span 1; } }
    </style>
</head>
<body>

<?php include '../../includes/header.php'; ?>

<div class="analytics-grid">
    
    <div class="stat-card">
        <div class="stat-icon icon-blue"><i class="fa-solid fa-coins"></i></div>
        <div class="stat-info">
            <h3>Ventes Aujourd'hui</h3>
            <p><?= number_format($ventes_aujourdhui, 0, '.', ' '); ?> <small>FC</small></p> 
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon icon-green"><i class="fa-solid fa-layer-group"></i></div>
        <div class="stat-info">
            <h3>Produits en Ligne</h3>
            <p><?= $total_produits_actifs; ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon icon-yellow"><i class="fa-solid fa-truck-fast"></i></div>
        <div class="stat-info">
            <h3>Commandes (7j)</h3>
            <p><?= $commandes_7j; ?></p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon icon-red"><i class="fa-solid fa-user-tag"></i></div>
        <div class="stat-info">
            <h3>Clients Uniques</h3>
            <p><?= $clients_uniques; ?></p>
        </div>
    </div>

    <div class="chart-section">
        <div class="chart-header">
            <h2>Évolution des Revenus</h2>
            <p class="chart-subtitle">Analyse basée sur les commandes validées</p>
        </div>
        <canvas id="revenusChart" height="110"></canvas>
    </div>

    <div class="donut-section">
        <div class="chart-header">
            <h2>Best Sellers</h2>
        </div>
        <div style="position: relative; margin-top: 20px;">
            <canvas id="bestSellersChart"></canvas>
        </div>
    </div>

</div>

<script>
    Chart.defaults.font.family = "'Poppins', sans-serif";
    Chart.defaults.color = '#8b95a5';

    // Graphique Courbe
    const ctxL = document.getElementById('revenusChart').getContext('2d');
    let grad = ctxL.createLinearGradient(0, 0, 0, 400);
    grad.addColorStop(0, 'rgba(78, 115, 223, 0.15)');
    grad.addColorStop(1, 'rgba(78, 115, 223, 0)');

    new Chart(ctxL, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels_days); ?>,
            datasets: [{
                label: 'FCFA',
                data: <?= json_encode($totals_days); ?>,
                borderColor: '#4e73df',
                backgroundColor: grad,
                fill: true,
                tension: 0.4,
                pointRadius: 3
            }]
        },
        options: { plugins: { legend: { display: false } } }
    });

    // Graphique Donut
    const ctxD = document.getElementById('bestSellersChart').getContext('2d');
    new Chart(ctxD, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($labels_best); ?>,
            datasets: [{
                data: <?= json_encode($totals_best); ?>,
                backgroundColor: ['#4e73df', '#1cc88a', '#f6c23e'],
                borderWidth: 0
            }]
        },
        options: { cutout: '75%', plugins: { legend: { position: 'bottom' } } }
    });
</script>

</body>
</html>