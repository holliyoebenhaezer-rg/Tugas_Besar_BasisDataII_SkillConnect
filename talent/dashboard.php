<?php

session_start();

require_once "../config/database.php";

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "talent"
){
    header("Location: ../auth/login.php");
    exit;
}

// Mengambil data statistik dari MongoDB
$totalProject = $db->projects->countDocuments([
    "status" => "Aktif"
]);

$totalLamaran = $db->applications->countDocuments([
    "talent_id" => $_SESSION['user_id']
]);

$totalPending = $db->applications->countDocuments([
    "talent_id" => $_SESSION['user_id'],
    "status" => "Pending"
]);

$totalDiterima = $db->applications->countDocuments([
    "talent_id" => $_SESSION['user_id'],
    "status" => "Diterima"
]);

// Mengambil data aktivitas lamaran terbaru (Limit 5)
$recentApplications = $db->applications->find(
    ["talent_id" => $_SESSION['user_id']],
    [
        "sort" => ["_id" => -1],
        "limit" => 5
    ]
);

// Mengambil data proyek aktif terbaru (Limit 5)
$recentProjects = $db->projects->find(
    ["status" => "Aktif"],
    [
        "sort" => ["_id" => -1],
        "limit" => 5
    ]
);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Dashboard Talent - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --bg-card: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-link {
            text-decoration: none;
            color: inherit;
        }

        .stat-card-custom {
            background: var(--bg-card);
            padding: 24px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .stat-card-custom:hover {
            transform: translateY(-4px);
            border-color: var(--primary);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.1);
        }

        .stat-card-custom h3 {
            font-size: 14px;
            color: var(--text-muted);
            margin: 0 0 8px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card-custom .value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
        }

        .main-layout {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        .section-card {
            background: var(--bg-card);
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .item-link {
            text-decoration: none;
            color: inherit;
            display: block;
            margin-bottom: 12px;
        }

        .interactive-item {
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .interactive-item:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            transform: scale(1.01);
        }

        .quick-actions {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            border: 1px solid #e2e8f0;
            margin-top: 30px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn-modern {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-modern.primary {
            background: var(--primary);
            color: white;
        }

        .btn-modern.primary:hover {
            background: var(--primary-hover);
        }

        .btn-modern.secondary {
            background: white;
            color: var(--text-main);
            border: 1px solid #cbd5e1;
        }

        .btn-modern.secondary:hover {
            background: #f8fafc;
        }
    </style>
</head>

<body>

<div class="wrapper">

    <?php include "../includes/talent_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>Selamat Datang, <?= htmlspecialchars($_SESSION['nama']); ?> 👋</h3>
        </div>

        <div class="content">

            <div class="dashboard-grid">


                <a href="browse_projects.php" class="stat-link">
                    <div class="stat-card-custom" style="border-left: 4px solid #901a26;">
                        <h3>Total Project</h3>
                        <p class="value" style="color: #901a26;"><?= $totalProject?></p>
                    </div>
                </a>
                <a href="my_applications.php" class="stat-link">
                    <div class="stat-card-custom" style="border-left: 4px solid #0bf5f5;">
                        <h3>Total Lamaran</h3>
                        <p class="value" style="color: #0bf5f5;"><?= $totalLamaran ?></p>
                    </div>
                </a>

                <a href="my_applications.php" class="stat-link">
                    <div class="stat-card-custom" style="border-left: 4px solid #f59e0b;">
                        <h3>Pending</h3>
                        <p class="value" style="color: #d97706;"><?= $totalPending ?></p>
                    </div>
                </a>

                <a href="my_applications.php" class="stat-link">
                    <div class="stat-card-custom" style="border-left: 4px solid #10b981;">
                        <h3>Diterima</h3>
                        <p class="value" style="color: #059669;"><?= $totalDiterima ?></p>
                    </div>
                </a>

            </div>

            <div class="main-layout">

                <div class="section-card" style="flex: 2; min-width: 320px;">
                    <h2 style="font-size: 18px; margin-bottom: 20px;">📨 Aktivitas Lamaran Terakhir</h2>

                    <?php
                    $countActivity = 0;
                    foreach($recentApplications as $app) {
                        $countActivity++;
                        $status = $app->status ?? "Pending";
                        $projectIdStr = (string)$app->project_id;
                    ?>
                        <a href="project.php?id=<?= $projectIdStr ?>" class="item-link">
                            <div class="interactive-item">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                    <strong><?= htmlspecialchars($app->project_judul) ?></strong>
                                    
                                    <?php if($status == "Pending"): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php elseif($status == "Diterima"): ?>
                                        <span class="badge badge-success">Diterima</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Ditolak</span>
                                    <?php endif; ?>
                                </div>
                                <div style="margin-top: 8px;">
                                    <small style="color: var(--text-muted);">Melamar pada: <?= htmlspecialchars($app->created_at) ?></small>
                                </div>
                            </div>
                        </a>
                    <?php
                    }

                    if($countActivity == 0) {
                        echo '<p style="color: var(--text-muted); text-align:center; padding: 20px 0;">Belum ada aktivitas lamaran.</p>';
                    }
                    ?>
                </div>

                <div class="section-card" style="flex: 1; min-width: 280px;">
                    <h2 style="font-size: 18px; margin-bottom: 20px;">🔥 Project Terbaru Berstatus Aktif</h2>

                    <?php
                    $countProject = 0;
                    foreach($recentProjects as $project) {
                        $countProject++;
                        $projectIdStr = (string)$project->_id;
                    ?>
                        <a href="project.php?id=<?= $projectIdStr ?>" class="item-link">
                            <div class="interactive-item">
                                <strong style="color: var(--primary); display: block; margin-bottom: 4px;"><?= htmlspecialchars($project->judul) ?></strong>
                                <small style="color: var(--text-muted);">Kreator: <?= htmlspecialchars($project->owner_nama) ?></small>
                            </div>
                        </a>
                    <?php
                    }

                    if($countProject == 0) {
                        echo '<p style="color: var(--text-muted); text-align:center; padding: 20px 0;">Belum ada project aktif.</p>';
                    }
                    ?>
                </div>

            </div>

            <div class="quick-actions">
                <h2 style="font-size: 20px; margin-bottom: 8px;">🚀 Akses Cepat Fitur SkillConnect</h2>
                <p style="color: var(--text-muted); max-width: 500px; margin: 0 auto;">Temukan kecocokan tim, kelola berkas lamaran lomba, atau tingkatkan profil portfolio keahlian Anda di sini.</p>
                <div class="btn-group">
                    <a href="browse_projects.php" class="btn-modern primary">Cari Project & Lomba</a>
                    <a href="my_applications.php" class="btn-modern secondary">Riwayat Tracker Lamaran</a>
                </div>
            </div>

        </div>

    </div>
</div>

</body>
</html>