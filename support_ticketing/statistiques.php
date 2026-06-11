<?php
session_start();
require_once 'config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_role = $_SESSION['user_role'] ?? 'user';
$user_id = $_SESSION['user_id'];

// Récupérer les statistiques
$stats = [];

// Tickets par statut
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count
    FROM tickets
    GROUP BY status
");
$stats['by_status'] = $stmt->fetchAll();

// Tickets par priorité
$stmt = $pdo->query("
    SELECT priority, COUNT(*) as count
    FROM tickets
    GROUP BY priority
");
$stats['by_priority'] = $stmt->fetchAll();

// Évolution par mois (derniers 6 mois)
$stmt = $pdo->query("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM tickets
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");
$stats['by_month'] = $stmt->fetchAll();

// Tickets par utilisateur (top 5)
$stmt = $pdo->query("
    SELECT u.fullname, COUNT(t.id) as count
    FROM users u
    LEFT JOIN tickets t ON u.id = t.user_id
    GROUP BY u.id
    ORDER BY count DESC
    LIMIT 5
");
$stats['by_user'] = $stmt->fetchAll();

// Temps moyen de résolution (en heures)
$stmt = $pdo->query("
    SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as avg_hours
    FROM tickets
    WHERE status = 'closed' OR status = 'resolved'
");
$avg_resolution = $stmt->fetchColumn();

// Tickets créés aujourd'hui
$stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE DATE(created_at) = CURDATE()");
$stats['today'] = $stmt->fetchColumn();

// Tickets créés cette semaine
$stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE YEARWEEK(created_at) = YEARWEEK(NOW())");
$stats['this_week'] = $stmt->fetchColumn();

// Tickets créés ce mois
$stmt = $pdo->query("SELECT COUNT(*) FROM tickets WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
$stats['this_month'] = $stmt->fetchColumn();

// Total tickets
$stats['total'] = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();

// Taux de résolution
$resolved = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('resolved', 'closed')")->fetchColumn();
$stats['resolution_rate'] = $stats['total'] > 0 ? round(($resolved / $stats['total']) * 100, 2) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Support Technique</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 16px 32px; display: flex; justify-content: space-between; align-items: center; }
        .logo a { color: white; text-decoration: none; font-size: 20px; font-weight: 700; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-name { color: white; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; }
        .container { max-width: 1400px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 24px; }
        .card-header { margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #f0f0f0; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); height: 100%; }
        .stat-value { font-size: 32px; font-weight: bold; color: #667eea; }
        .stat-label { color: #666; margin-top: 8px; }
        .sidebar { background: white; min-height: calc(100vh - 56px); box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
        .sidebar .nav-link { color: #4a5568; padding: 12px 20px; border-radius: 10px; margin: 5px 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #667eea; color: white; }
        .sidebar .nav-link i { margin-right: 10px; width: 20px; }
        canvas { max-height: 300px; width: 100%; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><a href="dashboard.php">📋 Support Technique</a></div>
        <div class="user-info">
            <span class="user-name">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="logout.php" class="logout-btn">🚪 Déconnexion</a>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0">
                <div class="sidebar">
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                        <a class="nav-link" href="tickets/list.php"><i class="fas fa-ticket-alt"></i> Tickets</a>
                        <?php if($user_role != 'user'): ?>
                        <a class="nav-link active" href="statistiques.php"><i class="fas fa-chart-line"></i> Statistiques</a>
                        <?php endif; ?>
                        <?php if($user_role == 'admin'): ?>
                        <a class="nav-link" href="users/list.php"><i class="fas fa-users"></i> Utilisateurs</a>
                        <?php endif; ?>
                        <a class="nav-link" href="notifications/list.php"><i class="fas fa-bell"></i> Notifications</a>
                    </nav>
                </div>
            </div>

            <!-- Main content -->
            <div class="col-md-10 p-4">
                <h1 class="mb-4"><i class="fas fa-chart-line"></i> Statistiques</h1>

                <!-- Cartes de statistiques -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value"><?= $stats['total'] ?></div>
                            <div class="stat-label">Total tickets</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value"><?= $stats['today'] ?></div>
                            <div class="stat-label">Aujourd'hui</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value"><?= $stats['this_week'] ?></div>
                            <div class="stat-label">Cette semaine</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value"><?= $stats['this_month'] ?></div>
                            <div class="stat-label">Ce mois</div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value"><?= $stats['resolution_rate'] ?>%</div>
                            <div class="stat-label">Taux de résolution</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value"><?= round($avg_resolution ?: 0, 2) ?> h</div>
                            <div class="stat-label">Temps moyen de résolution</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="stat-value"><?= count($stats['by_user']) ?></div>
                            <div class="stat-label">Utilisateurs actifs</div>
                        </div>
                    </div>
                </div>

                <!-- Graphiques -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-pie"></i> Tickets par statut</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="statusChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-pie"></i> Tickets par priorité</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="priorityChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-line"></i> Évolution des tickets (6 derniers mois)</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="evolutionChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if($user_role != 'user'): ?>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-users"></i> Top 5 utilisateurs par tickets</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr><th>Utilisateur</th><th>Nombre de tickets</th><th>%</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($stats['by_user'] as $user): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($user['fullname']) ?></td>
                                                <td><?= $user['count'] ?></td>
                                                <td><?= $stats['total'] > 0 ? round(($user['count'] / $stats['total']) * 100, 2) : 0 ?>%</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Graphique des statuts
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach($stats['by_status'] as $s) echo "'" . ucfirst(str_replace('_', ' ', $s['status'])) . "', "; ?>],
                datasets: [{
                    data: [<?php foreach($stats['by_status'] as $s) echo $s['count'] . ", "; ?>],
                    backgroundColor: ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b', '#fa709a']
                }]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });

        // Graphique des priorités
        const priorityCtx = document.getElementById('priorityChart').getContext('2d');
        new Chart(priorityCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach($stats['by_priority'] as $p) echo "'" . ucfirst($p['priority']) . "', "; ?>],
                datasets: [{
                    data: [<?php foreach($stats['by_priority'] as $p) echo $p['count'] . ", "; ?>],
                    backgroundColor: ['#28a745', '#ffc107', '#fd7e14', '#dc3545']
                }]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });

        // Graphique d'évolution
        const evolutionCtx = document.getElementById('evolutionChart').getContext('2d');
        new Chart(evolutionCtx, {
            type: 'line',
            data: {
                labels: [<?php foreach($stats['by_month'] as $m) echo "'" . date('M Y', strtotime($m['month'] . '-01')) . "', "; ?>],
                datasets: [{
                    label: 'Tickets créés',
                    data: [<?php foreach($stats['by_month'] as $m) echo $m['count'] . ", "; ?>],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102,126,234,0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { responsive: true, maintainAspectRatio: true }
        });
    </script>
</body>
</html>
