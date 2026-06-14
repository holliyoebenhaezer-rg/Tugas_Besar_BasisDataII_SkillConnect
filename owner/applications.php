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

// ==========================================
// CONFIGURATION: PAGINATION (3 Pelamar Per Halaman)
// ==========================================
$limit = 3; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$skip = ($page - 1) * $limit;

$query_criteria = ["owner_id" => $_SESSION['user_id']];

// Hitung total dokumen pelamar milik owner ini
$total_records = $db->applications->countDocuments($query_criteria);
$total_pages = ceil($total_records / $limit);

// Ambil data dari MongoDB dengan batasan limit dan skip
$applications = $db->applications->find($query_criteria, [
    "sort" => ["_id" => -1], // Pelamar terbaru muncul di atas
    "limit" => $limit,
    "skip" => $skip
]);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelamar Project - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-hover: #1d4ed8;
            --text-dark: #1e293b;
            --text-gray: #64748b;
        }

        /* Kontainer Utama Pengisian Data Text Kiri */
        .talent-info-block {
            display: flex;
            flex-direction: column;
            gap: 4px; /* Merapatkan jarak tulisan atas bawah menjadi 4px */
        }

        .talent-info-block h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .talent-info-block p {
            margin: 0;
            font-size: 14px;
            color: var(--text-dark);
        }

        .talent-info-block .date-text {
            color: var(--text-gray);
            font-size: 13px;
        }

        .action-flex-right {
            text-align: right; 
            display: flex; 
            align-items: center; 
            gap: 12px;
        }

        /* Navigasi Halaman Pagination */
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

    <?php include "../includes/owner_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>👨‍💻 Daftar Pelamar</h3>
        </div>

        <div class="content">
            <div class="page-container">

                <div class="form-card" style="margin-bottom: 20px;">
                    <h2>Manajemen Berkas Pelamar</h2>
                    <p>Tinjau portfolio talenta yang masuk, berikan tanggapan instruksi lanjutan, atau lakukan penolakan berkas secara efisien.</p>
                </div>

                <?php
                $app_count = 0;
                foreach($applications as $app)
                {
                    $app_count++;
                    $status = $app->status ?? "Pending";
                    $komentar = $app->komentar ?? "";
                ?>

                <div class="project-card" style="margin-bottom: 16px; padding: 20px;">

                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:15px;">

                        <div class="talent-info-block">
                            <h2>👤 <?= htmlspecialchars($app->talent_nama) ?></h2>
                            <p>📁 <b>Project:</b> <span style="color: var(--primary-blue); font-weight: 600;"><?= htmlspecialchars($app->project_judul) ?></span></p>
                            <p class="date-text">📅 <b>Apply At:</b> <?= htmlspecialchars($app->created_at) ?></p>
                        </div>

                        <div class="action-flex-right">
                            <a href="review_talent.php?id=<?= $app->talent_id ?>" class="btn btn-primary" style="padding: 6px 14px; font-size: 13px; font-weight: 600; border-radius: 6px; text-decoration: none;">
                                🔎 Review Profil
                            </a>

                            <?php if($status == "Pending"): ?>
                                <span class="badge badge-warning" style="margin:0;">Pending</span>
                            <?php elseif($status == "Diterima"): ?>
                                <span class="badge badge-success" style="margin:0;">Diterima</span>
                            <?php else: ?>
                                <span class="badge badge-danger" style="margin:0;">Ditolak</span>
                            <?php endif; ?>
                        </div>

                    </div>

                    <?php if($status == "Pending"): ?>
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #f1f5f9;">
                            <form action="update_status.php" method="POST">
                                <input type="hidden" name="id" value="<?= (string)$app->_id ?>">
                                
                                <label style="font-size: 13px; font-weight: bold; color: #475569; display: block; margin-bottom: 6px;">
                                    📝 Berikan Catatan / Alasan Tanggapan:
                                </label>
                                
                                <textarea 
                                    name="komentar" 
                                    placeholder="Tulis instruksi link grup koordinasi lomba jika DITERIMA, atau berikan alasan membangun jika DITOLAK..." 
                                    style="width: 100%; min-height: 55px; padding: 10px; margin-bottom: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit; box-sizing: border-box; resize: vertical; font-size: 13.5px;"
                                    required></textarea>
                                
                                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                                    <button type="submit" name="status" value="Diterima" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 6px; cursor: pointer;">
                                        ✔️ Terima Pelamar
                                    </button>
                                    <button type="submit" name="status" value="Ditolak" class="btn" style="padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 6px; background: #dc2626; color: white; cursor: pointer;">
                                        ❌ Tolak Pelamar
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if($status != "Pending" && !empty($komentar)): ?>
                        <div style="margin-top: 15px; padding: 12px 16px; font-size: 13.5px; border-radius: 8px; border-left: 4px solid <?= ($status == 'Diterima') ? '#16a34a' : '#dc2626' ?>; background: <?= ($status == 'Diterima') ? '#f0fdf4' : '#fef2f2' ?>; color: <?= ($status == 'Diterima') ? '#166534' : '#991b1b' ?>; width: 100%; box-sizing: border-box;">
                            <strong style="display: block; margin-bottom: 3px;">
                                <?= ($status == 'Diterima') ? '💡 Komentar Kelulusan Anda:' : '❌ Catatan Penolakan Anda:' ?>
                            </strong>
                            <div style="line-height: 1.5; font-style: italic;">
                                "<?= htmlspecialchars($komentar) ?>"
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

                <?php
                }

                if($app_count === 0) {
                    echo '<div class="project-card" style="text-align: center; padding: 40px; color: var(--text-gray);">';
                    echo '<h3>Belum ada pelamar</h3>';
                    echo '<p>Belum ada berkas lamaran dari talent yang masuk untuk project Anda.</p>';
                    echo '</div>';
                }
                ?>

                <?php if($total_pages > 1): ?>
                    <div class="pagination-container">
                        <a href="?page=<?= $page - 1 ?>" class="pagination-item <?= ($page <= 1) ? 'disabled' : '' ?>">&laquo; Prev</a>
                        
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?= $i ?>" class="pagination-item <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        
                        <a href="?page=<?= $page + 1 ?>" class="pagination-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">Next &raquo;</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

</body>
</html>