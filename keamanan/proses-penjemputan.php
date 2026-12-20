<?php
session_start();
require '../config.php';

// CEK LOGIN DAN ROLE
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'keamanan') {
    header("Location: ../index.html");
    exit;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak tersedia.");
}

// PASTIKAN REQUEST DARI FORM POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

// AMBIL & VALIDASI DATA FORM (sesuai kolom aktual tabel log_pulang di phpMyAdmin)
$id_keamanan    = (int) $_SESSION['user_id'];
$id_santri      = isset($_POST['id_santri']) ? (int) $_POST['id_santri'] : 0;
$alasan         = trim($_POST['alasan'] ?? '');
$rencana_pulang = trim($_POST['rencana_pulang'] ?? '');
$tanggal_pulang = trim($_POST['tanggal_pulang'] ?? '');
$metode_pulang  = trim($_POST['metode_pulang'] ?? '');
$status         = trim($_POST['status'] ?? 'pulang'); // default status adalah 'pulang'

$allowed_status = ['menunggu', 'diterima', 'pulang'];
if (!in_array($status, $allowed_status, true)) {
    $status = 'pulang';
}

if ($id_santri <= 0 || $alasan === '' || $rencana_pulang === '' || $metode_pulang === '') {
    $_SESSION['error'] = "Semua field wajib harus diisi.";
    header("Location: dashboard.php");
    exit;
}

// KONVERSI datetime-local (YYYY-MM-DDTHH:MM) KE FORMAT MYSQL DATETIME (YYYY-MM-DD HH:MM:SS)
if ($tanggal_pulang !== '') {
    $tanggal_pulang_param = str_replace('T', ' ', $tanggal_pulang);
    if (strlen($tanggal_pulang_param) === 16) {
        $tanggal_pulang_param .= ':00';
    }
} elseif ($status === 'pulang') {
    $tanggal_pulang_param = date('Y-m-d H:i:s');
} else {
    $tanggal_pulang_param = null;
}

// SIMPAN KE TABEL log_pulang
$query = "
    INSERT INTO log_pulang (
        id_santri,
        id_keamanan,
        alasan,
        rencana_pulang,
        tanggal_pulang,
        status,
        metode_pulang
    ) VALUES (?, ?, ?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($koneksi, $query);
if (!$stmt) {
    $_SESSION['error'] = "Gagal menyiapkan query: " . mysqli_error($koneksi);
    header("Location: dashboard.php");
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "iisssss",
    $id_santri,
    $id_keamanan,
    $alasan,
    $rencana_pulang,
    $tanggal_pulang_param,
    $status,
    $metode_pulang
);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Data penjemputan santri berhasil disimpan ke log pulang.";
} else {
    $_SESSION['error'] = "Gagal menyimpan data penjemputan: " . mysqli_stmt_error($stmt);
}

mysqli_stmt_close($stmt);
header("Location: dashboard.php");
exit;