<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId;

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "admin"
){
    header("Location: ../auth/login.php");
    exit;
}

// PROSES AKSI: Menurunkan/Menghapus Konten Project (Ubah status ke Nonaktif/Selesai)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $statusProyek = ($_GET['action'] == 'take-down') ? 'Nonaktif' : 'Aktif';

    $db->projects->updateOne(
        ["_id" => new ObjectId($id)],
        ['$set' => ["status" => $statusProyek]]
    );

    header("Location: projects.php?status=updated");
    exit;
}

// ==========================================
// CONFIGURATION: PAGINATION (5 Project Per Halaman Admin)
// ==========================================
$limit = 5; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$skip = ($page - 1) * $limit;

// Hitung total seluruh project di platform
$total_records = $db->projects->countDocuments([]);
$total_pages = ceil($total_records / $limit);

// Mengambil seluruh data project dengan limit & skip
$projects = $db->projects->find([], [
    "sort" => ["_id" => -1], // Project terbaru di atas
    "limit" => $limit,
    "skip" => $skip
]);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderasi Project - Admin Console</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --admin-accent: #6366f1;
            --text-main: #1e293b;
            --text-muted: #64748b;
        }
        
        .admin-table-wrapper {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 14px;
        }

        .admin-table th {
            background: #f8fafc;
            padding: 16px 12px;
            font-weight: 600;
            color: var(--text-main);
            border-bottom: 2px solid #e2e8f0;
        }

        .admin-table td {
            padding: 16px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }

        .admin-table tbody tr:hover {
            background-color: #f8fafc;
        }

        .mini-btn-admin {
            padding: 6px 12px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            border: 1px solid transparent;
        }

        /* Pagination Styling */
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
            color: var(--text-main);
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .pagination-item:hover {
            border-color: var(--admin-accent);
            color: var(--admin-accent);
        }

        .pagination-item.active {
            background: var(--admin-accent);
            color: #ffffff;
            border-color: var(--admin-accent);
            cursor: default;
        }

        .pagination-item.disabled {
            background: #f1f5f9;
            color: #94a3b8;
            border-color: #e2e8f0;
            pointer-events: none;
        }

        /* MODAL STYLING (Untuk Sembunyikan Deskripsi) */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-box {
            background: #ffffff;
            border-radius: 12px;
            width: 100%;
            max-width: 550px;
            padding: 25px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
            position: relative;
            animation: fadeIn 0.25s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
</head>

<body>

<div class="wrapper">

    <?php include "../includes/admin_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>📁 Moderasi Project</h3>
        </div>

        <div class="content">
            <div class="page-container" style="display: flex; flex-direction: column; gap: 20px;">

                <div class="form-card" style="margin: 0;">
                    <h2>Kontrol Publikasi Project Global</h2>
                    <p>Lakukan pemeriksaan berkala terhadap rincian brief kerja dan kualifikasi yang diajukan oleh Owner untuk menjaga keamanan bursa kerja platform.</p>
                </div>

                <?php if(isset($_GET['status']) && $_GET['status'] == 'updated'): ?>
                    <div style="background: #f0fdf4; border-left: 4px solid #10b981; padding: 12px; color: #15803d; border-radius: 6px; font-size: 14px; font-weight: bold;">
                        ✓ Status publikasi proyek berhasil disinkronisasikan secara global!
                    </div>
                <?php endif; ?>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Informasi Project</th>
                                <th>Kreator (Owner)</th>
                                <th>Skill Kunci</th>
                                <th>Status</th>
                                <th style="text-align: center;">Tindakan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $count = 0;
                            foreach($projects as $project): 
                                $count++;
                                $status = $project->status ?? "Aktif";
                                $desc_js = json_encode($project->deskripsi ?? '');
                                $judul_js = json_encode($project->judul ?? '');
                                $created_js = json_encode($project->created_at ?? '-');
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars((string)$project->judul) ?></strong>
                                    <br><small style="color: var(--text-muted);">Dibuat: <?= htmlspecialchars((string)$project->created_at) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars((string)$project->owner_nama) ?></strong>
                                </td>
                                <td>
                                    <span style="color: var(--admin-accent); font-weight: 500;">
                                        <?= htmlspecialchars((string)($project->skill ?? '-')) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($status == 'Aktif'): ?>
                                        <span class="badge badge-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; gap: 6px;">
                                        
                                        <button type="button" class="mini-btn-admin" style="background: #f1f5f9; color: var(--text-main); border-color: #cbd5e1;" 
                                                onclick='bukaModal(<?= $judul_js ?>, <?= $desc_js ?>, <?= $created_js ?>)'>
                                            🔎 Detail
                                        </button>

                                        <?php if($status == 'Aktif'): ?>
                                            <a href="projects.php?action=take-down&id=<?= (string)$project->_id ?>" 
                                               class="mini-btn-admin" 
                                               style="background: #dc2626; color: white;"
                                               onclick="return confirm('Apakah Anda yakin ingin menurunkan (Take Down) project ini dari bursa kerja?')">
                                               🛑 Take Down
                                            </a>
                                        <?php else: ?>
                                            <a href="projects.php?action=activate&id=<?= (string)$project->_id ?>" 
                                               class="mini-btn-admin" 
                                               style="background: #10b981; color: white;"
                                               onclick="return confirm('Pulihkan project ini agar tampil kembali di bursa kerja Talent?')">
                                               ✔️ Pulihkan
                                            </a>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if($count == 0): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-muted);">
                                    Tidak ada data project yang terdaftar dalam sistem platform.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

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

<div id="projectModal" class="modal-overlay" onclick="tutupModalOuter(event)">
    <div class="modal-box">
        <h3 id="modalJudul" style="margin-top: 0; color: var(--text-main); font-size: 18px; font-weight: 700;">Judul Project</h3>
        <p id="modalTanggal" style="font-size: 12px; color: var(--text-muted); margin: 4px 0 15px 0;">Tanggal</p>
        
        <strong style="font-size: 13.5px; color: var(--text-main); display: block; margin-bottom: 4px;">📄 Deskripsi Singkat/Brief:</strong>
        <div id="modalDeskripsi" style="font-size: 14px; color: #334155; line-height: 1.6; max-height: 200px; overflow-y: auto; background: #f8fafc; padding: 12px; border-radius: 6px; border: 1px solid #e2e8f0; font-style: italic;">
            Isi Deskripsi
        </div>
        
        <div style="margin-top: 20px; text-align: right;">
            <button type="button" class="mini-btn-admin" style="background: #64748b; color: white; padding: 8px 16px;" onclick="tutupModal()">Tutup Dialog</button>
        </div>
    </div>
</div>

<script>
// Fungsi interaktif JavaScript untuk mengelola modal deskripsi
function bukaModal(judul, deskripsi, tanggal) {
    document.getElementById('modalJudul').innerText = judul;
    document.getElementById('modalTanggal').innerText = "Diterbitkan pada: " + tanggal;
    document.getElementById('modalDeskripsi').innerText = deskripsi;
    document.getElementById('projectModal').style.display = 'flex';
}

function tutupModal() {
    document.getElementById('projectModal').style.display = 'none';
}

function tutupModalOuter(event) {
    if (event.target.id === 'projectModal') {
        tutupModal();
    }
}
</script>

</body>
</html>