<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Marquer comme lu
if(isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")->execute([$id, $user_id]);
    header("Location: list.php");
    exit();
}

// Marquer tout comme lu
if(isset($_GET['mark_all_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user_id]);
    header("Location: list.php");
    exit();
}

// Supprimer
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?")->execute([$id, $user_id]);
    header("Location: list.php");
    exit();
}

// Récupérer les notifications
$notifications = $pdo->prepare("
    SELECT n.*, t.ticket_number
    FROM notifications n
    LEFT JOIN tickets t ON n.ticket_id = t.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$notifications->execute([$user_id]);
$notifications = $notifications->fetchAll();

// Compter les non lues
$unread = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$unread->execute([$user_id]);
$unread_count = $unread->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Support Technique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; font-family: 'Segoe UI', sans-serif; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .notification-unread { background: #f0f7ff; border-left: 4px solid #667eea; }
        .notification-read { background: white; border-left: 4px solid #ddd; }
        .btn-sm { margin: 2px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../dashboard.php">📋 Support Technique</a>
            <div class="d-flex">
                <span class="text-white me-3">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
                <a href="../logout.php" class="btn btn-outline-light btn-sm">🚪 Déconnexion</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-bell"></i> Notifications</h1>
            <?php if($unread_count > 0): ?>
                <a href="?mark_all_read=1" class="btn btn-outline-primary btn-sm">✓ Tout marquer comme lu</a>
            <?php endif; ?>
        </div>

        <?php if(empty($notifications)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-bell-slash fa-2x mb-2 d-block"></i>
                Aucune notification
            </div>
        <?php else: ?>
            <?php foreach($notifications as $notif): ?>
                <div class="card mb-2 notification-<?= $notif['is_read'] ? 'read' : 'unread' ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($notif['title']) ?></h6>
                                <p class="mb-1"><?= htmlspecialchars($notif['message']) ?></p>
                                <small class="text-muted">
                                    <i class="far fa-clock"></i> <?= date('d/m/Y H:i', strtotime($notif['created_at'])) ?>
                                </small>
                            </div>
                            <div>
                                <?php if(!$notif['is_read']): ?>
                                    <a href="?mark_read=<?= $notif['id'] ?>" class="btn btn-sm btn-outline-primary">✓ Marquer lu</a>
                                <?php endif; ?>
                                <a href="?delete=<?= $notif['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ?')">🗑️</a>
                            </div>
                        </div>
                        <?php if($notif['ticket_id']): ?>
                            <div class="mt-2">
                                <a href="../tickets/view.php?id=<?= $notif['ticket_id'] ?>" class="btn btn-sm btn-primary">Voir le ticket</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
