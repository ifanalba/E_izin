<?php
session_start();
require '../config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_POST['submit_keluar'])) {
    $id_santri    = mysqli_real_escape_string($koneksi, $_SESSION['user_id']);
    $tujuan       = mysqli_real_escape_string($koneksi, $_POST['tujuan']);
    $alasan_izin  = mysqli_real_escape_string($koneksi, $_POST['alasan']);
    $tanggal      = $_POST['tanggal_keluar'];
    $jam_keluar   = $_POST['jam_keluar'];
    $jam_kembali  = $_POST['jam_kembali'];
    $catatan = trim($_POST['catatan'] ?? '');
$catatan_param = ($catatan === '') ? null : $catatan;

    // Gabungkan Tujuan dan Alasan agar sesuai dengan kolom 'alasan' di tabel log_keluar
    $alasan_lengkap = "Tujuan: $tujuan - Alasan: $alasan_izin";

    // Gabungkan tanggal & jam ke format DATETIME MySQL
    $waktu_mulai    = "$tanggal $jam_keluar:00";
    $waktu_selesai  = "$tanggal $jam_kembali:00";

    $query = "INSERT INTO log_keluar (id_santri, alasan, status, waktu_mulai, waktu_selesai, catatan) 
              VALUES ('$id_santri', '$alasan_lengkap', 'menunggu', '$waktu_mulai', '$waktu_selesai', '$catatan_param')";

    if (mysqli_query($koneksi, $query)) {
        echo "<script>
                alert('Pengajuan Izin Keluar berhasil dikirim!');
                window.location = 'dashboard.php';
              </script>";
    } else {
        echo "<script>
                alert('Gagal menyimpan data: " . mysqli_error($koneksi) . "');
                window.location = 'dashboard.php';
              </script>";
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>
