<?php
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'medium';

    if(empty($title) || empty($description)) {
        $error = "Le titre et la description sont obligatoires";
    } else {
        $ticket_number = 'TICK-' . date('Ymd') . '-' . rand(1000, 9999);

        $stmt = $pdo->prepare("
            INSERT INTO tickets (ticket_number, title, description, user_id, priority, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'new', NOW())
        ");
        $stmt->execute([$ticket_number, $title, $description, $_SESSION['user_id'], $priority]);

        $ticket_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO messages (ticket_id, user_id, message, is_staff, created_at)
            VALUES (?, ?, ?, 0, NOW())
        ");
        $stmt->execute([$ticket_id, $_SESSION['user_id'], $description]);

        // ========== NOTIFICATIONS ==========
        // Notifier les admins et techniciens qu'un nouveau ticket a été créé
        $admins = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'technician')")->fetchAll();
        foreach($admins as $admin) {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, ticket_id, title, message, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $admin['id'],
                $ticket_id,
                "Nouveau ticket",
                "Un nouveau ticket #$ticket_number a été créé par " . $_SESSION['user_name']
            ]);
        }
        // ==================================

        header("Location: list.php?success=created");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouveau ticket</title>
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
        .container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 32px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card-header { margin-bottom: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px;
            font-family: 'Inter', sans-serif;
        }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 24px; border-radius: 10px; cursor: pointer; width: 100%; }
        .btn-secondary { background: #e0e0e0; color: #333; text-decoration: none; padding: 12px 24px; border-radius: 10px; display: inline-block; }
        .flex-between { display: flex; justify-content: space-between; gap: 16px; margin-top: 24px; }
        .alert-danger { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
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
                <h1>➕ Nouveau ticket</h1>
                <p>Décrivez votre problème</p>
            </div>

            <?php if($error): ?>
                <div class="alert-danger">❌ <?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Titre</label>
                    <input type="text" name="title" placeholder="Ex: Problème d'accès" required>
                </div>

                <div class="form-group">
                    <label>Priorité</label>
                    <select name="priority">
                        <option value="low">🟢 Faible</option>
                        <option value="medium" selected>🟡 Moyenne</option>
                        <option value="high">🟠 Haute</option>
                        <option value="critical">🔴 Critique</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="6" placeholder="Décrivez votre problème..." required></textarea>
                </div>

                <div class="flex-between">
                    <a href="list.php" class="btn-secondary">Annuler</a>
                    <button type="submit" class="btn-primary">Créer le ticket</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
