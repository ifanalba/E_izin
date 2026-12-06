<?php
session_start();
require '../config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_POST['submit_pulang'])) {
    $id_santri       = mysqli_real_escape_string($koneksi, $_SESSION['user_id']);
    $alamat_tujuan   = mysqli_real_escape_string($koneksi, $_POST['alamat_tujuan']);
    $alasan_pulang   = mysqli_real_escape_string($koneksi, $_POST['alasan']);
    $rencana_pulang  = mysqli_real_escape_string($koneksi, $_POST['rencana_pulang']);
    $tanggal_kembali = mysqli_real_escape_string($koneksi, $_POST['tanggal_kembali']);
    $no_wali         = mysqli_real_escape_string($koneksi, $_POST['no_wali']);

    // Gabungkan Alamat & Alasan ke kolom 'alasan'
    $alasan_lengkap  = "Alamat: $alamat_tujuan - Alasan: $alasan_pulang";
    
    // Simpan No Wali di kolom 'metode_pulang'
    $info_wali       = "Telp Wali: $no_wali";

    // Tambahkan jam default 00:00:00 pada tanggal_kembali agar sesuai tipe DATETIME
    $tgl_kembali_dt  = "$tanggal_kembali 00:00:00";

    $query = "INSERT INTO log_pulang (id_santri, alasan, rencana_pulang, tanggal_kembali, metode_pulang, status) 
              VALUES ('$id_santri', '$alasan_lengkap', '$rencana_pulang', '$tgl_kembali_dt', '$info_wali', 'menunggu')";

    if (mysqli_query($koneksi, $query)) {
        echo "<script>
                alert('Pengajuan Izin Pulang berhasil dikirim!');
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
