<?php
session_start();
require '../config.php';

// CEK LOGIN DAN ROLE
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'keamanan') {
    header("Location: ../login.php");
    exit;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak tersedia.");
}

// AMBIL & VALIDASI PARAMETER
$id_keamanan = (int) $_SESSION['user_id'];
$id          = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$tipe        = trim($_GET['tipe'] ?? '');
$aksi        = trim($_GET['aksi'] ?? '');

$allowed_tipe = ['keluar', 'pulang'];
$allowed_aksi = ['keluar', 'kembali'];

if ($id <= 0 || !in_array($tipe, $allowed_tipe, true) || !in_array($aksi, $allowed_aksi, true)) {
    $_SESSION['error'] = "Parameter aksi tidak valid.";
    header("Location: dashboard.php");
    exit;
}

$waktu_sekarang = date('Y-m-d H:i:s');

// TENTUKAN QUERY BERDASARKAN TABEL DAN AKSI (sesuai kolom aktual di phpMyAdmin)
if ($tipe === 'keluar') {
    if ($aksi === 'keluar') {
        $query = "UPDATE log_keluar SET status = ?, id_keamanan = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sii", $aksi, $id_keamanan, $id);
        }
    } else {
        $query = "UPDATE log_keluar SET status = ?, id_keamanan = ?, waktu_selesai = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sisi", $aksi, $id_keamanan, $waktu_sekarang, $id);
        }
    }
} else {
    if ($aksi === 'keluar') {
        $query = "UPDATE log_pulang SET status = ?, id_keamanan = ?, tanggal_pulang = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sisi", $aksi, $id_keamanan, $waktu_sekarang, $id);
        }
    } else {
        $query = "UPDATE log_pulang SET status = ?, id_keamanan = ?, tanggal_kembali = ? WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sisi", $aksi, $id_keamanan, $waktu_sekarang, $id);
        }
    }
}

if (!$stmt) {
    $_SESSION['error'] = "Gagal menyiapkan query pembaruan status: " . mysqli_error($koneksi);
    header("Location: dashboard.php");
    exit;
}

if (mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['success'] = "Status santri berhasil diubah menjadi " . strtoupper($aksi) . ".";
    } else {
        $_SESSION['error'] = "Data perizinan tidak ditemukan atau status tidak berubah.";
    }
} else {
    $_SESSION['error'] = "Gagal mengubah status santri: " . mysqli_stmt_error($stmt);
}

mysqli_stmt_close($stmt);
header("Location: dashboard.php");
exit;