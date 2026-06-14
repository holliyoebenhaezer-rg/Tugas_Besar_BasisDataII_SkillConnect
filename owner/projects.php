<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId; 

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "owner"
){
    header("Location: ../auth/login.php");
    exit;
}

// Cek apakah user sedang meminta DETAIL proyek spesifik atau melihat SEMUA proyek
$project_id = $_GET['id'] ?? null;
$projectArray = [];
$total_pages = 1;
$page = 1;

if ($project_id) {
    // Mode Detail: Cari 1 project saja berdasarkan ID
    try {
        $project_single = $db->projects->findOne([
            "_id" => new ObjectId($project_id),
            "owner_id" => $_SESSION['user_id']
        ]);
        $projectArray = $project_single ? [$project_single] : [];
    } catch (Exception $e) {
        $projectArray = [];
    }
} else {
    // Mode Semua: Tampilkan seluruh project milik owner dengan PAGINATION (3 Project per halaman)
    $limit = 3; 
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) { $page = 1; }
    $skip = ($page - 1) * $limit;

    $query_criteria = ["owner_id" => $_SESSION['user_id']];
    
    // Hitung total dokumen proyek owner ini
    $total_records = $db->projects->countDocuments($query_criteria);
    $total_pages = ceil($total_records / $limit);

    $projects = $db->projects->find($query_criteria, [
        "sort" => ["_id" => -1], // Proyek terbaru tampil paling atas
        "limit" => $limit,
        "skip" => $skip
    ]);
    
    $projectArray = iterator_to_array($projects);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $project_id ? "Detail Project" : "Project Saya" ?> - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-hover: #1d4ed8;
            --text-dark: #1e293b;
            --text-gray: #64748b;
        }

        /* Styling List Minimalis Modern */
        .project-list-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease-in-out;
        }

        .project-list-card:hover {
            border-color: var(--primary-blue);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.04);
        }

        .row-align {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .info-col {
            display: flex;
            flex-direction: column;
            gap: 4px;
            flex: 1;
            min-width: 250px;
        }

        .info-col h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .info-col p {
            margin: 0;
            font-size: 13.5px;
            color: var(--text-gray);
        }

        .action-col {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Detail View Styling */
        .detail-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        .detail-card h2 {
            margin: 0 0 10px 0;
            font-size: 22px;
            color: var(--text-dark);
        }

        .detail-grid-info {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px 20px;
            margin: 15px 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 14px;
        }

        .detail-grid-info p {
            margin: 0;
            color: var(--text-dark);
        }

        /* Navigasi Pagination */
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            margin-top: 25px;
        }

        .pagination-item {
            padding: 8px 14px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: var(--text-dark);
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .pagination-item:hover {
            border-color: var(--primary-blue);
            color: var(--primary-blue);
        }

        .pagination-item.active {
            background: var(--primary-blue);
            color: #ffffff;
            border-color: var(--primary-blue);
            cursor: default;
        }

        .pagination-item.disabled {
            background: #f1f5f9;
            color: #94a3b8;
            border-color: #e2e8f0;
            pointer-events: none;
        }

        .mini-btn {
            padding: 6px 12px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }
    </style>
</head>

<body>

<div class="wrapper">

    <?php include "../includes/owner_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>📁 <?= $project_id ? "🔎 Detail Project" : "Project Saya" ?></h3>
        </div>

        <div class="content">
            <div class="page-container">

                <div class="form-card" style="margin-bottom: 20px;">
                    <h2><?= $project_id ? "Detail Informasi Project" : "Kelola Project" ?></h2>
                    <p><?= $project_id ? "Berikut adalah rincian lengkap dari project yang Anda pilih." : "Buat project baru dan kelola project yang sedang berjalan." ?></p>
                    <br>
                    <?php if($project_id): ?>
                        <a href="projects.php" class="btn" style="background: #64748b; color: white; text-decoration: none; border-radius: 6px;">
                            ← Kembali ke Semua Project
                        </a>
                    <?php else: ?>
                        <a href="create_project.php" class="btn btn-primary" style="text-decoration: none; border-radius: 6px;">
                            + Buat Project Baru
                        </a>
                    <?php endif; ?>
                </div>

                <?php if(count($projectArray) == 0): ?>
                    <div class="project-card" style="text-align: center; padding: 40px 20px;">
                        <h2>Project Tidak Ditemukan</h2>
                        <p style="color: var(--text-gray); margin-top: 5px;">Project yang Anda cari tidak ada atau Anda tidak memiliki akses.</p>
                    </div>
                <?php else: ?>

                    <?php 
                    foreach($projectArray as $project) {
                        $status = $project->status ?? "Aktif";
                        $totalPelamar = $db->applications->countDocuments([
                            "project_id" => (string)$project->_id
                        ]);
                    ?>

                        <?php if($project_id): ?>
                            <div class="detail-card">
                                <h2><?= htmlspecialchars($project->judul) ?></h2>
                                
                                <?php if($status == "Aktif"): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Draft</span>
                                <?php endif; ?>

                                <div style="margin-top: 20px;">
                                    <strong style="color: var(--text-dark); display: block; margin-bottom: 6px;">📄 Deskripsi Lengkap:</strong>
                                    <p style="color: #334155; line-height: 1.6; margin: 0;"><?= htmlspecialchars($project->deskripsi) ?></p>
                                </div>

                                <div class="detail-grid-info">
                                    <p>🛠️ <b>Skill Dibutuhkan:</b> <?= htmlspecialchars($project->skill) ?></p>
                                    <p>👥 <b>Total Pelamar Masuk:</b> <span style="font-weight: bold; color: var(--primary-blue);"><?= $totalPelamar ?> Orang</span></p>
                                    <p>📅 <b>Tanggal Diterbitkan:</b> <?= htmlspecialchars($project->created_at) ?></p>
                                </div>

                                <div style="display: flex; gap: 10px; margin-top: 20px; border-top: 1px solid #f1f5f9; padding-top: 15px;">
                                    <a href="edit_project.php?id=<?= (string)$project->_id ?>" class="btn btn-primary" style="text-decoration: none; border-radius: 6px;">✏ Edit Proyek</a>
                                    <a href="delete_project.php?id=<?= (string)$project->_id ?>" class="btn btn-danger" style="text-decoration: none; border-radius: 6px;" onclick="return confirm('Yakin ingin menghapus project ini?')">🗑 Hapus</a>
                                </div>
                            </div>

                        <?php else: ?>
                            <div class="project-list-card">
                                <div class="row-align">
                                    
                                    <div class="info-col">
                                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                            <h2><?= htmlspecialchars($project->judul) ?></h2>
                                            <?php if($status == "Aktif"): ?>
                                                <span class="badge badge-success" style="padding: 2px 8px; font-size: 11px;">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning" style="padding: 2px 8px; font-size: 11px;">Draft</span>
                                            <?php endif; ?>
                                        </div>
                                        <p style="margin-top: 2px;">🛠️ <b>Skill:</b> <?= htmlspecialchars($project->skill) ?></p>
                                        <p style="font-size: 12.5px; color: var(--text-gray);">👥 Pelamar: <b><?= $totalPelamar ?> Orang</b> &nbsp;|&nbsp; 📅 <?= htmlspecialchars($project->created_at) ?></p>
                                    </div>

                                    <div class="action-col">
                                        <a href="projects.php?id=<?= (string)$project->_id ?>" class="mini-btn" style="background: #f1f5f9; color: var(--text-dark); border: 1px solid #cbd5e1;">🔎 Detail</a>
                                        <a href="edit_project.php?id=<?= (string)$project->_id ?>" class="mini-btn btn-primary">✏ Edit</a>
                                        <a href="delete_project.php?id=<?= (string)$project->_id ?>" class="mini-btn btn-danger" onclick="return confirm('Yakin ingin menghapus project ini?')">🗑 Hapus</a>
                                    </div>

                                </div>
                            </div>
                        <?php endif; ?>

                    <?php 
                    } 
                    ?>

                    <?php if(!$project_id && $total_pages > 1): ?>
                        <div class="pagination-container">
                            <a href="?page=<?= $page - 1 ?>" class="pagination-item <?= ($page <= 1) ? 'disabled' : '' ?>">&laquo; Prev</a>
                            
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?= $i ?>" class="pagination-item <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                            
                            <a href="?page=<?= $page + 1 ?>" class="pagination-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">Next &raquo;</a>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

</body>
</html>