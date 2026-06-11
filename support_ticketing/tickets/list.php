<?php
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Récupération des paramètres de filtre
$search = trim($_GET['search'] ?? '');
$status_filter = $_GET['status'] ?? 'all';
$priority_filter = $_GET['priority'] ?? 'all';
$user_filter = $_GET['user'] ?? 'all';
$sort = $_GET['sort'] ?? 'created_desc';

// Construction de la requête
$sql = "
    SELECT t.*, u.fullname as user_name, a.fullname as assigned_name
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN users a ON t.assigned_to = a.id
    WHERE 1=1
";
$params = [];

// Filtre par rôle (utilisateur ne voit que ses tickets)
if($user_role == 'user') {
    $sql .= " AND t.user_id = ?";
    $params[] = $user_id;
}

// Filtre par mot-clé (recherche dans titre et description)
if(!empty($search)) {
    $sql .= " AND (t.ticket_number LIKE ? OR t.title LIKE ? OR t.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Filtre par statut
if($status_filter != 'all') {
    $sql .= " AND t.status = ?";
    $params[] = $status_filter;
}

// Filtre par priorité
if($priority_filter != 'all') {
    $sql .= " AND t.priority = ?";
    $params[] = $priority_filter;
}

// Filtre par utilisateur (pour admin/technicien)
if($user_filter != 'all' && $user_role != 'user') {
    $sql .= " AND t.user_id = ?";
    $params[] = $user_filter;
}

// Tri
switch($sort) {
    case 'created_asc':
        $sql .= " ORDER BY t.created_at ASC";
        break;
    case 'created_desc':
        $sql .= " ORDER BY t.created_at DESC";
        break;
    case 'updated_asc':
        $sql .= " ORDER BY t.updated_at ASC";
        break;
    case 'updated_desc':
        $sql .= " ORDER BY t.updated_at DESC";
        break;
    default:
        $sql .= " ORDER BY t.created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Récupérer les utilisateurs pour le filtre (pour admin/technicien)
$users = [];
if($user_role != 'user') {
    $users = $pdo->query("SELECT id, fullname, email FROM users ORDER BY fullname")->fetchAll();
}

// Valeurs sélectionnées pour les filtres
$selected_status = $status_filter;
$selected_priority = $priority_filter;
$selected_user = $user_filter;
$selected_sort = $sort;
$search_value = $search;

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tickets - Support Technique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f5f5; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 16px 32px; display: flex; justify-content: space-between; align-items: center; }
        .logo a { color: white; text-decoration: none; font-size: 20px; font-weight: 700; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-name { color: white; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; }
        .container { max-width: 1400px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #f0f0f0; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 10px 20px; border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-outline { background: transparent; border: 1.5px solid #667eea; color: #667eea; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 13px; transition: all 0.3s; }
        .btn-outline:hover { background: #667eea; color: white; }
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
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
        .filter-group { margin-bottom: 15px; }
        .filter-label { font-weight: 600; margin-bottom: 8px; color: #555; font-size: 13px; }
        .btn-filter { background: #667eea; color: white; border: none; padding: 8px 20px; border-radius: 8px; cursor: pointer; }
        .btn-reset { background: #6c757d; color: white; border: none; padding: 8px 20px; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo"><a href="../dashboard.php">📋 Support Technique</a></div>
        <div class="user-info">
            <span class="user-name">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="../logout.php" class="logout-btn">🚪 Déconnexion</a>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-ticket-alt"></i> Tickets</h1>
            <a href="create.php" class="btn-primary"><i class="fas fa-plus"></i> Nouveau ticket</a>
        </div>

        <?php if($success == 'created'): ?>
            <div class="alert alert-success">✅ Ticket créé avec succès !</div>
        <?php endif; ?>

        <!-- Formulaire de recherche et filtres -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-search"></i> Recherche et filtres</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row">
                        <div class="col-md-4 filter-group">
                            <div class="filter-label"><i class="fas fa-keyboard"></i> Mot-clé</div>
                            <input type="text" name="search" class="form-control" placeholder="N° ticket, titre, description..." value="<?= htmlspecialchars($search_value) ?>">
                        </div>
                        <div class="col-md-2 filter-group">
                            <div class="filter-label"><i class="fas fa-tag"></i> Statut</div>
                            <select name="status" class="form-control">
                                <option value="all" <?= $selected_status == 'all' ? 'selected' : '' ?>>Tous</option>
                                <option value="new" <?= $selected_status == 'new' ? 'selected' : '' ?>>Nouveau</option>
                                <option value="open" <?= $selected_status == 'open' ? 'selected' : '' ?>>Ouvert</option>
                                <option value="in_progress" <?= $selected_status == 'in_progress' ? 'selected' : '' ?>>En cours</option>
                                <option value="waiting_user" <?= $selected_status == 'waiting_user' ? 'selected' : '' ?>>Attente utilisateur</option>
                                <option value="resolved" <?= $selected_status == 'resolved' ? 'selected' : '' ?>>Résolu</option>
                                <option value="closed" <?= $selected_status == 'closed' ? 'selected' : '' ?>>Fermé</option>
                            </select>
                        </div>
                        <div class="col-md-2 filter-group">
                            <div class="filter-label"><i class="fas fa-flag"></i> Priorité</div>
                            <select name="priority" class="form-control">
                                <option value="all" <?= $selected_priority == 'all' ? 'selected' : '' ?>>Toutes</option>
                                <option value="low" <?= $selected_priority == 'low' ? 'selected' : '' ?>>Faible</option>
                                <option value="medium" <?= $selected_priority == 'medium' ? 'selected' : '' ?>>Moyenne</option>
                                <option value="high" <?= $selected_priority == 'high' ? 'selected' : '' ?>>Haute</option>
                                <option value="critical" <?= $selected_priority == 'critical' ? 'selected' : '' ?>>Critique</option>
                            </select>
                        </div>
                        <?php if($user_role != 'user'): ?>
                        <div class="col-md-2 filter-group">
                            <div class="filter-label"><i class="fas fa-user"></i> Utilisateur</div>
                            <select name="user" class="form-control">
                                <option value="all" <?= $selected_user == 'all' ? 'selected' : '' ?>>Tous</option>
                                <?php foreach($users as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $selected_user == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['fullname']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-2 filter-group">
                            <div class="filter-label"><i class="fas fa-sort"></i> Trier par</div>
                            <select name="sort" class="form-control">
                                <option value="created_desc" <?= $selected_sort == 'created_desc' ? 'selected' : '' ?>>Date création (récent → ancien)</option>
                                <option value="created_asc" <?= $selected_sort == 'created_asc' ? 'selected' : '' ?>>Date création (ancien → récent)</option>
                                <option value="updated_desc" <?= $selected_sort == 'updated_desc' ? 'selected' : '' ?>>Dernière MAJ (récente → ancienne)</option>
                                <option value="updated_asc" <?= $selected_sort == 'updated_asc' ? 'selected' : '' ?>>Dernière MAJ (ancienne → récente)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Appliquer les filtres</button>
                            <a href="list.php" class="btn-reset"><i class="fas fa-undo"></i> Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Liste des tickets -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-list"></i> Liste des tickets</h3>
                <span class="badge bg-secondary"><?= count($tickets) ?> ticket(s)</span>
            </div>
            <div class="card-body">
                <?php if(empty($tickets)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <p class="text-muted">Aucun ticket trouvé</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>N°</th>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>Priorité</th>
                                    <th>Statut</th>
                                    <th>Date création</th>
                                    <th>Dernière MAJ</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($tickets as $ticket): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($ticket['ticket_number']) ?></code></td>
                                    <td><?= htmlspecialchars(substr($ticket['title'], 0, 50)) ?>...</td>
                                    <td><?= htmlspecialchars($ticket['user_name']) ?></td>
                                    <td><span class="badge badge-<?= $ticket['priority'] ?>"><?= ucfirst($ticket['priority']) ?></span></td>
                                    <td><span class="badge status-<?= str_replace('_', '', $ticket['status']) ?>"><?= str_replace('_', ' ', $ticket['status']) ?></span></td>
                                    <td><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($ticket['updated_at'])) ?></td>
                                    <td><a href="view.php?id=<?= $ticket['id'] ?>" class="btn btn-sm btn-primary">Voir</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
