<?php

session_start();

require_once "../config/database.php";

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "owner"
){
    header("Location: ../auth/login.php");
    exit;
}

// Menghitung statistik berdasarkan data real MongoDB milik Owner saat ini
$totalProject = $db->projects->countDocuments([
    "owner_id" => $_SESSION['user_id']
]);

$totalPelamar = $db->applications->countDocuments([
    "owner_id" => $_SESSION['user_id']
]);

$projectAktif = $db->projects->countDocuments([
    "owner_id" => $_SESSION['user_id'],
    "status" => "Aktif"
]);

// Mengambil data aktivitas pelamar terbaru (Limit 5)
$recentApplications = $db->applications->find(
    ["owner_id" => $_SESSION['user_id']],
    [
        "sort" => ["_id" => -1],
        "limit" => 5
    ]
);

// Mengambil data proyek milik owner terbaru (Limit 5)
$recentProjects = $db->projects->find(
    ["owner_id" => $_SESSION['user_id']],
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Owner - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --owner-theme: #0f172a;
            --owner-accent: #3b82f6;
            --owner-accent-hover: #2563eb;
            --bg-card: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
        }

        .owner-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-link-box {
            text-decoration: none;
            color: inherit;
        }

        .stat-card-owner {
            background: var(--bg-card);
            padding: 24px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        .stat-card-owner:hover {
            transform: translateY(-4px);
            border-color: var(--owner-accent);
            box-shadow: 0 12px 24px rgba(59, 130, 246, 0.08);
        }

        .stat-card-owner h3 {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0 0 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .stat-card-owner .value-box {
            font-size: 34px;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .owner-split-layout {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        .panel-card {
            background: var(--bg-card);
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        .clickable-row {
            text-decoration: none;
            color: inherit;
            display: block;
            margin-bottom: 12px;
        }

        .interactive-row-item {
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .interactive-row-item:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            transform: translateX(4px);
        }

        /* CSS BARU: Style untuk tombol mini review di list aktivitas */
        .btn-mini-review {
            display: inline-block;
            background: var(--owner-accent);
            color: white !important;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-mini-review:hover {
            background: var(--owner-accent-hover);
        }

        .owner-footer-action {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: white;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin-top: 30px;
        }

        .btn-owner-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn-owner-style {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-block;
        }

        .btn-owner-style.primary {
            background: var(--owner-accent);
            color: white;
        }

        .btn-owner-style.primary:hover {
            background: var(--owner-accent-hover);
        }

        .btn-owner-style.secondary {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-owner-style.secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }
    </style>
</head>

<body>

<div class="wrapper">

    <?php include "../includes/owner_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?>  <span style="font-size:13px; background:#e2e8f0; color:#334155; padding:4px 10px; border-radius:20px; margin-left:10px;">Owner Panel</span></h3>
        </div>

        <div class="content">

        <div class="owner-grid">

            <a href="projects.php" class="stat-link-box">
                <div class="stat-card-owner" style="border-top: 3px solid #f59e0b;">
                    <h3>Total Project</h3>
                    <div class="value-box">
                        <span style="color: #d97706;"><?= $totalProject ?></span>
                        <span style="font-size: 20px;">📁</span>
                    </div>
                </div>
            </a>

            <a href="applications.php" class="stat-link-box">
                <div class="stat-card-owner" style="border-top: 3px solid #3931c3;">
                    <h3>Total Pelamar</h3>
                    <div class="value-box">
                        <span style="color: #3931c3;"><?= $totalPelamar ?></span>
                        <span style="font-size: 20px;">👤</span>
                    </div>
                </div>
            </a>

            <a href="projects.php" class="stat-link-box">
                <div class="stat-card-owner" style="border-top: 3px solid #10b981;">
                    <h3>Project Aktif</h3>
                    <div class="value-box">
                        <span style="color: #059669;"><?= $projectAktif ?></span>
                        <span style="font-size: 20px;">⚡</span>
                    </div>
                </div>
            </a>

        </div>

            <div class="owner-split-layout">

                <div class="panel-card" style="flex: 2; min-width: 320px;">
                    <h2 style="font-size: 18px; margin-bottom: 18px;">📥 Aktivitas Masuk Pelamar</h2>

                    <?php
                    $countApp = 0;
                    foreach($recentApplications as $app) {
                        $countApp++;
                        $appStatus = $app->status ?? "Pending";
                        $talentIdStr = (string)$app->talent_id;
                    ?>
                        <div class="interactive-row-item" style="margin-bottom: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                
                                <a href="applications.php" style="text-decoration: none; color: inherit; flex: 1; min-width: 200px;">
                                    <div>
                                        <strong style="color: #1e293b;"><?= htmlspecialchars($app->talent_nama) ?></strong>
                                    
                                        <span style="font-weight: 600; font-size: 13px; color: var(--owner-accent);"><?= htmlspecialchars($app->project_judul) ?></span>
                                    </div>
                                    <div style="margin-top: 4px;">
                                        <small style="color: var(--text-muted); font-size: 12px;">Waktu Kirim: <?= htmlspecialchars($app->created_at) ?></small>
                                    </div>
                                </a>
                                
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    
                                    <a href="review_talent.php?id=<?= $talentIdStr ?>" class="btn-mini-review">
                                         Review
                                    </a>

                                    <?php if($appStatus == "Pending"): ?>
                                        <span class="badge badge-warning" style="margin: 0;">Pending</span>
                                    <?php elseif($appStatus == "Diterima"): ?>
                                        <span class="badge badge-success" style="margin: 0;">Diterima</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger" style="margin: 0;">Ditolak</span>
                                    <?php endif; ?>
                                    
                                </div>

                            </div>
                        </div>
                    <?php
                    }

                    if($countApp == 0) {
                        echo '<p style="color: var(--text-muted); text-align:center; padding: 30px 0;">Belum ada berkas lamaran masuk dari talent.</p>';
                    }
                    ?>
                </div>

                <div class="panel-card" style="flex: 1; min-width: 280px;">
                    <h2 style="font-size: 18px; margin-bottom: 18px;">📁 Proyek Anda</h2>

                    <?php
                    $countProj = 0;
                    foreach($recentProjects as $project) {
                        $countProj++;
                        $projIdStr = (string)$project->_id;
                    ?>
                        <a href="projects.php?id=<?= $projIdStr ?>" class="clickable-row">
                            <div class="interactive-row-item">
                                <strong style="color: #0f172a; display: block; margin-bottom: 4px;"><?= htmlspecialchars($project->judul) ?></strong>
                                <span style="font-size: 12px; background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 4px; font-weight: bold;">
                                    Lihat Detail & Rincian →
                                </span>
                            </div>
                        </a>
                    <?php
                    }

                    if($countProj == 0) {
                        echo '<p style="color: var(--text-muted); text-align:center; padding: 30px 0;">Anda belum mempublikasikan project.</p>';
                    }
                    ?>
                </div>

            </div>

            <div class="owner-footer-action">
                <h2 style="font-size: 20px; margin-bottom: 8px;">Manajemen Tim & Kompetensi Lomba</h2>
                <p style="color: #94a3b8; max-width: 600px; margin: 0 auto; font-size: 14px;">Gunakan dashboard ini untuk menyaring talent terbaik berdasarkan portofolio, memverifikasi kualifikasi keahlian, and menyusun tim inti proyek Anda.</p>
                <div class="btn-owner-group">
                    <a href="create_project.php" class="btn-owner-style primary">+ Buat Postingan Project Baru</a>
                    <a href="applications.php" class="btn-owner-style secondary">Kelola Seluruh Pelamar</a>
                </div>
            </div>

        </div>

    </div>
</div>

</body>
</html>