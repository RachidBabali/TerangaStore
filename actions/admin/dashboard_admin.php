<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../baseDonne/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../connexionFormulaire/login.php");
    exit();
}

$nom_admin = $_SESSION['user_nom'] ?? 'babali';

try {
    // 1. Nombre de clients (Table 'clients')
    $total_clients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();

    // 2. Chiffre d'affaires (Table 'commandes', Colonne 'total', Statut 'valider')
    $total_ventes = $pdo->query("SELECT SUM(total) FROM commandes WHERE statut = 'valider'")->fetchColumn() ?: 0;

    // 3. Articles en stock (Table 'produits', Colonne 'stock')
    // Vérifie si la colonne s'appelle 'stock' ou 'quantite' dans la table produits
    $total_stock = $pdo->query("SELECT SUM(stock) FROM produits")->fetchColumn() ?: 0;

    // 4. Alertes Stock
    $rupture_stock = $pdo->query("SELECT COUNT(*) FROM produits WHERE stock <= 5")->fetchColumn();

    // 5. Top 5 Meilleurs Clients (Basé sur la colonne 'nom_client' directement dans 'commandes')
    $query_clients = "
        SELECT nom_client as nom, MAX(created_at) as derniere_commande, SUM(total) as total_depense
        FROM commandes
        WHERE statut = 'valider'
        GROUP BY nom_client
        ORDER BY total_depense DESC
        LIMIT 5";
    $meilleurs_clients = $pdo->query($query_clients)->fetchAll(PDO::FETCH_ASSOC);

    // 6. Données du Graphique (7 derniers jours)
    $query_chart = "
        SELECT DATE_FORMAT(created_at, '%a') as jour, SUM(total) as total 
        FROM commandes 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
        AND statut = 'valider'
        GROUP BY DATE(created_at) 
        ORDER BY created_at ASC";
    $chart_data = $pdo->query($query_chart)->fetchAll(PDO::FETCH_ASSOC);

    $labels = [];
    $data_values = [];
    foreach($chart_data as $row) {
        $labels[] = $row['jour'];
        $data_values[] = $row['total'];
    }

} catch (Exception $e) {
    die("Erreur SQL : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerangaStore - Dashboard Premium</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/dashboard_admin.css">
    <link rel="stylesheet" href="../../assets/css/sidebar_admin.css">
</head>
<body>

    <?php include '../../includes/sidebar_admin.php'; ?>

    <main class="main-content-vendeur"> 
        <header class="top-header">
            <div class="header-left">
                <h1>Tableau de bord</h1>
                <p>Bienvenue <strong><?php echo htmlspecialchars($nom_admin); ?></strong> ! Supervise tes ventes et tes stocks.</p>
            </div>
            
            <div class="header-right">
                <div class="header-icons">
                    <div class="icon-item"><i class="far fa-bell"></i><span class="badge red">5</span></div>
                </div>
                <div class="user-block">
                    <img src="../../assets/img/rachid_avatar.jpg" alt="Admin" class="user-avatar" onerror="this.src='https://ui-avatars.com/api/?name=Rachid&background=7c3aed&color=fff'">
                    <span class="user-name">Admin <?php echo htmlspecialchars($nom_admin); ?></span>
                </div>
            </div>
        </header>

        <section class="stats-row">
            <div class="kpi-card glass">
                <div class="kpi-icon-wrapper blue"><i class="fas fa-users"></i></div>
                <div class="kpi-info">
                    <p class="kpi-title">Clients actifs</p>
                    <h3 class="kpi-value"><?php echo number_format($total_clients); ?></h3>
                    <p class="kpi-trend up"><i class="fas fa-arrow-up"></i> Live</p>
                </div>
            </div>
            
            <div class="kpi-card glass">
                <div class="kpi-icon-wrapper green"><i class="fas fa-wallet"></i></div>
                <div class="kpi-info">
                    <p class="kpi-title">Ventes totales</p>
                    <h3 class="kpi-value"><?php echo number_format($total_ventes, 0, ',', ' '); ?> F</h3>
                    <p class="kpi-trend up"><i class="fas fa-chart-line"></i> Global</p>
                </div>
            </div>
            
            <div class="kpi-card glass">
                <div class="kpi-icon-wrapper orange"><i class="fas fa-box-open"></i></div>
                <div class="kpi-info">
                    <p class="kpi-title">Articles en Stock</p>
                    <h3 class="kpi-value"><?php echo number_format($total_stock); ?></h3>
                    <p class="kpi-trend">Totalité</p>
                </div>
            </div>
            
            <div class="kpi-card glass">
                <div class="kpi-icon-wrapper red"><i class="fas fa-triangle-exclamation"></i></div>
                <div class="kpi-info">
                    <p class="kpi-title">Alertes Stock</p>
                    <h3 class="kpi-value" style="color: #ff4757;"><?php echo $rupture_stock; ?></h3>
                    <p class="kpi-trend" style="color: #ff4757;">Critique</p>
                </div>
            </div>
        </section>

        <div class="dashboard-data-grid">
            <article class="data-card glass span-2-col">
                <div class="card-header">
                    <h4>Tendance des revenus (7j)</h4>
                    <span class="stat-highlight">En direct</span>
                </div>
                <div style="height: 250px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </article>

            <article class="data-card glass span-2-col">
                <div class="card-header">
                    <h4>Top 5 Meilleurs Clients</h4>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Nom Client</th>
                            <th>Dernière Commande</th>
                            <th>Chiffre d'Affaire</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($meilleurs_clients)): ?>
                            <tr><td colspan="3" align="center">Aucune donnée</td></tr>
                        <?php else: ?>
                            <?php foreach ($meilleurs_clients as $client): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($client['nom']); ?></strong></td>
                                <td><?php echo date('d M Y', strtotime($client['derniere_commande'])); ?></td>
                                <td class="money-text"><?php echo number_format($client['total_depense'], 0, ',', ' '); ?> F</td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </article>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const ctx = document.getElementById('revenueChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($labels); ?>, // Labels auto
                    datasets: [{
                        label: 'Revenus (F)',
                        data: <?php echo json_encode($data_values); ?>, // Data auto
                        borderColor: '#7c3aed',
                        backgroundColor: 'rgba(124, 58, 237, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true } }
                }
            });
        });
    </script>
</body>
</html>