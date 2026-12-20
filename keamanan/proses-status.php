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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$id_keamanan   = (int) $_SESSION['user_id'];
$id            = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$tipe          = trim($_POST['tipe'] ?? '');
$aksi          = trim($_POST['aksi'] ?? '');
$catatan_input = trim($_POST['catatan_keamanan'] ?? '');

$allowed_tipe = ['keluar', 'pulang'];
$allowed_aksi = ['keluar', 'kembali'];

if ($id <= 0 || !in_array($tipe, $allowed_tipe, true) || !in_array($aksi, $allowed_aksi, true)) {
    $_SESSION['error'] = "Parameter aksi tidak valid.";
    header("Location: dashboard.php");
    exit;
}

$waktu_sekarang = date('Y-m-d H:i:s');
$status_baru    = ($tipe === 'pulang' && $aksi === 'keluar') ? 'pulang' : $aksi;

if ($tipe === 'keluar') {
    // Ambil nama petugas keamanan
    $nama_keamanan = trim($_SESSION['nama_lengkap'] ?? '');
    if ($nama_keamanan === '') {
        $stmt_nama = mysqli_prepare($koneksi, "SELECT nama_lengkap FROM users WHERE id = ? LIMIT 1");
        if ($stmt_nama) {
            mysqli_stmt_bind_param($stmt_nama, "i", $id_keamanan);
            mysqli_stmt_execute($stmt_nama);
            $res_nama = mysqli_stmt_get_result($stmt_nama);
            $row_nama = $res_nama ? mysqli_fetch_assoc($res_nama) : null;
            $nama_keamanan = trim($row_nama['nama_lengkap'] ?? 'Keamanan');
            mysqli_stmt_close($stmt_nama);
        } else {
            $nama_keamanan = 'Keamanan';
        }
    }

    // Ambil isi catatan_pengurus saat ini agar tidak tertimpa
    $stmt_cek = mysqli_prepare($koneksi, "SELECT catatan_pengurus FROM log_keluar WHERE id = ? LIMIT 1");
    if (!$stmt_cek) {
        $_SESSION['error'] = "Gagal membaca catatan sebelumnya: " . mysqli_error($koneksi);
        header("Location: dashboard.php");
        exit;
    }

    mysqli_stmt_bind_param($stmt_cek, "i", $id);
    mysqli_stmt_execute($stmt_cek);
    $res_cek = mysqli_stmt_get_result($stmt_cek);
    $row_cek = $res_cek ? mysqli_fetch_assoc($res_cek) : null;
    mysqli_stmt_close($stmt_cek);

    if (!$row_cek) {
        $_SESSION['error'] = "Data izin keluar tidak ditemukan.";
        header("Location: dashboard.php");
        exit;
    }

    $catatan_lama  = trim($row_cek['catatan_pengurus'] ?? '');
    $catatan_final = ($catatan_lama !== '') ? $catatan_lama : null;

    if ($catatan_input !== '') {
        $baris_keamanan = 'Pak. ' . $nama_keamanan . ' : ' . $catatan_input;
        $catatan_final  = ($catatan_lama !== '')
            ? $catatan_lama . "\n" . $baris_keamanan
            : $baris_keamanan;
    }

    if ($aksi === 'keluar') {
        $query = "UPDATE log_keluar
                  SET status = ?, id_keamanan = ?, catatan_pengurus = ?
                  WHERE id = ? AND status = 'diterima'";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sisi", $status_baru, $id_keamanan, $catatan_final, $id);
        }
    } else {
        $query = "UPDATE log_keluar
                  SET status = ?, id_keamanan = ?, waktu_selesai = ?, catatan_pengurus = ?
                  WHERE id = ? AND status = 'keluar'";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sissi", $status_baru, $id_keamanan, $waktu_sekarang, $catatan_final, $id);
        }
    }
} else {
    // Tabel log_pulang tidak punya kolom catatan_pengurus
    if ($aksi === 'keluar') {
        $query = "UPDATE log_pulang
                  SET status = ?, id_keamanan = ?, tanggal_pulang = ?
                  WHERE id = ? AND status = 'diterima'";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sisi", $status_baru, $id_keamanan, $waktu_sekarang, $id);
        }
    } else {
        $query = "UPDATE log_pulang
                  SET status = ?, id_keamanan = ?, tanggal_kembali = ?
                  WHERE id = ? AND status = 'pulang'";
        $stmt = mysqli_prepare($koneksi, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sisi", $status_baru, $id_keamanan, $waktu_sekarang, $id);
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
        $_SESSION['success'] = "Status santri berhasil diubah menjadi " . strtoupper($status_baru) . ".";
    } else {
        $_SESSION['error'] = "Data perizinan tidak ditemukan atau status sudah berubah.";
    }
} else {
    $_SESSION['error'] = "Gagal mengubah status santri: " . mysqli_stmt_error($stmt);
}

mysqli_stmt_close($stmt);
header("Location: dashboard.php");
exit;