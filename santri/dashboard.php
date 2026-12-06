<?php
session_start();
require '../config.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])|| $_SESSION['role'] != 'santri') {
    header("Location: ../login.php");
    exit;
}

$user_id = mysqli_real_escape_string($koneksi, $_SESSION['user_id']);

//AMBIL DATA USER YANG LOGIN
$query_user = "SELECT * FROM users WHERE id = '$user_id' LIMIT 1";
$result_user = mysqli_query($koneksi, $query_user);
$user = mysqli_fetch_assoc($result_user);


//HITUNG RINGKASAN PERIZINAN (GABUNGAN LOG KELUAR & PULANG)
$q_total = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE id_santri = '$user_id'
        UNION ALL
        SELECT id FROM log_pulang WHERE id_santri = '$user_id'
    ) AS semua
");
$total_izin = mysqli_fetch_assoc($q_total)['total'];

$q_diterima = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE id_santri = '$user_id' AND status IN ('diterima', 'keluar')
        UNION ALL
        SELECT id FROM log_pulang WHERE id_santri = '$user_id' AND status IN ('diterima', 'pulang')
    ) AS diterima
");
$total_diterima = mysqli_fetch_assoc($q_diterima)['total'];

$q_menunggu = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE id_santri = '$user_id' AND status = 'menunggu'
        UNION ALL
        SELECT id FROM log_pulang WHERE id_santri = '$user_id' AND status = 'menunggu'
    ) AS menunggu
");
$total_menunggu = mysqli_fetch_assoc($q_menunggu)['total'];

$q_ditolak = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE id_santri = '$user_id' AND status = 'ditolak'
        UNION ALL
        SELECT id FROM log_pulang WHERE id_santri = '$user_id' AND status = 'ditolak'
    ) AS ditolak
");
$total_ditolak = mysqli_fetch_assoc($q_ditolak)['total'];
// MENGAMBIL RIWAYAT PERIZINAN (GABUNGAN LOG KELUAR & PULANG)
$query_riwayat = "
    SELECT 
        'Izin Keluar' AS jenis_izin,
        alasan,
        DATE_FORMAT(waktu_mulai, '%d %b %Y (%H:%i)') AS waktu_izin,
        status,
        IFNULL(catatan_pengurus, '-') AS catatan_pengurus,
        waktu_mulai AS urut_tanggal
    FROM log_keluar 
    WHERE id_santri = '$user_id'

    UNION ALL

    SELECT 
        'Izin Pulang' AS jenis_izin,
        alasan,
        DATE_FORMAT(rencana_pulang, '%d %b %Y') AS waktu_izin,
        status,
        IFNULL(metode_pulang, '-') AS catatan_pengurus,
        rencana_pulang AS urut_tanggal
    FROM log_pulang 
    WHERE id_santri = '$user_id'

    ORDER BY urut_tanggal DESC
";
$result_riwayat = mysqli_query($koneksi, $query_riwayat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Santri</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- CSS Sendiri -->
    <link rel="stylesheet" href="style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.html">
            E-Perizinan Santri
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#navbarNav">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="navbarNav">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.html">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" 
                        data-bs-toggle="modal"
                        data-bs-target="#modalKeluar">
                        Izin Keluar
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" 
                    data-bs-toggle="modal"
                        data-bs-target="#modalPulang">
                        Izin Pulang
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-warning" href="../proses-logout.php">
                        Logout
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>


<div class="container mt-4 mb-5">

    <!-- HEADER -->
    <div class="welcome-section mb-4">

        <h3>Selamat Datang,<?= htmlspecialchars($user['nama_lengkap'] ?? 'Santri'); ?>!</h3>

        <p class="mb-0">
            Selamat datang di Sistem Informasi Perizinan Santri.
            Silakan gunakan layanan perizinan yang tersedia.
        </p>

    </div>


    <!-- MENU PERIZINAN -->
    <h5 class="section-title mb-3">Menu Perizinan</h5>

    <div class="row g-3 mb-4">

        <!-- IZIN KELUAR -->
        <div class="col-md-6" id="izin-keluar">

            <div class="card menu-card h-100">

                <div class="card-body p-4">

                    <h5 class="fw-bold">Izin Keluar</h5>

                    <p class="text-muted">
                        Layanan pengajuan izin keluar sementara
                        dari lingkungan pesantren.
                    </p>

                    <button class="btn btn-primary w-100"
                        data-bs-toggle="modal"
                        data-bs-target="#modalKeluar">

                        Input Izin Keluar

                    </button>

                </div>
            </div>

        </div>


        <!-- IZIN PULANG -->
        <div class="col-md-6" id="izin-pulang">

            <div class="card menu-card h-100">

                <div class="card-body p-4">

                    <h5 class="fw-bold">Izin Pulang</h5>

                    <p class="text-muted">
                        Layanan pengajuan izin pulang ke rumah
                        dalam jangka waktu tertentu.
                    </p>

                    <button class="btn btn-success w-100"
                        data-bs-toggle="modal"
                        data-bs-target="#modalPulang">

                        Input Izin Pulang

                    </button>

                </div>
            </div>

        </div>

    </div>


    <!-- RINGKASAN -->
    <h5 class="section-title mb-3">Ringkasan Perizinan</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Izin</p>
                    <h3 class="fw-bold"><?php echo $total_izin; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Disetujui</p>
                    <h3 class="fw-bold text-success"><?php echo $total_diterima; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Menunggu</p>
                    <h3 class="fw-bold text-warning"><?php echo $total_menunggu; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Ditolak</p>
                    <h3 class="fw-bold text-danger"><?php echo $total_ditolak; ?></h3>
                </div>
            </div>
        </div>

    </div>


    <!-- RIWAYAT IZIN -->
    <div class="card history-card" id="riwayat">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">Riwayat Perizinan Santri</h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jenis Izin</th>
                            <th>Alasan / Tujuan</th>
                            <th>Tanggal / Waktu Izin</th>
                            <th>Status</th>
                            <th>Catatan Pengurus / Metode</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php 
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result_riwayat)) : 
                            $status = $row['status'];
                            $badge_class = 'bg-secondary';

                            if ($status == 'menunggu') {
                                $badge_class = 'bg-warning text-dark';
                            } elseif ($status == 'diterima') {
                                $badge_class = 'bg-success';
                            } elseif ($status == 'ditolak') {
                                $badge_class = 'bg-danger';
                            } elseif ($status == 'keluar' || $status == 'pulang') {
                                $badge_class = 'bg-info text-dark';
                            } elseif ($status == 'kembali') {
                                $badge_class = 'bg-primary';
                            }
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row['jenis_izin']); ?></td>
                                <td><?= htmlspecialchars($row['alasan']); ?></td>
                                <td><?= htmlspecialchars($row['waktu_izin']); ?></td>
                                <td>
                                    <span class="badge <?= $badge_class; ?>">
                                        <?= ucfirst(htmlspecialchars($status)); ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($row['catatan_pengurus']); ?></td>
                            </tr>
                        <?php endwhile; ?>

                        <?php if (mysqli_num_rows($result_riwayat) == 0) : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada riwayat pengajuan izin.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>

            </div>
        </div>
    </div>

<!-- MODAL IZIN KELUAR -->
<div class="modal fade" id="modalKeluar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Form Izin Keluar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <form method="POST" action="proses-keluar.php">

                    <div class="mb-3">
                        <label class="form-label">Nama Santri</label>
                        <input type="text" class="form-control" 
                            value="<?= htmlspecialchars($user['nama_lengkap'] ?? ''); ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tujuan Keluar</label>
                        <input type="text" name="tujuan" class="form-control"
                            placeholder="Masukkan tujuan keluar" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alasan Izin</label>
                        <textarea name="alasan" class="form-control"
                            rows="2" placeholder="Masukkan alasan izin" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Keluar</label>
                        <input type="date" name="tanggal_keluar" class="form-control" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jam Keluar</label>
                            <input type="time" name="jam_keluar" class="form-control" required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jam Kembali</label>
                            <input type="time" name="jam_kembali" class="form-control" required>
                        </div>
                    </div>

                    <button type="submit" name="submit_keluar" class="btn btn-primary w-100">
                        Kirim Pengajuan
                    </button>

                </form>
            </div>
        </div>
    </div>
</div>


<!-- MODAL IZIN PULANG -->
<div class="modal fade" id="modalPulang" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Form Izin Pulang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <form method="POST" action="proses-pulang.php">

                    <div class="mb-3">
                        <label class="form-label">Nama Santri</label>
                        <input type="text" class="form-control" 
                            value="<?= htmlspecialchars($user['nama_lengkap'] ?? ''); ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat Tujuan</label>
                        <textarea name="alamat_tujuan" class="form-control"
                            rows="2" placeholder="Masukkan alamat rumah" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alasan Pulang</label>
                        <textarea name="alasan" class="form-control"
                            rows="2" placeholder="Masukkan alasan pulang" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Mulai Pulang</label>
                        <input type="date" name="rencana_pulang" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Kembali</label>
                        <input type="date" name="tanggal_kembali" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor Telepon Wali</label>
                        <input type="tel" name="no_wali" class="form-control"
                            placeholder="08xxxxxxxxxx" required>
                    </div>

                    <button type="submit" name="submit_pulang" class="btn btn-success w-100">
                        Kirim Pengajuan
                    </button>

                </form>
            </div>
        </div>
    </div>
</div>

<!-- BOOTSTRAP JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
