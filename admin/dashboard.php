<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId;

// 1. PROTEKSI HALAMAN: Validasi ketat menggunakan konversi string murni
$current_role = isset($_SESSION['role']) ? strtolower(trim((string)$_SESSION['role'])) : '';

if (
    !isset($_SESSION['user_id']) 
    || empty($current_role) 
    || $current_role !== "admin"
) {
    unset($_SESSION['user_id']);
    unset($_SESSION['role']);
    unset($_SESSION['nama']);
    
    header("Location: ../auth/login.php");
    exit;
}

// 2. PROSES AKSI KEAMANAN (Blokir / Aktifkan User & Project)
$id_detail = $_GET['id'] ?? null;
$action    = $_GET['action'] ?? null;

if (!empty($action) && !empty($id_detail)) {
    $statusBaru = ($action == 'block') ? 'Nonaktif' : 'Aktif';

    try {
        $db->users->updateOne(
            ["_id" => new ObjectId($id_detail)],
            ['$set' => ["status_akun" => $statusBaru]] 
        );

        
        $db->projects->updateMany(
            ["owner_id" => $id_detail],
            ['$set' => ["status" => $statusBaru]]
        );

        header("Location: dashboard.php?id=" . $id_detail . "&status=success");
        exit;
    } catch (Exception $e) {
        header("Location: dashboard.php?status=error");
        exit;
    }
}

// 3. JIKA ADA ID USER YANG DIKLIK, AMBIL DATA DETAILNYA
$user_detail = null;
if ($id_detail) {
    try {
        $user_detail = $db->users->findOne(
            ["_id" => new ObjectId($id_detail)],
            ['typeMap' => ['root' => 'object', 'document' => 'object']]
        );
    } catch (Exception $e) {
        $user_detail = null;
    }
}

// 4. DATA STATISTIK UTAMA
$totalOwner = $db->users->countDocuments(["role" => "owner"]);
$totalTalent = $db->users->countDocuments(["role" => "talent"]);
$totalProject = $db->projects->countDocuments();
$totalLamaran = $db->applications->countDocuments();

// 5. DATA GRAFIK APLIKASI
$pendingCount = $db->applications->countDocuments(["status" => "Pending"]);
$diterimaCount = $db->applications->countDocuments(["status" => "Diterima"]);
$ditolakCount = $db->applications->countDocuments(["status" => "Ditolak"]);

// 6. DAFTAR AKTIVITAS USER TERBARU (Menggunakan typeMap Object)
$recentUsers = $db->users->find(
    ["role" => ['$ne' => "admin"]],
    [
        "sort" => ["_id" => -1],
        "limit" => 5,
        'typeMap' => ['root' => 'object', 'document' => 'object']
    ]
);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --admin-dark: #0f172a;
            --admin-accent: #6366f1;
            --bg-card: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
        }

        .admin-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .admin-stat-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .admin-card-stat {
            background: var(--bg-card);
            padding: 22px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
        }

        .admin-card-stat:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 20px rgba(15, 23, 42, 0.08);
            border-color: #cbd5e1;
        }

        .admin-card-stat h4 {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 6px 0;
            font-weight: 600;
        }

        .admin-card-stat .num-display {
            font-size: 32px;
            font-weight: 700;
            margin: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Grid 50% : 50% simetris berjejer horizontal */
        .admin-split-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            align-items: stretch; /* REVISI: Dipaksa meregang lurus kebawah agar tinggi box luar selalu seimbang */
        }

        .admin-panel {
            background: var(--bg-card);
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            display: flex;
            flex-direction: column;
        }

        .admin-table-wrapper {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 14px;
        }

        .admin-table th {
            background: #f8fafc;
            padding: 12px;
            font-weight: 600;
            color: var(--text-main);
            border-bottom: 2px solid #e2e8f0;
        }

        .admin-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        .admin-table tbody tr {
            transition: background-color 0.15s ease;
        }

        .admin-table tbody tr:hover {
            background-color: #f8fafc;
        }

        .action-row-btn {
            display: inline-block;
            text-decoration: none;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 6px;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
            transition: all 0.2s;
        }

        .action-row-btn:hover {
            background: var(--admin-accent);
            color: white;
            border-color: var(--admin-accent);
            transform: scale(1.03);
        }

        /* Responsif di resolusi smartphone / tablet kecil */
        @media (max-width: 768px) {
            .admin-split-box {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="wrapper">

    <?php include "../includes/admin_sidebar.php"; ?>

    <div class="main">
        <div class="navbar">
            <h3>📊 Admin Dashboard Console</h3>
            <span style="font-weight: bold; color: var(--text-main);">Sistem Utama: <span style="color:var(--admin-accent);">   <?= htmlspecialchars($_SESSION['nama']) ?></span></span>
        </div>

        <div class="content">
            <div class="page-container" style="display: flex; flex-direction: column; gap: 24px;">
                
                <div class="admin-stat-grid">
                    
                    <a href="users.php" class="admin-stat-link">
                        <div class="admin-card-stat" style="border-left: 4px solid #3b82f6;">
                            <h4 style="color: #1e3a8a;">Total Owner</h4>
                            <p class="num-display" style="color: #1d4ed8;"><span><?= $totalOwner ?></span><span style="font-size:20px;">🏢</span></p>
                        </div>
                    </a>

                    <a href="users.php" class="admin-stat-link">
                        <div class="admin-card-stat" style="border-left: 4px solid #f59e0b;">
                            <h4 style="color: #78350f;">Total Talent</h4>
                            <p class="num-display" style="color: #b45309;"><span><?= $totalTalent ?></span><span style="font-size:20px;">⚡</span></p>
                        </div>
                    </a>

                    <a href="projects.php" class="admin-stat-link">
                        <div class="admin-card-stat" style="border-left: 4px solid #10b981;">
                            <h4 style="color: #064e3b;">Total Project</h4>
                            <p class="num-display" style="color: #047857;"><span><?= $totalProject ?></span><span style="font-size:20px;">📁</span></p>
                        </div>
                    </a>

                    <a href="applications.php" class="admin-stat-link">
                        <div class="admin-card-stat" style="border-left: 4px solid #ec4899;">
                            <h4 style="color: #4c0519;">Total Lamaran</h4>
                            <p class="num-display" style="color: #be185d;"><span><?= $totalLamaran ?></span><span style="font-size:20px;">📨</span></p>
                        </div>
                    </a>

                </div>

                <div class="admin-split-box">
                    
                    <div class="admin-panel">
                        <h3 style="margin-top: 0; margin-bottom: 15px; color: var(--text-main); font-size: 16px;">📈 Rasio Status Lamaran Global</h3>
                        <div style="height: 350px; display: flex; justify-content: center; align-items: center; width: 100%;">
                            <canvas id="applicationsChart"></canvas>
                        </div>
                    </div>

                    <div class="admin-panel">
                        <?php if($user_detail): 
                            $statusAkun = isset($user_detail->status_akun) ? (string)$user_detail->status_akun : "Aktif";
                        ?>
                            <h3 style="margin-top: 0; color: #0f172a; border-bottom: 2px solid #f1f5f9; padding-bottom: 8px; font-size: 16px;">🛡️ Tindakan Keamanan Akun</h3>
                            
                            <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
                                <div style="background: #f0fdf4; border-left: 4px solid #10b981; padding: 10px; margin-bottom: 15px; color: #15803d; border-radius: 4px; font-size: 13px; font-weight: bold;">
                                    ✓ Hak akses database & dokumen project berhasil diselaraskan!
                                </div>
                            <?php endif; ?>

                            <table style="width: 100%; font-size: 14px; margin-bottom: 20px;">
                                <tr style="border-bottom: 1px solid #f8fafc;">
                                    <td style="padding: 8px 0; color: var(--text-muted);">Nama</td>
                                    <td style="padding: 8px 0; font-weight: bold; color: var(--text-main);"><?= htmlspecialchars((string)$user_detail->nama) ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f8fafc;">
                                    <td style="padding: 8px 0; color: var(--text-muted);">Email</td>
                                    <td style="padding: 8px 0; color: var(--text-main);"><?= htmlspecialchars((string)$user_detail->email) ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f8fafc;">
                                    <td style="padding: 8px 0; color: var(--text-muted);">Akses</td>
                                    <td style="padding: 8px 0;">
                                        <span class="badge <?= $statusAkun == 'Aktif' ? 'badge-success' : 'badge-danger' ?>">
                                            <?= $statusAkun ?>
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <div style="display: flex; gap: 10px; margin-top: auto;">
                                <?php if($statusAkun == 'Aktif'): ?>
                                    <a href="dashboard.php?id=<?= $id_detail ?>&action=block" 
                                       class="btn" 
                                       style="background: #dc2626; color: white; text-align: center; flex: 1; padding: 10px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;"
                                       onclick="return confirm('Apakah Anda yakin ingin menangguhkan akun ini? Seluruh project terkait akan otomatis ikut di-Take Down secara massal.')">
                                       🛑 Suspend Akun
                                    </a>
                                <?php else: ?>
                                    <a href="dashboard.php?id=<?= $id_detail ?>&action=unblock" 
                                       class="btn btn-primary" 
                                       style="text-align: center; flex: 1; padding: 10px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 13px;">
                                        ✔️ Pulihkan Akun
                                    </a>
                                <?php endif; ?>
                                <a href="dashboard.php" class="btn" style="background: #e2e8f0; color: #334155; padding: 10px 15px; text-decoration: none; border-radius: 6px; font-size: 13px; font-weight: 600;">Tutup</a>
                            </div>

                        <?php else: ?>
                            <h3 style="margin-top: 0; margin-bottom: 15px; color: var(--text-main); font-size: 16px;">👥 Komposisi Pengguna Aktif</h3>
                            <div style="height: 250px; display: flex; justify-content: center; width: 100%;">
                                <canvas id="usersBarChart"></canvas>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="admin-panel">
                    <h3 style="margin-top: 0; margin-bottom: 15px; color: var(--text-main); font-size: 16px;">👥 Registrasi & Aktivitas Pengguna Platform Terbaru</h3>
                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Nama Pengguna</th>
                                    <th>Email Akun</th>
                                    <th>Tipe Peran</th>
                                    <th>Status Akses</th>
                                    <th style="text-align: center;">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentUsers as $r_user): 
                                    $r_status = isset($r_user->status_akun) ? (string)$r_user->status_akun : "Aktif";
                                    $is_selected = ($id_detail == (string)$r_user->_id);
                                ?>
                                <tr <?= $is_selected ? 'style="background: #f0f4ff;"' : '' ?>>
                                    <td><strong><?= htmlspecialchars((string)$r_user->nama) ?></strong></td>
                                    <td style="color: var(--text-muted);"><?= htmlspecialchars((string)$r_user->email) ?></td>
                                    <td>
                                        <span class="badge <?= (string)$r_user->role == 'owner' ? 'badge-success' : 'badge-warning' ?>">
                                            <?= ucfirst((string)$r_user->role) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $r_status == 'Aktif' ? 'badge-success' : 'badge-danger' ?>">
                                            <?= $r_status ?>
                                        </span>
                                    </td>
                                    <td style="text-align: center;">
                                        <a href="dashboard.php?id=<?= (string)$r_user->_id ?>" class="action-row-btn">
                                            ⚙️ Inspeksi Akun
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// 1. Inisialisasi Grafik Lingkaran (Status Aplikasi Lamaran)
const ctxPie = document.getElementById('applicationsChart').getContext('2d');
new Chart(ctxPie, {
    type: 'pie',
    data: {
        labels: ['Pending', 'Diterima', 'Ditolak'],
        datasets: [{
            data: [<?= $pendingCount ?>, <?= $diterimaCount ?>, <?= $ditolakCount ?>],
            backgroundColor: ['#f59e0b', '#10b981', '#dc2626'],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false, // REVISI: Di-false agar pie chart mengikuti tinggi wrapper 350px kebawah
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, font: { family: 'inherit' } } }
        }
    }
});

// 2. Inisialisasi Grafik Batang Komposisi Pengguna (Hanya dirender jika komponen aktif)
const barCanvas = document.getElementById('usersBarChart');
if(barCanvas) {
    const ctxBar = barCanvas.getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['Owner', 'Talent'],
            datasets: [{
                data: [<?= $totalOwner ?>, <?= $totalTalent ?>],
                backgroundColor: ['#6366f1', '#f59e0b'],
                borderRadius: 6,
                barThickness: 35 // REVISI: Tebal bar disesuaikan agar lebih proporsional dengan box tinggi baru
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, color: '#94a3b8' }, grid: { color: '#f1f5f9' } },
                x: { ticks: { color: '#64748b' }, grid: { display: false } }
            },
            plugins: { legend: { display: false } }
        }
    });
}
</script>

</body>
</html>