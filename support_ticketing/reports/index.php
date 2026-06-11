<?php
session_start();
require_once '../config/database.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_role = $_SESSION['user_role'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports - Support Technique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f5f5f5; font-family: 'Segoe UI', sans-serif; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; border-radius: 20px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 24px; }
        .report-card { text-align: center; padding: 20px; cursor: pointer; transition: transform 0.3s; }
        .report-card:hover { transform: translateY(-5px); }
        .report-icon { font-size: 48px; margin-bottom: 15px; }
        .btn-csv { background: #17a2b8; color: white; }
        .btn-excel { background: #28a745; color: white; }
        .btn-pdf { background: #dc3545; color: white; }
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

    <div class="container">
        <h1 class="mb-4"><i class="fas fa-file-alt"></i> Export des rapports</h1>

        <div class="row">
            <div class="col-md-4">
                <div class="card report-card" onclick="window.location.href='export_tickets.php?format=csv&type=all'">
                    <div class="report-icon"><i class="fas fa-file-csv text-info"></i></div>
                    <h5>Export CSV</h5>
                    <p>Tous les tickets au format CSV</p>
                    <span class="badge bg-info">CSV</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card report-card" onclick="window.location.href='export_tickets.php?format=excel&type=all'">
                    <div class="report-icon"><i class="fas fa-file-excel text-success"></i></div>
                    <h5>Export Excel</h5>
                    <p>Tous les tickets au format Excel</p>
                    <span class="badge bg-success">Excel</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card report-card" onclick="window.location.href='export_tickets.php?format=pdf&type=all'">
                    <div class="report-icon"><i class="fas fa-file-pdf text-danger"></i></div>
                    <h5>Export PDF</h5>
                    <p>Tous les tickets au format PDF</p>
                    <span class="badge bg-danger">PDF</span>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-filter"></i> Filtres pour export</h5>
                    </div>
                    <div class="card-body">
                        <form action="export_tickets.php" method="GET">
                            <div class="mb-3">
                                <label>Type de tickets</label>
                                <select name="type" class="form-control">
                                    <option value="all">Tous les tickets</option>
                                    <?php if($user_role == 'user'): ?>
                                    <option value="my">Mes tickets</option>
                                    <?php endif; ?>
                                    <?php if($user_role != 'user'): ?>
                                    <option value="assigned">Mes tickets assignés</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>Format</label>
                                <select name="format" class="form-control">
                                    <option value="csv">CSV</option>
                                    <option value="excel">Excel</option>
                                    <option value="pdf">PDF</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Exporter</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Options rapides</h5>
                    </div>
                    <div class="card-body">
                        <a href="export_tickets.php?format=csv&type=all" class="btn btn-info w-100 mb-2">
                            <i class="fas fa-file-csv"></i> CSV complet
                        </a>
                        <a href="export_tickets.php?format=excel&type=all" class="btn btn-success w-100 mb-2">
                            <i class="fas fa-file-excel"></i> Excel complet
                        </a>
                        <a href="export_tickets.php?format=pdf&type=all" class="btn btn-danger w-100">
                            <i class="fas fa-file-pdf"></i> PDF complet
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
