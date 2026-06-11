<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// ========== FONCTIONS DÉCLARÉES D'ABORD ==========

function exportCSV($tickets, $stats, $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, ['Rapport des tickets']);
    fputcsv($output, ['Généré le : ' . date('d/m/Y H:i:s')]);
    fputcsv($output, []);
    fputcsv($output, ['Statistiques']);
    fputcsv($output, ['Total tickets', $stats['total']]);
    fputcsv($output, ['Tickets ouverts', $stats['open']]);
    fputcsv($output, ['Tickets fermés', $stats['closed']]);
    fputcsv($output, ['Tickets critiques', $stats['critical']]);
    fputcsv($output, []);
    fputcsv($output, ['Liste des tickets']);
    fputcsv($output, ['N° ticket', 'Titre', 'Auteur', 'Priorité', 'Statut', 'Date création']);

    foreach($tickets as $t) {
        fputcsv($output, [
            $t['ticket_number'],
            $t['title'],
            $t['user_name'],
            $t['priority'],
            $t['status'],
            date('d/m/Y H:i', strtotime($t['created_at']))
        ]);
    }

    fclose($output);
}

function exportExcel($tickets, $stats, $filename) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Rapport des tickets</title>
        <style>
            th { background: #667eea; color: white; padding: 8px; }
            td { padding: 6px; border-bottom: 1px solid #ddd; }
            .stats { margin-bottom: 20px; }
        </style>
    </head>
    <body>
        <h1>Rapport des tickets</h1>
        <p>Généré le : ' . date('d/m/Y H:i:s') . '</p>

        <h2>Statistiques</h2>
        <table class="stats" border="1">
            <tr><th>Indicateur</th><th>Valeur</th></tr>
            <tr><td>Total tickets</td><td>' . $stats['total'] . '</td></tr>
            <tr><td>Tickets ouverts</td><td>' . $stats['open'] . '</td></tr>
            <tr><td>Tickets fermés</td><td>' . $stats['closed'] . '</td></tr>
            <tr><td>Tickets critiques</td><td>' . $stats['critical'] . '</td></tr>
        </table>

        <h2>Liste des tickets</h2>
        <table border="1">
            <thead>
                <tr><th>N° ticket</th><th>Titre</th><th>Auteur</th><th>Priorité</th><th>Statut</th><th>Date création</th></tr>
            </thead>
            <tbody>';

    foreach($tickets as $t) {
        $html .= '<tr>';
        $html .= '<td>' . $t['ticket_number'] . '</td>';
        $html .= '<td>' . htmlspecialchars($t['title']) . '</td>';
        $html .= '<td>' . htmlspecialchars($t['user_name']) . '</td>';
        $html .= '<td>' . $t['priority'] . '</td>';
        $html .= '<td>' . $t['status'] . '</td>';
        $html .= '<td>' . date('d/m/Y H:i', strtotime($t['created_at'])) . '</td>';
        $html .= '</tr>';
    }

    $html .= '</tbody></table></body></html>';

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    echo $html;
}

function exportPDF($tickets, $stats, $filename) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Rapport des tickets</title>
        <style>
            @media print {
                body { margin: 0; padding: 20px; }
            }
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #667eea; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background: #667eea; color: white; }
            .stats-table { width: 50%; margin-bottom: 30px; }
            .footer { margin-top: 40px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <h1>Rapport des tickets</h1>
        <p>Généré le : ' . date('d/m/Y H:i:s') . '</p>

        <h2>Statistiques</h2>
        <table class="stats-table">
            <tr><th>Indicateur</th><th>Valeur</th></tr>
            <tr><td>Total tickets</td><td>' . $stats['total'] . '</td></tr>
            <tr><td>Tickets ouverts</td><td>' . $stats['open'] . '</td></tr>
            <tr><td>Tickets fermés</td><td>' . $stats['closed'] . '</td></tr>
            <tr><td>Tickets critiques</td><td>' . $stats['critical'] . '</td></tr>
        </table>

        <h2>Liste des tickets</h2>
        </table>
            <thead>
                <tr><th>N° ticket</th><th>Titre</th><th>Auteur</th><th>Priorité</th><th>Statut</th><th>Date création</th></tr>
            </thead>
            <tbody>';

    foreach($tickets as $t) {
        $html .= '<tr>';
        $html .= '<td>' . $t['ticket_number'] . '</td>';
        $html .= '<td>' . htmlspecialchars(substr($t['title'], 0, 50)) . '</td>';
        $html .= '<td>' . htmlspecialchars($t['user_name']) . '</td>';
        $html .= '<td>' . $t['priority'] . '</td>';
        $html .= '<td>' . $t['status'] . '</td>';
        $html .= '<td>' . date('d/m/Y H:i', strtotime($t['created_at'])) . '</td>';
        $html .= '</tr>';
    }

    $html .= '</tbody></table>
        <div class="footer">Support Technique - Rapport généré automatiquement</div>
    </body>
    </html>';

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    echo '<!DOCTYPE html>
    <html>
    <head><title>Rapport PDF</title></head>
    <body>' . $html . '<script>window.print();</script></body>
    </html>';
}

// ========== TRAITEMENT PRINCIPAL ==========

$format = $_GET['format'] ?? 'csv';
$type = $_GET['type'] ?? 'all';

$sql = "
    SELECT t.*, u.fullname as user_name, a.fullname as assigned_name
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN users a ON t.assigned_to = a.id
    WHERE 1=1
";
$params = [];

if($type == 'my' && $_SESSION['user_role'] == 'user') {
    $sql .= " AND t.user_id = ?";
    $params[] = $_SESSION['user_id'];
}

if($type == 'assigned' && $_SESSION['user_role'] != 'user') {
    $sql .= " AND t.assigned_to = ?";
    $params[] = $_SESSION['user_id'];
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$stats = [];
$stats['total'] = count($tickets);
$stats['open'] = 0;
$stats['closed'] = 0;
$stats['critical'] = 0;

foreach($tickets as $t) {
    if($t['status'] != 'closed') $stats['open']++;
    else $stats['closed']++;
    if($t['priority'] == 'critical') $stats['critical']++;
}

$filename = 'tickets_' . date('Y-m-d_H-i-s');

if($format == 'csv') {
    exportCSV($tickets, $stats, $filename);
} elseif($format == 'excel') {
    exportExcel($tickets, $stats, $filename);
} elseif($format == 'pdf') {
    exportPDF($tickets, $stats, $filename);
}
?>
