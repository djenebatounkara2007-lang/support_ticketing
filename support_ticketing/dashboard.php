<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Récupérer les variables de session avec valeurs par défaut
$user_id = $_SESSION['user_id'] ?? 0;
$user_role = $_SESSION['user_role'] ?? 'user';
$user_name = $_SESSION['user_name'] ?? 'Utilisateur';

// Si le rôle n'est pas défini, le récupérer depuis la base de données
if(!isset($_SESSION['user_role'])) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if($user) {
        $user_role = $user['role'];
        $_SESSION['user_role'] = $user_role;
    }
}

// Compter les notifications non lues
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user_id]);
$unread_notifications = $stmt->fetchColumn();

// Statistiques selon le rôle
if($user_role == 'user') {
    // Stats pour utilisateur standard
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats['total'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ? AND status IN ('new', 'open', 'in_progress', 'waiting_user')");
    $stmt->execute([$user_id]);
    $stats['open'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ? AND status = 'in_progress'");
    $stmt->execute([$user_id]);
    $stats['in_progress'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ? AND status = 'resolved'");
    $stmt->execute([$user_id]);
    $stats['resolved'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ? AND status = 'closed'");
    $stmt->execute([$user_id]);
    $stats['closed'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ? AND priority = 'critical' AND status != 'closed'");
    $stmt->execute([$user_id]);
    $stats['critical'] = $stmt->fetchColumn();

    // Tickets récents de l'utilisateur (tri par dernière mise à jour)
    $stmt = $pdo->prepare("
        SELECT * FROM tickets
        WHERE user_id = ?
        ORDER BY updated_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_tickets = $stmt->fetchAll();

} else {
    // Stats pour technicien et admin
    $stats['total'] = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
    $stats['open'] = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('new', 'open', 'waiting_user')")->fetchColumn();
    $stats['in_progress'] = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'in_progress'")->fetchColumn();
    $stats['resolved'] = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'resolved'")->fetchColumn();
    $stats['closed'] = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'closed'")->fetchColumn();
    $stats['critical'] = $pdo->query("SELECT COUNT(*) FROM tickets WHERE priority = 'critical' AND status != 'closed'")->fetchColumn();

    // Tickets assignés au technicien
    if($user_role == 'technician') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status != 'closed'");
        $stmt->execute([$user_id]);
        $stats['my_tickets'] = $stmt->fetchColumn();
    }

    // Tickets récents (tous) triés par dernière mise à jour
    $recent_tickets = $pdo->query("
        SELECT t.*, u.fullname as user_name
        FROM tickets t
        JOIN users u ON t.user_id = u.id
        ORDER BY t.updated_at DESC
        LIMIT 10
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Support Technique</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fb;
        }

        /* Navbar améliorée */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 12px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo a {
            color: white;
            text-decoration: none;
            font-size: 22px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            letter-spacing: -0.5px;
        }

        .logo i {
            font-size: 28px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
        }

        .user-details {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .user-name {
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .user-role {
            background: rgba(255,255,255,0.25);
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 11px;
            color: white;
            margin-top: 2px;
        }

        .logout-btn {
            background: rgba(255,255,255,0.15);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 18px;
            border-radius: 30px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 32px;
        }

        /* Page title */
        .page-title {
            margin-bottom: 32px;
        }

        .page-title h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1a1a2e;
        }

        .page-title p {
            color: #666;
            margin-top: 8px;
        }

        /* Stats cards améliorées */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            text-align: center;
            border: 1px solid rgba(0,0,0,0.03);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.12);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
        }

        .stat-icon i {
            font-size: 26px;
            color: white;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: #1a1a2e;
        }

        .stat-label {
            font-size: 13px;
            color: #888;
            margin-top: 8px;
            font-weight: 500;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            margin-bottom: 32px;
            border: 1px solid rgba(0,0,0,0.03);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid #f0f0f0;
        }

        .card-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .card-header i {
            color: #667eea;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102,126,234,0.4);
        }

        .btn-outline {
            background: transparent;
            border: 1.5px solid #667eea;
            color: #667eea;
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-outline:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }

        .notification-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            margin-left: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 14px 8px;
            color: #666;
            font-weight: 600;
            font-size: 13px;
            border-bottom: 1px solid #f0f0f0;
        }

        td {
            padding: 14px 8px;
            border-bottom: 1px solid #f5f5f5;
            font-size: 14px;
        }

        tr:hover {
            background: #fafafa;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-low { background: #e8f5e9; color: #2e7d32; }
        .badge-medium { background: #fff3e0; color: #ed6c02; }
        .badge-high { background: #fbe9e7; color: #d84315; }
        .badge-critical { background: #ffebee; color: #c62828; }

        .status-new { background: #e3f2fd; color: #1565c0; }
        .status-open { background: #e8f5e9; color: #2e7d32; }
        .status-in_progress { background: #fff3e0; color: #ed6c02; }
        .status-waiting_user { background: #f3e5f5; color: #7b1fa2; }
        .status-resolved { background: #e0f2f1; color: #00695c; }
        .status-closed { background: #eceff1; color: #546e7a; }

        .alert-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #e8eaf6 100%);
            padding: 16px 20px;
            border-radius: 14px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            border-left: 4px solid #667eea;
        }

        .alert-info i {
            font-size: 20px;
            color: #667eea;
        }

        .flex-between {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .mt-4 {
            margin-top: 16px;
        }

        .text-center {
            text-align: center;
        }

        @media (max-width: 768px) {
            .container { padding: 16px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
            .stat-card { padding: 16px; }
            .stat-value { font-size: 24px; }
            .user-details { display: none; }
            .navbar { padding: 12px 20px; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">
            <a href="dashboard.php">
                <i class="fas fa-ticket-alt"></i>
                <span>Support Technique</span>
            </a>
        </div>
        <div class="user-info">
            <div class="user-details">
                <span class="user-name"><i class="fas fa-user-circle"></i> <?= htmlspecialchars($user_name) ?></span>
                <span class="user-role">
                    <?php
                        if($user_role == 'admin') echo 'Administrateur';
                        elseif($user_role == 'technician') echo 'Technicien';
                        else echo 'Utilisateur';
                    ?>
                </span>
            </div>
            <div class="user-avatar">
                <?= strtoupper(substr($user_name, 0, 1)) ?>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> <span>Déconnexion</span>
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="page-title">
            <h1>Tableau de bord</h1>
            <p>Bienvenue <?= htmlspecialchars($user_name) ?>, voici l'activité récente de votre plateforme de support.</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-ticket-alt"></i></div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total tickets</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-value"><?= $stats['open'] ?></div>
                <div class="stat-label">Tickets ouverts</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-spinner"></i></div>
                <div class="stat-value"><?= $stats['in_progress'] ?? 0 ?></div>
                <div class="stat-label">En cours</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                <div class="stat-value"><?= $stats['resolved'] ?? 0 ?></div>
                <div class="stat-label">Résolus</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><?= $stats['closed'] ?></div>
                <div class="stat-label">Fermés</div>
            </div>
            <?php if($user_role != 'user'): ?>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-value"><?= $stats['critical'] ?></div>
                <div class="stat-label">Critiques</div>
            </div>
            <?php endif; ?>
        </div>

        <?php if($user_role != 'user' && isset($stats['my_tickets'])): ?>
        <div class="alert-info">
            <i class="fas fa-tasks"></i>
            <span>Vous avez <strong><?= $stats['my_tickets'] ?></strong> ticket(s) assigné(s) en attente de traitement.</span>
        </div>
        <?php endif; ?>

        <!-- Actions rapides -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Actions rapides</h3>
                <i class="fas fa-ellipsis-h"></i>
            </div>
            <div class="flex-between" style="flex-wrap: wrap; gap: 10px;">
                <a href="tickets/create.php" class="btn-primary"><i class="fas fa-plus"></i> Nouveau ticket</a>
                <a href="tickets/list.php" class="btn-outline"><i class="fas fa-list"></i> Mes tickets</a>
                <?php if($user_role != 'user'): ?>
                <a href="tickets/list.php?all=1" class="btn-outline"><i class="fas fa-eye"></i> Tous les tickets</a>
                <?php endif; ?>
                <?php if($user_role == 'admin'): ?>
                <a href="users/list.php" class="btn-outline"><i class="fas fa-users"></i> Gérer utilisateurs</a>
                <?php endif; ?>
                <a href="statistiques.php" class="btn-outline"><i class="fas fa-chart-line"></i> Statistiques</a>
                <a href="reports/index.php" class="btn-outline"><i class="fas fa-file-alt"></i> Rapports</a>
                <a href="notifications/list.php" class="btn-outline">
                    <i class="fas fa-bell"></i> Notifications
                    <?php if($unread_notifications > 0): ?>
                        <span class="notification-badge"><?= $unread_notifications ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>

        <!-- Tickets récents (mis à jour récemment) -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Tickets récemment mis à jour</h3>
                <a href="tickets/list.php" class="btn-outline" style="padding: 4px 12px; font-size: 12px;">Voir tout →</a>
            </div>
            <?php if(empty($recent_tickets)): ?>
                <div class="text-center" style="padding: 40px; color: #888;">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 16px; display: block;"></i>
                    Aucun ticket pour le moment
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>N° ticket</th>
                            <th>Titre</th>
                            <?php if($user_role != 'user'): ?><th>Auteur</th><?php endif; ?>
                            <th>Priorité</th>
                            <th>Statut</th>
                            <th>Dernière MAJ</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_tickets as $ticket): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($ticket['ticket_number']) ?></code></td>
                            <td><?= htmlspecialchars(substr($ticket['title'], 0, 40)) ?>...</td>
                            <?php if($user_role != 'user'): ?>
                            <td><?= htmlspecialchars($ticket['user_name'] ?? 'N/A') ?></td>
                            <?php endif; ?>
                            <td>
                                <span class="badge badge-<?= $ticket['priority'] ?>">
                                    <?= ucfirst($ticket['priority']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge status-<?= str_replace('_', '', $ticket['status']) ?>">
                                    <?= str_replace('_', ' ', $ticket['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($ticket['updated_at'])) ?></td>
                            <td>
                                <a href="tickets/view.php?id=<?= $ticket['id'] ?>" class="btn-outline" style="padding: 4px 12px; font-size: 12px;">
                                    <i class="fas fa-eye"></i> Voir
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
