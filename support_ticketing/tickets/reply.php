<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$ticket_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Récupérer le ticket
$stmt = $pdo->prepare("
    SELECT t.*, u.fullname as user_name, u.email as user_email
    FROM tickets t
    JOIN users u ON t.user_id = u.id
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

// Vérifier si le ticket est fermé
$is_closed = ($ticket['status'] == 'closed');

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST' && !$is_closed) {
    $message = trim($_POST['message'] ?? '');

    if(empty($message)) {
        $error = "Le message ne peut pas être vide";
    } else {
        $is_staff = ($user_role != 'user') ? 1 : 0;

        // Insérer le message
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

        // Si c'est un staff, changer le statut
        if($user_role != 'user' && $ticket['status'] == 'new') {
            $pdo->prepare("UPDATE tickets SET status = 'open' WHERE id = ?")->execute([$ticket_id]);
        }

        $success = "Votre réponse a été ajoutée avec succès !";

        // Recharger le ticket pour mettre à jour le statut
        $stmt = $pdo->prepare("
            SELECT t.*, u.fullname as user_name, u.email as user_email
            FROM tickets t
            JOIN users u ON t.user_id = u.id
            WHERE t.id = ?
        ");
        $stmt->execute([$ticket_id]);
        $ticket = $stmt->fetch();
        $is_closed = ($ticket['status'] == 'closed');
    }
}

// Récupérer tous les messages
$stmt = $pdo->prepare("
    SELECT m.*, u.fullname, u.role
    FROM messages m
    JOIN users u ON m.user_id = u.id
    WHERE m.ticket_id = ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$ticket_id]);
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Répondre au ticket #<?= htmlspecialchars($ticket['ticket_number']) ?> - Support Technique</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 16px 32px; display: flex; justify-content: space-between; align-items: center; }
        .logo a { color: white; text-decoration: none; font-size: 20px; font-weight: 700; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-name { color: white; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; }
        .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 24px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 2px solid #f0f0f0; }
        .message { padding: 16px; border-radius: 12px; margin-bottom: 16px; }
        .message-staff { background: linear-gradient(135deg, #f3e8ff 0%, #f0e6ff 100%); border-left: 4px solid #764ba2; }
        .message-user { background: #f5f5f5; border-left: 4px solid #667eea; }
        .message-header { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; color: #666; }
        .message-author { font-weight: 600; color: #333; }
        .message-content { font-size: 14px; line-height: 1.5; }
        .reply-form textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 12px; font-family: 'Inter', sans-serif; resize: vertical; margin-bottom: 16px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; }
        .btn-secondary { background: #e0e0e0; color: #333; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
        .flex-between { display: flex; justify-content: space-between; align-items: center; }
        .alert-danger { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .disabled-message { background: #eceff1; padding: 16px; border-radius: 12px; text-align: center; color: #666; }
        .info-row { margin-bottom: 12px; font-size: 14px; }
        .info-label { font-weight: 600; width: 120px; display: inline-block; color: #666; }
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-closed { background: #eceff1; color: #546e7a; }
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
        <?php if($success): ?>
            <div class="alert-success">✅ <?= $success ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert-danger">❌ <?= $error ?></div>
        <?php endif; ?>

        <!-- Ticket info -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-ticket-alt"></i> Ticket #<?= htmlspecialchars($ticket['ticket_number']) ?></h2>
                <div>
                    <span class="badge <?= $ticket['status'] == 'closed' ? 'badge-closed' : '' ?>">
                        <?= str_replace('_', ' ', $ticket['status']) ?>
                    </span>
                </div>
            </div>
            <h3><?= htmlspecialchars($ticket['title']) ?></h3>
            <div class="info-row">
                <span class="info-label">Créé par :</span>
                <span class="info-value"><?= htmlspecialchars($ticket['user_name']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Date création :</span>
                <span class="info-value"><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></span>
            </div>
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
        </div>

        <!-- Formulaire de réponse -->
        <?php if($is_closed): ?>
            <div class="card">
                <div class="disabled-message">
                    <i class="fas fa-lock"></i> Ce ticket est fermé. Vous ne pouvez plus répondre.
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-reply"></i> Votre réponse</h3>
                </div>
                <div class="reply-form">
                    <form method="POST">
                        <textarea name="message" rows="5" placeholder="Votre réponse..." required></textarea>
                        <div class="flex-between">
                            <a href="view.php?id=<?= $ticket_id ?>" class="btn-secondary">← Retour</a>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-paper-plane"></i> Envoyer la réponse
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
