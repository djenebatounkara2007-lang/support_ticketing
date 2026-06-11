<?php
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$ticket_id = $_GET['id'] ?? 0;

// Récupérer le ticket
$stmt = $pdo->prepare("
    SELECT t.*, u.fullname as user_name, u.email as user_email,
           a.fullname as assigned_name
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN users a ON t.assigned_to = a.id
    WHERE t.id = ?
");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if(!$ticket) {
    header("Location: list.php");
    exit();
}

// Vérifier les droits d'accès
if($user_role == 'user' && $ticket['user_id'] != $user_id) {
    header("Location: list.php");
    exit();
}

// Ajouter une réponse
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply'])) {
    $message = trim($_POST['message'] ?? '');

    if(!empty($message) && $ticket['status'] != 'closed') {
        $is_staff = ($user_role != 'user') ? 1 : 0;

        $stmt = $pdo->prepare("
            INSERT INTO messages (ticket_id, user_id, message, is_staff, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$ticket_id, $user_id, $message, $is_staff]);

        // Mettre à jour la date du ticket
        $pdo->prepare("UPDATE tickets SET updated_at = NOW() WHERE id = ?")->execute([$ticket_id]);

        // ========== NOTIFICATIONS ==========
        if($user_role == 'user') {
            // L'utilisateur répond → notifier les admins et techniciens
            $staff = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'technician')")->fetchAll();
            foreach($staff as $staff_member) {
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, ticket_id, title, message, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $staff_member['id'],
                    $ticket_id,
                    "Nouvelle réponse",
                    "Une nouvelle réponse a été ajoutée au ticket #" . $ticket['ticket_number'] . " par " . $_SESSION['user_name']
                ]);
            }
        } else {
            // Un technicien/admin répond → notifier l'auteur du ticket
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, ticket_id, title, message, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $ticket['user_id'],
                $ticket_id,
                "Nouvelle réponse",
                "Une réponse a été ajoutée à votre ticket #" . $ticket['ticket_number'] . " par " . $_SESSION['user_name']
            ]);
        }
        // ==================================

        // Si c'est un technicien qui répond, changer le statut
        if($user_role != 'user' && $ticket['status'] == 'new') {
            $pdo->prepare("UPDATE tickets SET status = 'open' WHERE id = ?")->execute([$ticket_id]);
            $ticket['status'] = 'open';
        }

        header("Location: view.php?id=$ticket_id&success=replied");
        exit();
    }
}

// Changer le statut (pour technicien/admin)
if(isset($_GET['change_status']) && $user_role != 'user') {
    $new_status = $_GET['change_status'];
    $allowed_statuses = ['new', 'open', 'in_progress', 'waiting_user', 'resolved', 'closed'];

    if(in_array($new_status, $allowed_statuses)) {
        $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?")->execute([$new_status, $ticket_id]);
        header("Location: view.php?id=$ticket_id&success=updated");
        exit();
    }
}

// Changer la priorité (pour technicien/admin)
if(isset($_GET['change_priority']) && $user_role != 'user') {
    $new_priority = $_GET['change_priority'];
    $allowed_priorities = ['low', 'medium', 'high', 'critical'];

    if(in_array($new_priority, $allowed_priorities)) {
        $pdo->prepare("UPDATE tickets SET priority = ? WHERE id = ?")->execute([$new_priority, $ticket_id]);
        header("Location: view.php?id=$ticket_id&success=updated");
        exit();
    }
}

// Assigner un technicien (pour admin)
if(isset($_GET['assign_to']) && $user_role == 'admin') {
    $assigned_to = $_GET['assign_to'];
    $pdo->prepare("UPDATE tickets SET assigned_to = ? WHERE id = ?")->execute([$assigned_to, $ticket_id]);
    header("Location: view.php?id=$ticket_id&success=assigned");
    exit();
}

// Récupérer les messages
$stmt = $pdo->prepare("
    SELECT m.*, u.fullname, u.role
    FROM messages m
    JOIN users u ON m.user_id = u.id
    WHERE m.ticket_id = ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$ticket_id]);
$messages = $stmt->fetchAll();

// Récupérer les techniciens pour assignation
$technicians = $pdo->query("SELECT id, fullname FROM users WHERE role IN ('technician', 'admin') ORDER BY fullname")->fetchAll();

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?= htmlspecialchars($ticket['ticket_number']) ?> - Support Technique</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo a { color: white; text-decoration: none; font-size: 20px; font-weight: 700; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-name { color: white; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; }

        .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #f0f0f0; }
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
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

        .message { padding: 16px; border-radius: 12px; margin-bottom: 16px; }
        .message-staff { background: linear-gradient(135deg, #f3e8ff 0%, #f0e6ff 100%); border-left: 4px solid #764ba2; }
        .message-user { background: #f5f5f5; border-left: 4px solid #667eea; }
        .message-header { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; color: #666; }
        .message-author { font-weight: 600; color: #333; }
        .message-content { font-size: 14px; line-height: 1.5; }

        .reply-form textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 12px; font-family: 'Inter', sans-serif; resize: vertical; margin-bottom: 16px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; }
        .btn-secondary { background: #e0e0e0; color: #333; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 13px; }
        .flex-between { display: flex; justify-content: space-between; align-items: center; }
        .flex-wrap { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .info-row { margin-bottom: 12px; font-size: 14px; }
        .info-label { font-weight: 600; width: 120px; display: inline-block; color: #666; }
        .info-value { color: #333; }
        select, .assign-select { padding: 6px 12px; border-radius: 8px; border: 1px solid #ddd; font-family: 'Inter', sans-serif; }
        .disabled-message { background: #eceff1; padding: 16px; border-radius: 12px; text-align: center; color: #666; }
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
        <?php if($success == 'replied'): ?>
            <div class="alert-success">✅ Réponse ajoutée avec succès !</div>
        <?php elseif($success == 'updated'): ?>
            <div class="alert-success">✅ Ticket mis à jour !</div>
        <?php elseif($success == 'assigned'): ?>
            <div class="alert-success">✅ Technicien assigné !</div>
        <?php endif; ?>

        <!-- Ticket info -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-ticket-alt"></i> #<?= htmlspecialchars($ticket['ticket_number']) ?></h2>
                <div class="flex-between" style="gap: 10px;">
                    <span class="badge badge-<?= $ticket['priority'] ?>"><?= ucfirst($ticket['priority']) ?></span>
                    <span class="badge status-<?= str_replace('_', '', $ticket['status']) ?>"><?= str_replace('_', ' ', $ticket['status']) ?></span>
                </div>
            </div>
            <h3><?= htmlspecialchars($ticket['title']) ?></h3>

            <div class="info-row">
                <span class="info-label">Créé par :</span>
                <span class="info-value"><?= htmlspecialchars($ticket['user_name']) ?> (<?= htmlspecialchars($ticket['user_email']) ?>)</span>
            </div>
            <div class="info-row">
                <span class="info-label">Date création :</span>
                <span class="info-value"><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Dernière MAJ :</span>
                <span class="info-value"><?= date('d/m/Y H:i', strtotime($ticket['updated_at'])) ?></span>
            </div>
            <?php if($ticket['assigned_to']): ?>
            <div class="info-row">
                <span class="info-label">Assigné à :</span>
                <span class="info-value"><?= htmlspecialchars($ticket['assigned_name']) ?></span>
            </div>
            <?php endif; ?>

            <!-- Actions pour technicien/admin -->
            <?php if($user_role != 'user'): ?>
            <div class="flex-wrap">
                <form method="GET" style="display: inline;">
                    <input type="hidden" name="id" value="<?= $ticket_id ?>">
                    <select name="change_status" onchange="this.form.submit()" class="assign-select">
                        <option value="">Changer statut</option>
                        <option value="new" <?= $ticket['status'] == 'new' ? 'selected' : '' ?>>📋 Nouveau</option>
                        <option value="open" <?= $ticket['status'] == 'open' ? 'selected' : '' ?>>🔓 Ouvert</option>
                        <option value="in_progress" <?= $ticket['status'] == 'in_progress' ? 'selected' : '' ?>>⚙️ En cours</option>
                        <option value="waiting_user" <?= $ticket['status'] == 'waiting_user' ? 'selected' : '' ?>>⏳ Attente utilisateur</option>
                        <option value="resolved" <?= $ticket['status'] == 'resolved' ? 'selected' : '' ?>>✅ Résolu</option>
                        <option value="closed" <?= $ticket['status'] == 'closed' ? 'selected' : '' ?>>🔒 Fermé</option>
                    </select>
                </form>

                <form method="GET" style="display: inline;">
                    <input type="hidden" name="id" value="<?= $ticket_id ?>">
                    <select name="change_priority" onchange="this.form.submit()" class="assign-select">
                        <option value="">Changer priorité</option>
                        <option value="low" <?= $ticket['priority'] == 'low' ? 'selected' : '' ?>>🟢 Faible</option>
                        <option value="medium" <?= $ticket['priority'] == 'medium' ? 'selected' : '' ?>>🟡 Moyenne</option>
                        <option value="high" <?= $ticket['priority'] == 'high' ? 'selected' : '' ?>>🟠 Haute</option>
                        <option value="critical" <?= $ticket['priority'] == 'critical' ? 'selected' : '' ?>>🔴 Critique</option>
                    </select>
                </form>

                <?php if($user_role == 'admin'): ?>
                <form method="GET" style="display: inline;">
                    <input type="hidden" name="id" value="<?= $ticket_id ?>">
                    <select name="assign_to" onchange="this.form.submit()" class="assign-select">
                        <option value="">Assigner un technicien</option>
                        <?php foreach($technicians as $tech): ?>
                            <option value="<?= $tech['id'] ?>" <?= $ticket['assigned_to'] == $tech['id'] ? 'selected' : '' ?>>
                                👨‍🔧 <?= htmlspecialchars($tech['fullname']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Conversation -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-comments"></i> Conversation</h3>
            </div>

            <?php foreach($messages as $msg): ?>
                <div class="message <?= $msg['is_staff'] ? 'message-staff' : 'message-user' ?>">
                    <div class="message-header">
                        <span class="message-author">
                            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($msg['fullname']) ?>
                            <span style="font-size: 11px; background: #eee; padding: 2px 8px; border-radius: 12px;">
                                <?= $msg['role'] == 'admin' ? 'Admin' : ($msg['role'] == 'technician' ? 'Technicien' : 'Utilisateur') ?>
                            </span>
                        </span>
                        <span><?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?></span>
                    </div>
                    <div class="message-content">
                        <?= nl2br(htmlspecialchars($msg['message'])) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Formulaire de réponse -->
            <?php if($ticket['status'] != 'closed'): ?>
                <div class="reply-form">
                    <form method="POST">
                        <textarea name="message" rows="4" placeholder="Votre réponse..." required></textarea>
                        <button type="submit" name="reply" class="btn-primary">
                            <i class="fas fa-paper-plane"></i> Envoyer la réponse
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="disabled-message">
                    <i class="fas fa-lock"></i> Ce ticket est fermé. Vous ne pouvez plus répondre.
                </div>
            <?php endif; ?>
        </div>

        <div class="flex-between" style="margin-top: 16px;">
            <a href="list.php" class="btn-secondary">← Retour à la liste</a>
            <?php if($user_role != 'user' && $ticket['status'] != 'closed'): ?>
                <a href="?id=<?= $ticket_id ?>&change_status=closed" class="btn-secondary" onclick="return confirm('Fermer ce ticket ?')">🔒 Fermer le ticket</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
