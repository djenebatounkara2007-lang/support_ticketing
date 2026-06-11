<?php
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? 'admin123';
    $role = $_POST['role'] ?? 'user';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if(empty($fullname) || empty($email)) {
        $error = "Le nom et l'email sont obligatoires";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if($stmt->fetch()) {
            $error = "Cet email existe déjà";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO users (fullname, email, password, role, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$fullname, $email, $password, $role, $is_active]);
            header("Location: list.php?success=created");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouvel utilisateur</title>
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
        .container { max-width: 600px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 32px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 24px; border-radius: 10px; cursor: pointer; width: 100%; }
        .btn-secondary { background: #e0e0e0; color: #333; padding: 12px 24px; border-radius: 10px; text-decoration: none; display: inline-block; text-align: center; }
        .flex-between { display: flex; justify-content: space-between; gap: 16px; margin-top: 24px; }
        .alert-danger { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        h1 { margin-bottom: 8px; }
        .text-muted { color: #666; margin-bottom: 24px; }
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
            <h1>➕ Nouvel utilisateur</h1>
            <p class="text-muted">Créez un compte utilisateur, technicien ou administrateur</p>

            <?php if($error): ?>
                <div class="alert-danger">❌ <?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nom complet</label>
                    <input type="text" name="fullname" placeholder="Jean Dupont" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="jean@entreprise.com" required>
                </div>

                <div class="form-group">
                    <label>Mot de passe (par défaut: admin123)</label>
                    <input type="text" name="password" value="admin123">
                </div>

                <div class="form-group">
                    <label>Rôle</label>
                    <select name="role">
                        <option value="user">👤 Utilisateur</option>
                        <option value="technician">🔧 Technicien</option>
                        <option value="admin">👑 Administrateur</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_active" checked> Compte actif
                    </label>
                </div>

                <div class="flex-between">
                    <a href="list.php" class="btn-secondary">Annuler</a>
                    <button type="submit" class="btn-primary">Créer l'utilisateur</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
