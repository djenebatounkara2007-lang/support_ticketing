<?php
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Vérifier que l'utilisateur est admin
if($_SESSION['user_role'] != 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

// Supprimer un utilisateur
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    if($id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE user_id = ?");
        $stmt->execute([$id]);
        $ticket_count = $stmt->fetchColumn();

        if($ticket_count > 0) {
            $pdo->prepare("UPDATE tickets SET user_id = 1 WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("UPDATE tickets SET assigned_to = NULL WHERE assigned_to = ?")->execute([$id]);
        }

        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        header("Location: list.php?success=deleted");
        exit();
    } else {
        header("Location: list.php?error=self_delete");
        exit();
    }
}

// Réinitialiser mot de passe
if(isset($_GET['reset_password'])) {
    $id = $_GET['reset_password'];
    $new_password = 'admin123';
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_password, $id]);
    header("Location: list.php?success=reset");
    exit();
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion utilisateurs - Support Technique</title>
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
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 10px 20px; border-radius: 10px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary:hover { transform: translateY(-2px); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        .role-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .role-admin { background: #dc2626; color: white; }
        .role-technician { background: #ed6c02; color: white; }
        .role-user { background: #16a34a; color: white; }
        .alert-success { background: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .alert-danger { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        .flex-between { display: flex; justify-content: space-between; align-items: center; }
        .flex-wrap { display: flex; gap: 8px; flex-wrap: wrap; }
        .table-responsive { overflow-x: auto; }

        .action-icons {
            display: flex;
            gap: 8px;
        }
        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-icon i { font-size: 14px; }
        .btn-icon:hover { transform: translateY(-2px); }
        .btn-edit { background: #667eea; color: white; }
        .btn-reset { background: #ed6c02; color: white; }
        .btn-delete { background: #dc2626; color: white; }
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
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-users"></i> Gestion des utilisateurs</h2>
                <a href="create.php" class="btn-primary"><i class="fas fa-plus"></i> Nouvel utilisateur</a>
            </div>

            <?php if($success == 'deleted'): ?>
                <div class="alert-success"><i class="fas fa-check-circle"></i> Utilisateur supprimé !</div>
            <?php elseif($success == 'reset'): ?>
                <div class="alert-success"><i class="fas fa-check-circle"></i> Mot de passe réinitialisé (admin123)</div>
            <?php elseif($error == 'self_delete'): ?>
                <div class="alert-danger"><i class="fas fa-exclamation-circle"></i> Vous ne pouvez pas supprimer votre propre compte !</div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Date création</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td class="text-center"><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['fullname']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><span class="role-badge role-<?= $user['role'] ?>"><?= $user['role'] == 'admin' ? 'Admin' : ($user['role'] == 'technician' ? 'Technicien' : 'Utilisateur') ?></span></td>
                            <td><?php if($user['is_active']): ?><span style="color: #16a34a;"><i class="fas fa-check-circle"></i> Actif</span><?php else: ?><span style="color: #dc2626;"><i class="fas fa-ban"></i> Inactif</span><?php endif; ?></td>
                            <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                            <td class="action-icons">
                                <a href="edit.php?id=<?= $user['id'] ?>" class="btn-icon btn-edit" title="Modifier"><i class="fas fa-edit"></i></a>
                                <a href="?reset_password=<?= $user['id'] ?>" class="btn-icon btn-reset" title="Réinitialiser" onclick="return confirm('Réinitialiser le mot de passe ?')"><i class="fas fa-key"></i></a>
                                <?php if($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="?delete=<?= $user['id'] ?>" class="btn-icon btn-delete" title="Supprimer" onclick="return confirm('Supprimer cet utilisateur ?')"><i class="fas fa-trash-alt"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
