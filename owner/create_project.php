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

if(isset($_POST['simpan']))
{
    $db->projects->insertOne([
        "judul" => $_POST['judul'],
        "deskripsi" => $_POST['deskripsi'],
        "skill" => $_POST['skill'],
        "pendidikan" => $_POST['pendidikan'],
        "umur_min" => (int)$_POST['umur_min'],
        "umur_max" => (int)$_POST['umur_max'],
        "pengalaman" => (int)$_POST['pengalaman'],
        "gender" => $_POST['gender'],
        "lokasi" => $_POST['lokasi'],
        "owner_id" => $_SESSION['user_id'],
        "owner_nama" => $_SESSION['nama'],
        "status" => "Aktif",
        "created_at" => date("Y-m-d H:i:s")
    ]);

    header("Location: projects.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Project Baru - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --text-dark: #1e293b;
            --text-gray: #64748b;
            --border-color: #cbd5e1;
        }

        .form-container-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        .form-section-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0 0 4px 0;
        }

        .form-section-desc {
            font-size: 13.5px;
            color: var(--text-gray);
            margin: 0 0 20px 0;
        }

        /* Desain Custom Form Group */
        .custom-group {
            margin-bottom: 18px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .custom-group label {
            font-size: 13.5px;
            font-weight: 600;
            color: #475569;
        }

        .custom-group input[type="text"],
        .custom-group input[type="number"],
        .custom-group textarea,
        .custom-group select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            box-sizing: border-box;
            background-color: #ffffff;
            color: var(--text-dark);
            transition: all 0.2s ease-in-out;
        }

        .custom-group input:focus,
        .custom-group textarea:focus,
        .custom-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .custom-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Grid Sistem 2 Kolom untuk Seksi Persyaratan agar Efisien */
        .form-grid-2col {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px 20px;
        }

        .form-divider {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 25px 0;
        }

        .action-container {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 25px;
            border-top: 1px solid #f1f5f9;
            padding-top: 20px;
        }

        .btn-save {
            background: var(--primary);
            color: white;
            border: none;
            padding: 11px 24px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-save:hover {
            background: var(--primary-hover);
        }

        .btn-cancel {
            background: #f1f5f9;
            color: var(--text-dark);
            border: 1px solid #cbd5e1;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-cancel:hover {
            background: #e2e8f0;
        }
    </style>
</head>

<body>

<div class="wrapper">

    <?php include "../includes/owner_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>➕ Buat Project Baru</h3>
        </div>

        <div class="content">
            <div class="page-container">

                <div class="form-container-card">
                    <form method="POST">

                        <h2 class="form-section-title">Informasi Project</h2>
                        <p class="form-section-desc">Lengkapi kebutuhan utama informasi detail untuk project Anda.</p>

                        <div class="custom-group">
                            <label>Judul Project</label>
                            <input type="text" name="judul" placeholder="Masukkan judul project atau nama kompetensi lomba..." required>
                        </div>

                        <div class="custom-group">
                            <label>Deskripsi Project</label>
                            <textarea name="deskripsi" placeholder="Jelaskan rincian brief kerja, output tim, and apa saja yang akan dikerjakan..." required></textarea>
                        </div>

                        <div class="custom-group">
                            <label>Skill Dibutuhkan</label>
                            <input type="text" name="skill" placeholder="Contoh: HTML, CSS, JavaScript, PHP" required>
                        </div>

                        <hr class="form-divider">

                        <h2 class="form-section-title">Persyaratan Kualifikasi Talent</h2>
                        <p class="form-section-desc">Atur batasan kriteria minimum untuk menyaring talent yang sesuai.</p>

                        <div class="form-grid-2col">
                            
                            <div class="custom-group">
                                <label>Pendidikan Minimal</label>
                                <select name="pendidikan">
                                    <option value="SMA/SMK">SMA / SMK</option>
                                    <option value="D3">D3</option>
                                    <option value="S1">S1</option>
                                    <option value="S2">S2</option>
                                </select>
                            </div>

                            <div class="custom-group">
                                <label>Pengalaman Minimal (Tahun)</label>
                                <input type="number" name="pengalaman" min="0" placeholder="0 jika terbuka untuk mahasiswa" required>
                            </div>

                            <div class="custom-group">
                                <label>Umur Minimal (Tahun)</label>
                                <input type="number" name="umur_min" min="15" placeholder="Contoh: 18" required>
                            </div>

                            <div class="custom-group">
                                <label>Umur Maksimal (Tahun)</label>
                                <input type="number" name="umur_max" min="15" placeholder="Contoh: 25" required>
                            </div>

                            <div class="custom-group">
                                <label>Jenis Kelamin (Gender)</label>
                                <select name="gender">
                                    <option value="Bebas">Bebas</option>
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            </div>

                            <div class="custom-group">
                                <label>Lokasi Penempatan</label>
                                <input type="text" name="lokasi" placeholder="Contoh: Remote / Jakarta / Bandung">
                            </div>

                        </div>

                        <div class="action-container">
                            <button type="submit" name="simpan" class="btn-save">💾 Simpan & Publikasikan Project</button>
                            <a href="projects.php" class="btn-cancel">Batal</a>
                        </div>

                    </form>
                </div>

            </div>
        </div>

    </div>
</div>

</body>
</html>