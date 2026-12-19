<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit;
}

$id_santri   = (int) $_SESSION['user_id'];
$id_izin     = (int) ($_POST['id_izin'] ?? 0);
$jenis_tabel = $_POST['jenis_tabel'] ?? '';
$alasan      = mysqli_real_escape_string($koneksi, trim($_POST['alasan'] ?? ''));
$info        = mysqli_real_escape_string($koneksi, trim($_POST['info_tambahan'] ?? ''));

if ($id_izin <= 0 || $alasan === '' || !in_array($jenis_tabel, ['log_keluar', 'log_pulang'], true)) {
    $_SESSION['pesan-gagal'] = "Data edit tidak valid.";
    header("Location: ./dashboard.php");
    exit;
}

if ($jenis_tabel === 'log_pulang') {
    $rencana = mysqli_real_escape_string($koneksi, trim($_POST['rencana_pulang'] ?? ''));
    $kembali = mysqli_real_escape_string($koneksi, trim($_POST['tanggal_kembali'] ?? ''));
    $query = "UPDATE log_pulang
              SET alasan = '$alasan',
                  rencana_pulang = '$rencana',
                  tanggal_kembali = '$kembali',
                  metode_pulang = '$info'
              WHERE id = $id_izin
                AND id_santri = $id_santri
                AND status = 'menunggu'";
} else {
    $query = "UPDATE log_keluar
              SET alasan = '$alasan',
                  catatan = '$info'
              WHERE id = $id_izin
                AND id_santri = $id_santri
                AND status = 'menunggu'";
}

$result = mysqli_query($koneksi, $query);

if ($result && mysqli_affected_rows($koneksi) > 0) {
    $_SESSION['pesan-sukses'] = "Pengajuan izin berhasil diperbarui.";
} elseif ($result) {
    $_SESSION['pesan-gagal'] = "Data tidak ditemukan atau sudah tidak berstatus menunggu.";
} else {
    $_SESSION['pesan-gagal'] = "Error: Gagal memperbarui data. " . mysqli_error($koneksi);
}

header("Location: ./dashboard.php");
exit;