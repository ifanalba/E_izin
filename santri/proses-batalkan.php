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

if ($id_izin <= 0 || !in_array($jenis_tabel, ['log_keluar', 'log_pulang'], true)) {
    $_SESSION['pesan-gagal'] = "Parameter pembatalan tidak valid.";
    header("Location: ./dashboard.php");
    exit;
}

$query = "DELETE FROM {$jenis_tabel}
          WHERE id = $id_izin
            AND id_santri = $id_santri
            AND status = 'menunggu'";

$result = mysqli_query($koneksi, $query);

if ($result && mysqli_affected_rows($koneksi) > 0) {
    $_SESSION['pesan-sukses'] = "Pengajuan izin berhasil dibatalkan.";
} elseif ($result) {
    $_SESSION['pesan-gagal'] = "Data tidak ditemukan atau sudah tidak berstatus menunggu.";
} else {
    $_SESSION['pesan-gagal'] = "Error: Gagal membatalkan data. " . mysqli_error($koneksi);
}

header("Location: ./dashboard.php");
exit;