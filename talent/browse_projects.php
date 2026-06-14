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

// ==========================================
// CONFIGURATION: FILTER & PAGINATION
// ==========================================

// 1. Ambil input filter dari method GET
$search_keyword = isset($_GET['search']) ? trim($_GET['search']) : '';

// 2. Susun Query MongoDB dasar (Hanya proyek aktif)
$query_criteria = ["status" => "Aktif"];

// Jika user mengisi kolom pencarian, filter berdasarkan Judul atau Skill (Case-Insensitive)
if (!empty($search_keyword)) {
    $query_criteria['$or'] = [
        ["judul" => new MongoDB\BSON\Regex($search_keyword, "i")],
        ["skill" => new MongoDB\BSON\Regex($search_keyword, "i")]
    ];
}

// 3. Atur konfigurasi halaman (Pagination - 3 Project Per Halaman)
$limit = 3; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$skip = ($page - 1) * $limit;

// 4. Hitung total dokumen berdasarkan kriteria filter
$total_records = $db->projects->countDocuments($query_criteria);
$total_pages = ceil($total_records / $limit);

// 5. Ambil data proyek dari MongoDB dengan limit & skip
$projects = $db->projects->find($query_criteria, [
    "sort" => ["_id" => -1], 
    "limit" => $limit,
    "skip" => $skip
]);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Browse Project - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-hover: #1d4ed8;
            --text-dark: #1e293b;
            --text-gray: #64748b;
        }

        /* Tampilan Form Filter Modul */
        .filter-container {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        .filter-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-input {
            flex: 1;
            min-width: 250px;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }

        .filter-input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-filter {
            padding: 10px 20px;
            background: var(--primary-blue);
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-filter:hover {
            background: var(--primary-hover);
        }

        .btn-reset {
            padding: 10px 16px;
            background: #f1f5f9;
            color: var(--text-dark);
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            text-align: center;
            border: 1px solid #cbd5e1;
        }

        /* Proyek Card Custom */
        .project-card-custom {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease-in-out;
        }

        .project-card-custom:hover {
            border-color: var(--primary-blue);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.05);
        }

        .project-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 1p0x; 
        }

        .project-title-area {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .project-title-area h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0;
        }

        .project-meta-row {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            font-size: 14px;
            color: var(--text-gray);
            margin-bottom: 0; /* REVISI UTAMA: Dihapus margin bawahnya agar tidak berjarak jauh */
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .project-action-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #f1f5f9;
            padding-top: 5px; 
            margin-top: 5px;  
        }

        .skill-requirement {
            font-size: 13px;
            color: var(--text-gray);
        }

        .btn-detail {
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
        }

        /* Tampilan Navigasi Halaman (Pagination) */
        .pagination-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 25px;
            margin-bottom: 10px;
        }

        .pagination-item {
            padding: 8px 14px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: var(--text-dark);
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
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
    </style>
</head>

<body>

<div class="wrapper">

    <?php include "../includes/talent_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>🔎 Browse Project</h3>
        </div>

        <div class="content">

            <div class="page-container">

                <div class="form-card" style="margin-bottom: 15px;">
                    <h2>Temukan Project Terbaik</h2>
                    <p>Cari project yang sesuai dengan skill dan pengalaman Anda.</p>
                </div>

                <div class="filter-container">
                    <form action="" method="GET" class="filter-form">
                        <input 
                            type="text" 
                            name="search" 
                            class="filter-input" 
                            placeholder="Cari judul proyek atau kata kunci keahlian (contoh: Laravel)..." 
                            value="<?= htmlspecialchars($search_keyword) ?>"
                        >
                        <button type="submit" class="btn-filter">🔎 Cari Project</button>
                        
                        <?php if(!empty($search_keyword)): ?>
                            <a href="browse_projects.php" class="btn-reset">Reset Filter</a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php
                $project_count = 0;
                foreach($projects as $project)
                {
                    $project_count++;
                    $project_id_str = (string)$project->_id;
                    
                    $review_cursor = $db->reviews->find([
                        "project_id" => $project->_id 
                    ]);

                    $total_rating = 0;
                    $jumlah_ulasan = 0;

                    foreach($review_cursor as $rev) {
                        if(isset($rev->rating)) {
                            $total_rating += (float)$rev->rating;
                            $jumlah_ulasan++;
                        }
                    }

                    $rata_rata_rating = ($jumlah_ulasan > 0) ? ($total_rating / $jumlah_ulasan) : 0;
                ?>

                <div class="project-card-custom">
                    
                    <div class="project-header-row">
                        <div class="project-title-area">
                            <h2><?= htmlspecialchars((string)$project->judul) ?></h2>
                            
                            <?php 
                            if ($rata_rata_rating > 0) {
                                echo '<span style="background: #fef9c3; color: #854d0e; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-flex; align-items: center; gap: 4px; border: 1px solid #fef08a;">';
                                echo '⭐ ' . number_format($rata_rata_rating, 1);
                                echo ' <span style="font-weight: normal; font-size: 11px; color: #713f12;">(' . $jumlah_ulasan . ' Ulasan)</span>';
                                echo '</span>';
                            } else {
                                echo '<span style="background: #f1f5f9; color: #64748b; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 500;">Belum Ada Ulasan</span>';
                            }
                            ?>
                        </div>
                        
                        <span class="badge badge-success">Aktif</span>
                    </div>

                    <div class="project-meta-row">
                        <div class="meta-item">
                            <span>👤</span> <b>Owner:</b> <?= htmlspecialchars((string)$project->owner_nama) ?>
                        </div>
                        <div style="color: #cbd5e1;">|</div>
                        <div class="meta-item">
                            <span>📅</span> <b>Dibuat:</b> <?= htmlspecialchars((string)$project->created_at) ?>
                        </div>
                    </div>

                    <div class="project-action-row">
                        <div class="skill-requirement">
                            <span>🛠️</span> <b>Skill Dibutuhkan:</b> <span style="color: var(--text-dark); font-weight: 500;"><?= htmlspecialchars((string)($project->skill ?? '-')) ?></span>
                        </div>
                        
                        <a href="project.php?id=<?= $project_id_str ?>" class="btn btn-primary btn-detail">
                            Detail Project →
                        </a>
                    </div>

                </div>

                <?php
                }

                if($project_count === 0) {
                    echo '<div class="project-card-custom" style="text-align: center; padding: 40px; color: var(--text-gray);">';
                    echo '<h3>Proyek tidak ditemukan</h3>';
                    echo '<p>Tidak ada proyek aktif yang cocok dengan kata kunci pencarian Anda.</p>';
                    echo '</div>';
                }
                ?>

                <?php if($total_pages > 1): ?>
                    <div class="pagination-container">
                        
                        <a 
                            href="?page=<?= $page - 1 ?><?= !empty($search_keyword) ? '&search='.urlencode($search_keyword) : '' ?>" 
                            class="pagination-item <?= ($page <= 1) ? 'disabled' : '' ?>"
                        >
                            &laquo; Prev
                        </a>

                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <a 
                                href="?page=<?= $i ?><?= !empty($search_keyword) ? '&search='.urlencode($search_keyword) : '' ?>" 
                                class="pagination-item <?= ($page == $i) ? 'active' : '' ?>"
                            >
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <a 
                            href="?page=<?= $page + 1 ?><?= !empty($search_keyword) ? '&search='.urlencode($search_keyword) : '' ?>" 
                            class="pagination-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>"
                        >
                            Next &raquo;
                        </a>

                    </div>
                <?php endif; ?>

            </div>

        </div>

    </div>
</div>

</body>
</html>