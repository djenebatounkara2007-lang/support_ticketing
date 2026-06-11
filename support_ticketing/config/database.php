<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Démarrer la session seulement si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'support_ticketing';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Fonction pour vérifier les permissions
function hasRole($pdo, $user_id, $required_roles) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if(!$user) return false;
    
    if(!is_array($required_roles)) {
        $required_roles = [$required_roles];
    }
    
    return in_array($user['role'], $required_roles);
}

// Fonction pour logger l'historique
function addHistory($pdo, $ticket_id, $user_id, $action, $old_value = null, $new_value = null) {
    $stmt = $pdo->prepare("
        INSERT INTO ticket_history (ticket_id, user_id, action, old_value, new_value, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$ticket_id, $user_id, $action, $old_value, $new_value]);
}

// Envoyer une notification
function sendNotification($pdo, $user_id, $ticket_id, $title, $message) {
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, ticket_id, title, message, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$user_id, $ticket_id, $title, $message]);
}
?>
