<?php
session_start();
require '../config.php';

// CEK LOGIN PENGURUS
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'pengurus'
) {
    header("Location: ../login.php");
    exit;
}

// PASTIKAN REQUEST ADALAH POST DAN TOMBOL SETUJUI DITEKAN
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['setujui'])) {
    header("Location: dashboard.php?menu=pengajuan");
    exit;
}

// VALIDASI TOKEN CSRF
if (
    empty($_SESSION['token_pengurus']) ||
    !hash_equals($_SESSION['token_pengurus'], $_POST['token'] ?? '')
) {
    exit("Permintaan tidak valid.");
}

$id_pengurus = (int) $_SESSION['user_id'];
$id_izin     = (int) ($_POST['id_izin'] ?? 0);
$jenis_tabel = $_POST['jenis_tabel'] ?? '';

// VALIDASI MENU REDIRECT
$redirect_menu = $_POST['redirect_menu'] ?? 'pengajuan';
$menu_diizinkan = ['dashboard', 'pengajuan'];
if (!in_array($redirect_menu, $menu_diizinkan, true)) {
    $redirect_menu = 'pengajuan';
}

$tabel_diizinkan = ['log_keluar', 'log_pulang'];

if ($id_izin > 0 && in_array($jenis_tabel, $tabel_diizinkan, true)) {
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE `$jenis_tabel`
         SET status = 'diterima', id_pengurus = ?
         WHERE id = ? AND status = 'menunggu'"
    );

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $id_pengurus, $id_izin);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $pesan = 'Pengajuan berhasil disetujui.';
        } else {
            $pesan = 'Pengajuan tidak ditemukan atau sudah diproses.';
        }

        mysqli_stmt_close($stmt);
    } else {
        $pesan = 'Gagal menyiapkan query persetujuan.';
    }
} else {
    $pesan = 'Data permintaan tidak valid.';
}

header("Location: dashboard.php?menu=" . urlencode($redirect_menu) . "&pesan=" . urlencode($pesan));
exit;