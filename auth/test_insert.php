<?php

// File: admin/dashboard.php (Bagian Validasi Session)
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

// File: owner/applications.php (Logika Pagination MongoDB)
$limit = 3; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) { $page = 1; }
$skip = ($page - 1) * $limit;

$query_criteria = ["owner_id" => $_SESSION['user_id']];

// Menghitung total dokumen pelamar real-time milik owner yang sedang login
$total_records = $db->applications->countDocuments($query_criteria);
$total_pages = ceil($total_records / $limit);

// Mengambil subset data spesifik dari MongoDB berdasarkan halaman aktif
$applications = $db->applications->find($query_criteria, [
    "sort" => ["_id" => -1], // Data pelamar terbaru berada di posisi teratas
    "limit" => $limit,
    "skip" => $skip
]);

// File: owner/projects.php (Logika Routing Data Kondisional)
$project_id = $_GET['id'] ?? null;
$projectArray = [];

if ($project_id) {
    // Mode Detail: Ekstraksi 1 data proyek spesifik berbasis kecocokan ObjectId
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
    // Mode List: Otomatis mengembalikan semua data proyek owner jika ID tidak disisipkan
    $query_criteria = ["owner_id" => $_SESSION['user_id']];
    $projects = $db->projects->find($query_criteria, [
        "sort" => ["_id" => -1],
        "limit" => 3,
        "skip" => isset($skip) ? $skip : 0
    ]);
    $projectArray = iterator_to_array($projects);
}

// File: talent/apply.php (Logika Validasi Duplikasi Apply)
$projectId = $_GET['id'];

/* Memeriksa eksistensi dokumen lamaran sejenis pada database */
$cekApply = $db->applications->findOne([
    "project_id" => (string)$projectId,
    "talent_id" => $_SESSION['user_id']
]);

if($cekApply) {
    echo "
    <script>
    alert('Anda sudah pernah melamar project ini');
    window.location='my_applications.php';
    </script>
    ";
    exit;
}

/* Eksekusi penyimpanan jika data dinyatakan murni belum pernah mendaftar */
$db->applications->insertOne([
    "project_id" => (string)$projectId,
    "project_judul" => $project->judul,
    "owner_id" => $project->owner_id,
    "owner_nama" => $project->owner_nama,
    "talent_id" => $_SESSION['user_id'],
    "talent_nama" => $_SESSION['nama'] ?? "Talent",
    "status" => "Pending",
    "applied_at" => date("Y-m-d H:i:s"),
    "created_at" => date("Y-m-d H:i:s")
]);


// File: talent/browse_projects.php (Logika Filter Pencarian)
$search_keyword = isset($_GET['search']) ? trim($_GET['search']) : '';
$query_criteria = ["status" => "Aktif"];

// Mengaktifkan kueri ekspresi reguler jika parameter pencarian terisi
if (!empty($search_keyword)) {
    $query_criteria['$or'] = [
        ["judul" => new MongoDB\BSON\Regex($search_keyword, "i")],
        ["skill" => new MongoDB\BSON\Regex($search_keyword, "i")]
    ];
}

// Eksekusi pengambilan dokumen pada koleksi projects
$projects = $db->projects->find($query_criteria, [
    "sort" => ["_id" => -1], 
    "limit" => 3,
    "skip" => isset($skip) ? $skip : 0
]);