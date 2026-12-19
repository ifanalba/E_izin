<?php
session_start();
require '../config.php';

// mengambil data identitas dari session
$id_santri = $_SESSION['user_id'];

// mengambil data dari form izin pulang
$alasan = $_POST['alasan'];
$rencana_pulang = $_POST['rencana_pulang'];
$tanggal_kembali = $_POST['tanggal_kembali'];
$metode_pulang = "Metode: " . $_POST['metode_pulang'];
$status = 'menunggu';

// query untuk menyimpan data ke database
$query = "INSERT INTO log_pulang
            (id_santri, alasan, rencana_pulang, tanggal_kembali, metode_pulang, status)
          VALUES (
            '$id_santri',
            '$alasan',
            '$rencana_pulang',
            '$tanggal_kembali',
            '$metode_pulang',
            '$status'
          )";

$result = mysqli_query($koneksi, $query);

if ($result) {
    $_SESSION['pesan-sukses'] = "Pengajuan izin pulang berhasil dikirim.";
    header("Location: ./dashboard.php");
    exit;
} else {
    $_SESSION['pesan-gagal'] = "Error: Gagal menyimpan data. " . mysqli_error($koneksi);
    header("Location: ./dashboard.php");
    exit;
}