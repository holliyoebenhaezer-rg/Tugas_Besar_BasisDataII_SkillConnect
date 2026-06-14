<?php

session_start();

require_once "../config/database.php";

// PROTEKSI HALAMAN: Hanya untuk Admin
$current_role = isset($_SESSION['role']) ? strtolower(trim((string)$_SESSION['role'])) : '';

if (
    !isset($_SESSION['user_id']) 
    || empty($current_role) 
    || $current_role !== "admin"
) {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil seluruh data lamaran global dari MongoDB (Terbaru di atas)
$applications = $db->applications->find([], [
    "sort" => ["_id" => -1]
]);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Lamaran Global - SkillConnect</title>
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
            vertical-align: top;
        }

        .admin-table tbody tr:hover {
            background-color: #f8fafc;
        }

        .comment-box {
            font-size: 12px;
            background: #f1f5f9;
            padding: 6px 10px;
            border-radius: 6px;
            color: #475569;
            margin-top: 5px;
            display: inline-block;
            max-width: 250px;
        }
    </style>
</head>
<body>

<div class="wrapper">

    <?php include "../includes/admin_sidebar.php"; ?>

    <div class="main">
        <div class="navbar">
            <h3>📨 Monitoring Lamaran Global</h3>
            <span style="font-weight: bold; color: var(--text-main);">Otoritas: <span style="color:var(--admin-accent);">👑 Admin</span></span>
        </div>

        <div class="content">
            <div class="page-container" style="display: flex; flex-direction: column; gap: 20px;">
                
                <div class="form-card" style="margin: 0;">
                    <h2>Pelacakan Lamaran Tim & Lomba</h2>
                    <p>Halaman pusat untuk memantau status interaksi, tanggapan owner, dan pengiriman berkas yang dilakukan oleh seluruh user di platform SkillConnect.</p>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Nama Talent</th>
                                <th>Project / Lomba</th>
                                <th>Kreator (Owner)</th>
                                <th>Tanggal Apply</th>
                                <th>Status Berkas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $count = 0;
                            foreach($applications as $app): 
                                $count++;
                                $status = $app->status ?? "Pending";
                                $catatan = $app->komentar ?? "";
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars((string)($app->talent_nama ?? "Talent")) ?></strong>
                                    <br><small style="color: var(--text-muted);">ID: <?= (string)$app->talent_id ?></small>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: var(--admin-accent);">
                                        <?= htmlspecialchars((string)($app->project_judul ?? "Judul Project")) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars((string)($app->owner_nama ?? "Owner")) ?></strong>
                                </td>
                                <td style="color: var(--text-muted);">
                                    <?= htmlspecialchars((string)($app->created_at ?? "-")) ?>
                                </td>
                                <td>
                                    <?php if($status == "Pending"): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php elseif($status == "Diterima"): ?>
                                        <span class="badge badge-success">Diterima</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Ditolak</span>
                                    <?php endif; ?>

                                    <!-- Tampilkan catatan owner jika ada -->
                                    <?php if(!empty($catatan)): ?>
                                        <br>
                                        <div class="comment-box">
                                            <strong>💬 Catatan:</strong> <?= htmlspecialchars((string)$catatan) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if($count == 0): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-muted);">
                                    Belum ada data lamaran yang masuk di sistem platform.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 10px;">
                    <a href="dashboard.php" class="btn" style="background: #64748b; color: white; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; font-size: 14px; display: inline-block;">
                        ← Kembali ke Konsol Utama
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

</body>
</html>