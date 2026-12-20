<?php
session_start();
require '../config.php';

// CEK LOGIN PENGURUS
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'pengurus'
) {
    header("Location: ../index.html");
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

$id_pengurus   = (int) $_SESSION['user_id'];
$id_izin       = (int) ($_POST['id_izin'] ?? 0);
$jenis_tabel   = $_POST['jenis_tabel'] ?? '';
$catatan_input = trim($_POST['catatan_pengurus'] ?? '');

// Ambil nama pengurus (dari session, fallback ke tabel users)
$nama_pengurus = trim($_SESSION['nama_lengkap'] ?? '');
if ($nama_pengurus === '') {
    $stmt_nama = mysqli_prepare($koneksi, "SELECT nama_lengkap FROM users WHERE id = ? LIMIT 1");
    if ($stmt_nama) {
        mysqli_stmt_bind_param($stmt_nama, "i", $id_pengurus);
        mysqli_stmt_execute($stmt_nama);
        $res_nama = mysqli_stmt_get_result($stmt_nama);
        $row_nama = $res_nama ? mysqli_fetch_assoc($res_nama) : null;
        $nama_pengurus = trim($row_nama['nama_lengkap'] ?? 'Pengurus');
        mysqli_stmt_close($stmt_nama);
    } else {
        $nama_pengurus = 'Pengurus';
    }
}

$catatan_param = ($catatan_input !== '')
    ? 'Pak. ' . $nama_pengurus . ' : ' . $catatan_input
    : null;

// VALIDASI MENU REDIRECT
$redirect_menu  = $_POST['redirect_menu'] ?? 'pengajuan';
$menu_diizinkan = ['dashboard', 'pengajuan'];
if (!in_array($redirect_menu, $menu_diizinkan, true)) {
    $redirect_menu = 'pengajuan';
}

$tabel_diizinkan = ['log_keluar', 'log_pulang'];

if ($id_izin > 0 && in_array($jenis_tabel, $tabel_diizinkan, true)) {
    if ($jenis_tabel === 'log_keluar') {
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE log_keluar
             SET status = 'diterima', id_pengurus = ?, catatan_pengurus = ?
             WHERE id = ? AND status = 'menunggu'"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isi", $id_pengurus, $catatan_param, $id_izin);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $pesan = 'Pengajuan izin keluar berhasil disetujui.';
            } else {
                $pesan = 'Pengajuan tidak ditemukan atau sudah diproses.';
            }

            mysqli_stmt_close($stmt);
        } else {
            $pesan = 'Gagal menyiapkan query persetujuan.';
        }
    } else {
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE log_pulang
             SET status = 'diterima', id_pengurus = ?
             WHERE id = ? AND status = 'menunggu'"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ii", $id_pengurus, $id_izin);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $pesan = 'Pengajuan izin pulang berhasil disetujui (catatan tidak disimpan karena tabel log_pulang tidak memiliki kolom catatan_pengurus).';
            } else {
                $pesan = 'Pengajuan tidak ditemukan atau sudah diproses.';
            }

            mysqli_stmt_close($stmt);
        } else {
            $pesan = 'Gagal menyiapkan query persetujuan.';
        }
    }
} else {
    $pesan = 'Data permintaan tidak valid.';
}

header("Location: dashboard.php?menu=" . urlencode($redirect_menu) . "&pesan=" . urlencode($pesan));
exit;