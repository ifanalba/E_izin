
<?php
session_start();
require '../config.php';

// CEK LOGIN DAN ROLE
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'keamanan') {
    header("Location: ../login.php");
    exit;
}

// AMBIL DATA PETUGAS
$user_id = mysqli_real_escape_string($koneksi, $_SESSION['user_id']);

$query_user = "SELECT * FROM users WHERE id = '$user_id' LIMIT 1";
$result_user = mysqli_query($koneksi, $query_user);
$user = mysqli_fetch_assoc($result_user);

// HITUNG TOTAL IZIN
$q_total = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar
        UNION ALL
        SELECT id FROM log_pulang
    ) AS semua
");
$total_izin = mysqli_fetch_assoc($q_total)['total'];

// HITUNG IZIN MENUNGGU
$q_menunggu = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status = 'menunggu'
        UNION ALL
        SELECT id FROM log_pulang WHERE status = 'menunggu'
    ) AS semua
");
$total_menunggu = mysqli_fetch_assoc($q_menunggu)['total'];

// HITUNG IZIN DISETUJUI
$q_disetujui = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status IN ('diterima', 'keluar')
        UNION ALL
        SELECT id FROM log_pulang WHERE status IN ('diterima', 'pulang')
    ) AS semua
");
$total_disetujui = mysqli_fetch_assoc($q_disetujui)['total'];

// HITUNG IZIN DITOLAK
$q_ditolak = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status = 'ditolak'
        UNION ALL
        SELECT id FROM log_pulang WHERE status = 'ditolak'
    ) AS semua
");
$total_ditolak = mysqli_fetch_assoc($q_ditolak)['total'];

// AMBIL DATA IZIN SANTRI
$query_izin = "
    SELECT
        id,
        'Izin Keluar' AS jenis_izin,
        id_santri,
        alasan,
        waktu_mulai AS tanggal_izin,
        status
    FROM log_keluar

    UNION ALL

    SELECT
        id,
        'Izin Pulang' AS jenis_izin,
        id_santri,
        alasan,
        rencana_pulang AS tanggal_izin,
        status
    FROM log_pulang

    ORDER BY tanggal_izin DESC
";
$result_izin = mysqli_query($koneksi, $query_izin);

// AMBIL RIWAYAT PENJEMPUTAN
$query_riwayat = "
    SELECT * FROM riwayat_penjemputan
    ORDER BY tanggal DESC, jam DESC
";
$result_riwayat = mysqli_query($koneksi, $query_riwayat);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Keamanan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            E-Perizinan Santri
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link active" href="dashboard.php">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#data-izin">
                        Data Izin
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#riwayat">
                        Riwayat Penjemputan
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

    <!-- WELCOME SECTION -->
    <div class="welcome-section mb-4">

        <h3>
            Selamat Datang,
            <?= htmlspecialchars($user['nama_lengkap'] ?? 'Petugas Keamanan'); ?>!
        </h3>

        <p class="mb-0">
            Selamat datang di Dashboard Petugas Keamanan.
            Silakan pantau data perizinan dan catat penjemputan santri
            sesuai dengan prosedur yang berlaku.
        </p>

    </div>


    <!-- MENU -->
    <h5 class="section-title mb-3">Menu Keamanan</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-6">

            <div class="card menu-card h-100">

                <div class="card-body p-4">

                    <h5 class="fw-bold">Data Perizinan Santri</h5>

                    <p class="text-muted">
                        Melihat seluruh pengajuan izin keluar dan izin pulang
                        yang dilakukan oleh santri.
                    </p>

                    <a href="#data-izin" class="btn btn-primary w-100">
                        Lihat Data Izin
                    </a>

                </div>
            </div>

        </div>


        <div class="col-md-6">

            <div class="card menu-card h-100">

                <div class="card-body p-4">

                    <h5 class="fw-bold">Penjemputan Santri</h5>

                    <p class="text-muted">
                        Mencatat identitas penjemput dan informasi
                        santri yang dijemput.
                    </p>

                    <button class="btn btn-success w-100"
                        data-bs-toggle="modal"
                        data-bs-target="#modalPenjemputan">
                        Input Penjemputan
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
                    <h3 class="fw-bold"><?= $total_izin; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Disetujui</p>
                    <h3 class="fw-bold text-success"><?= $total_disetujui; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Menunggu</p>
                    <h3 class="fw-bold text-warning"><?= $total_menunggu; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Ditolak</p>
                    <h3 class="fw-bold text-danger"><?= $total_ditolak; ?></h3>
                </div>
            </div>
        </div>

    </div>


    <!-- DATA IZIN -->
    <div class="card history-card mb-4" id="data-izin">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">Data Perizinan Santri</h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Santri</th>
                            <th>Jenis Izin</th>
                            <th>Alasan</th>
                            <th>Tanggal Izin</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    while ($row = mysqli_fetch_assoc($result_izin)):

                        $id_santri = mysqli_real_escape_string(
                            $koneksi,
                            $row['id_santri']
                        );

                        $query_nama = mysqli_query($koneksi, "
                            SELECT nama_lengkap
                            FROM users
                            WHERE id = '$id_santri'
                            LIMIT 1
                        ");

                        $data_santri = mysqli_fetch_assoc($query_nama);

                        $nama_santri = $data_santri['nama_lengkap'] ?? '-';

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

                            <td class="fw-semibold">
                                <?= htmlspecialchars($nama_santri); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['jenis_izin']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['alasan']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['tanggal_izin']); ?>
                            </td>

                            <td>
                                <span class="badge <?= $badge_class; ?>">
                                    <?= ucfirst(htmlspecialchars($status)); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                    <?php if (mysqli_num_rows($result_izin) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada data perizinan santri.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>


    <!-- RIWAYAT PENJEMPUTAN -->
    <div class="card history-card" id="riwayat">

        <div class="card-header bg-white py-3">

            <h5 class="fw-bold mb-0">Riwayat Penjemputan Santri</h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Santri</th>
                            <th>Nama Penjemput</th>
                            <th>Hubungan</th>
                            <th>Tanggal</th>
                            <th>Jam</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    while ($row = mysqli_fetch_assoc($result_riwayat)):
                    ?>

                        <tr>
                            <td><?= $no++; ?></td>

                            <td>
                                <?= htmlspecialchars($row['nama_santri']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['nama_penjemput']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['hubungan']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['tanggal']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['jam']); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                    <?php if (mysqli_num_rows($result_riwayat) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada riwayat penjemputan santri.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>


    <!-- MODAL PENJEMPUTAN -->
    <div class="modal fade" id="modalPenjemputan" tabindex="-1">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">Form Penjemputan Santri</h5>

                    <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <form method="POST" action="proses-penjemputan.php">

                        <div class="mb-3">
                            <label class="form-label">Nama Santri</label>

                            <input type="text" name="nama_santri"
                                class="form-control"
                                placeholder="Masukkan nama santri"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kamar</label>

                            <input type="text" name="kamar"
                                class="form-control"
                                placeholder="Masukkan kamar santri"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Penjemput</label>

                            <input type="text" name="nama_penjemput"
                                class="form-control"
                                placeholder="Masukkan nama penjemput"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Hubungan dengan Santri</label>

                            <select name="hubungan" class="form-select" required>
                                <option value="">Pilih hubungan</option>
                                <option value="Ayah">Ayah</option>
                                <option value="Ibu">Ibu</option>
                                <option value="Kakak">Kakak</option>
                                <option value="Saudara">Saudara</option>
                                <option value="Wali">Wali</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor Telepon</label>

                            <input type="tel" name="telepon"
                                class="form-control"
                                placeholder="08xxxxxxxxxx"
                                required>
                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal</label>

                                <input type="date" name="tanggal"
                                    class="form-control"
                                    required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jam</label>

                                <input type="time" name="jam"
                                    class="form-control"
                                    required>
                            </div>

                        </div>

                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>

                            <textarea name="keterangan"
                                class="form-control"
                                rows="2"
                                placeholder="Keterangan tambahan"></textarea>
                        </div>

                        <button type="submit" name="submit"
                            class="btn btn-success w-100">
                            Simpan Penjemputan
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- FOOTER -->
<footer class="text-center py-3">
    E-Perizinan Santri &copy; <?= date('Y'); ?>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
