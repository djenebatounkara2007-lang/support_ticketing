<?php
require_once '../config/database.php';

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if(!$user) {
    header("Location: list.php");
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = trim($_POST['password'] ?? '');

    if(empty($fullname) || empty($email)) {
        $error = "Le nom et l'email sont obligatoires";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ?, role = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$fullname, $email, $role, $is_active, $id]);

        if(!empty($password)) {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$password, $id]);
        }

        header("Location: list.php?success=updated");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier utilisateur</title>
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
            <h1>✏️ Modifier l'utilisateur</h1>

            <?php if($error): ?>
                <div class="alert-danger">❌ <?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nom complet</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                    <input type="text" name="password" placeholder="admin123">
                </div>

                <div class="form-group">
                    <label>Rôle</label>
                    <select name="role">
                        <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>👤 Utilisateur</option>
                        <option value="technician" <?= $user['role'] == 'technician' ? 'selected' : '' ?>>🔧 Technicien</option>
                        <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>👑 Administrateur</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_active" <?= $user['is_active'] ? 'checked' : '' ?>> Compte actif
                    </label>
                </div>

                <div class="flex-between">
                    <a href="list.php" class="btn-secondary">Annuler</a>
                    <button type="submit" class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
