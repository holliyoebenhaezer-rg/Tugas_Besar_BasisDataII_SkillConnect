<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId;

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "talent"
){
    header("Location: ../auth/login.php");
    exit;
}

// ==========================================
// CONFIGURATION: FILTER STATUS & PAGINATION
// ==========================================

$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$query_criteria = ["talent_id" => $_SESSION['user_id']];

if (!empty($filter_status)) {
    $query_criteria['status'] = $filter_status;
}

$limit = 3; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$skip = ($page - 1) * $limit;

$total_records = $db->applications->countDocuments($query_criteria);
$total_pages = ceil($total_records / $limit);

$applications = $db->applications->find($query_criteria, [
    "sort" => ["_id" => -1], 
    "limit" => $limit,
    "skip" => $skip,
    'typeMap' => ['root' => 'object', 'document' => 'object']
]);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Lamaran Saya - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --primary-blue: #2563eb;
            --text-dark: #1e293b;
            --text-gray: #64748b;
        }

        /* Kontainer teks informasi proyek agar rapat ke bawah */
        .project-info-text {
            display: flex;
            flex-direction: column;
            gap: 4px; /* Mengatur jarak vertikal antar tulisan sekecil 4px */
        }

        .project-info-text h2 {
            margin: 0; /* Menghilangkan margin bawaan h2 */
            font-size: 18px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .project-info-text p {
            margin: 0; /* Menghilangkan margin bawaan p */
            font-size: 14px;
            color: var(--text-dark);
        }

        .project-info-text .date-text {
            color: var(--text-gray);
            font-size: 13px;
        }

        /* Navigasi Halaman (Pagination) */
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

        .filter-badge-info {
            background: #e0f2fe;
            color: #0369a1;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

<div class="wrapper">

    <?php include "../includes/talent_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>📨 Lamaran Saya</h3>
        </div>

        <div class="content">
            <div class="page-container">

                <div class="form-card">
                    <h2>Job Tracker</h2>
                    <p>Pantau seluruh lamaran yang telah Anda kirim dan berikan feedback reputasi proyek.</p>
                </div>

                <?php if(isset($_GET['pesan']) && $_GET['pesan'] == 'review_sukses'): ?>
                    <div style="background: #f0fdf4; border-left: 4px solid #10b981; padding: 12px; margin-bottom: 20px; color: #15803d; border-radius: 4px;">
                        ✓ Terima kasih! Ulasan dan rating proyek Anda berhasil disimpan.
                    </div>
                <?php endif; ?>

                <?php if(!empty($filter_status)): ?>
                    <div class="filter-badge-info">
                        <span>🔍 Menampilkan status lamaran: <strong><?= htmlspecialchars($filter_status) ?></strong></span>
                        <a href="my_applications.php" style="color: #0284c7; text-decoration: underline; font-size: 11px;">Lihat Semua</a>
                    </div>
                <?php endif; ?>

                <?php
                $count = 0;

                foreach($applications as $app)
                {
                    $count++;
                    $status = $app->status ?? "Pending";
                    $komentarOwner = $app->komentar ?? "";
                    $app_id_string = (string)$app->_id;

                    $sudah_review = $db->reviews->findOne([
                        "application_id" => new ObjectId($app_id_string),
                        "talent_id" => new ObjectId($_SESSION['user_id'])
                    ]);
                ?>

                <div class="project-card" style="margin-bottom: 20px; padding: 20px;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap: 15px;">
                        
                        <div class="project-info-text">
                            <h2><?= htmlspecialchars((string)$app->project_judul) ?></h2>
                            <p>👤 <b>Owner:</b> <?= htmlspecialchars((string)($app->owner_nama ?? "Owner")) ?></p>
                            <p class="date-text">📅 <b>Tanggal Apply:</b> <?= htmlspecialchars((string)$app->created_at) ?></p>
                        </div>

                        <div style="text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 10px;">
                            
                            <?php if($status == "Pending"): ?>
                                <span class="badge badge-warning">Pending</span>
                            <?php elseif($status == "Diterima"): ?>
                                <span class="badge badge-success">Diterima</span>
                                
                                <div style="margin-top: 2px;">
                                    <?php if(!$sudah_review): ?>
                                        <a href="give_review.php?app_id=<?= $app_id_string ?>" 
                                           class="btn" 
                                           style="background: #f59e0b; color: white; padding: 6px 12px; font-size: 12px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block;">
                                             ⭐ Beri Rating Proyek
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #16a34a; font-weight: bold; font-size: 13px; display: inline-block; background: #e8f5e9; padding: 4px 10px; border-radius: 4px;">
                                            ✓ Sudah Diberi Ulasan
                                        </span>
                                    <?php endif; ?>
                                </div>

                            <?php else: ?>
                                <span class="badge badge-danger">Ditolak</span>
                            <?php endif; ?>

                        </div>
                    </div>

                    <?php if(!empty($komentarOwner)): ?>
                        <div style="margin-top: 15px; padding: 12px 16px; font-size: 14px; border-radius: 8px; border-left: 4px solid <?= ($status == 'Diterima') ? '#16a34a' : '#dc2626' ?>; background: <?= ($status == 'Diterima') ? '#f0fdf4' : '#fef2f2' ?>; color: <?= ($status == 'Diterima') ? '#166534' : '#991b1b' ?>; width: 100%; box-sizing: border-box;">
                            <strong style="display: block; margin-bottom: 4px;">
                                <?= ($status == 'Diterima') ? '💡 Arahan Owner:' : '❌ Alasan Penolakan:' ?>
                            </strong>
                            <div style="line-height: 1.5; font-style: italic;">
                                <?= htmlspecialchars((string)$komentarOwner) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

                <?php
                }

                if($count == 0)
                {
                ?>
                    <div class="project-card" style="text-align: center; padding: 30px;">
                        <h3>Tidak Ada Lamaran</h3>
                        <p style="color: var(--text-gray); margin-top: 5px;">Anda belum memiliki riwayat data lamaran pada kategori ini.</p>
                        <br>
                        <a href="browse_projects.php" class="btn btn-primary" style="text-decoration: none;">
                            Cari Project Sekarang
                        </a>
                    </div>
                <?php
                }
                ?>

                <?php if($total_pages > 1): ?>
                    <div class="pagination-container">
                        
                        <a 
                            href="?page=<?= $page - 1 ?><?= !empty($filter_status) ? '&status='.urlencode($filter_status) : '' ?>" 
                            class="pagination-item <?= ($page <= 1) ? 'disabled' : '' ?>"
                        >
                            &laquo; Prev
                        </a>

                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <a 
                                href="?page=<?= $i ?><?= !empty($filter_status) ? '&status='.urlencode($filter_status) : '' ?>" 
                                class="pagination-item <?= ($page == $i) ? 'active' : '' ?>"
                            >
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <a 
                            href="?page=<?= $page + 1 ?><?= !empty($filter_status) ? '&status='.urlencode($filter_status) : '' ?>" 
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