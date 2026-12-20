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

// AMBIL DATA PETUGAS
$user_id = (int) $_SESSION['user_id'];
$user = null;
$stmt_user = mysqli_prepare($koneksi, "SELECT id, nama_lengkap, username, role FROM users WHERE id = ? LIMIT 1");
if ($stmt_user) {
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    mysqli_stmt_execute($stmt_user);
    $result_user = mysqli_stmt_get_result($stmt_user);
    $user = $result_user ? mysqli_fetch_assoc($result_user) : null;
    mysqli_stmt_close($stmt_user);
}

// AMBIL DAFTAR SANTRI UNTUK DROPDOWN PENJEMPUTAN
$result_santri = mysqli_query($koneksi, "
    SELECT id, nama_lengkap, username
    FROM users
    WHERE role = 'santri'
    ORDER BY nama_lengkap ASC
");

// HITUNG TOTAL IZIN
$q_total = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar
        UNION ALL
        SELECT id FROM log_pulang
    ) AS semua
");
$total_izin = $q_total ? (int) (mysqli_fetch_assoc($q_total)['total'] ?? 0) : 0;

// HITUNG IZIN MENUNGGU
$q_menunggu = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status = 'menunggu'
        UNION ALL
        SELECT id FROM log_pulang WHERE status = 'menunggu'
    ) AS semua
");
$total_menunggu = $q_menunggu ? (int) (mysqli_fetch_assoc($q_menunggu)['total'] ?? 0) : 0;

// HITUNG IZIN DISETUJUI / AKTIF KELUAR
$q_disetujui = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status IN ('diterima', 'keluar')
        UNION ALL
        SELECT id FROM log_pulang WHERE status IN ('diterima', 'pulang')
    ) AS semua
");
$total_disetujui = $q_disetujui ? (int) (mysqli_fetch_assoc($q_disetujui)['total'] ?? 0) : 0;

// HITUNG IZIN DITOLAK
$q_ditolak = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status = 'ditolak'
        UNION ALL
        SELECT id FROM log_pulang WHERE status = 'ditolak'
    ) AS semua
");
$total_ditolak = $q_ditolak ? (int) (mysqli_fetch_assoc($q_ditolak)['total'] ?? 0) : 0;

// AMBIL DATA IZIN SANTRI (disesuaikan dengan kolom aktual di phpMyAdmin)
$query_izin = "
    SELECT
        gabungan.id,
        gabungan.tipe_izin,
        gabungan.jenis_izin,
        gabungan.id_santri,
        COALESCE(u.nama_lengkap, '-') AS nama_santri,
        gabungan.alasan,
        gabungan.tanggal_mulai,
        gabungan.tanggal_aktual_keluar,
        gabungan.tanggal_kembali,
        gabungan.catatan_metode,
        gabungan.catatan_pengurus,
        gabungan.status
    FROM (
        SELECT
            id,
            'keluar' AS tipe_izin,
            'Izin Keluar' AS jenis_izin,
            id_santri,
            alasan,
            waktu_mulai AS tanggal_mulai,
            NULL AS tanggal_aktual_keluar,
            waktu_selesai AS tanggal_kembali,
            COALESCE(catatan, '-') AS catatan_metode,
            COALESCE(catatan_pengurus, '-') AS catatan_pengurus,
            status
        FROM log_keluar

        UNION ALL

        SELECT
            id,
            'pulang' AS tipe_izin,
            'Izin Pulang' AS jenis_izin,
            id_santri,
            alasan,
            rencana_pulang AS tanggal_mulai,
            tanggal_pulang AS tanggal_aktual_keluar,
            tanggal_kembali AS tanggal_kembali,
            COALESCE(metode_pulang, '-') AS catatan_metode,
            '-' AS catatan_pengurus,
            status
        FROM log_pulang
    ) AS gabungan
    LEFT JOIN users u ON gabungan.id_santri = u.id
    ORDER BY gabungan.tanggal_mulai DESC, gabungan.id DESC
";

$result_izin = mysqli_query($koneksi, $query_izin);

// AMBIL PESAN NOTIFIKASI (FLASH MESSAGE)
$flash_success = $_SESSION['success'] ?? null;
$flash_error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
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
                    <a class="nav-link active" href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-warning" href="../proses-logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4 mb-5">

    <!-- NOTIFIKASI -->
    <?php if ($flash_success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flash_success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($flash_error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flash_error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- WELCOME SECTION -->
    <div class="welcome-section mb-4">
        <h3>
            Selamat Datang,
            <?= htmlspecialchars($user['nama_lengkap'] ?? 'Petugas Keamanan'); ?>!
        </h3>
        <p class="mb-0">
            Selamat datang di Dashboard Petugas Keamanan.
            Silakan pantau data perizinan, catat penjemputan santri, dan perbarui status keluar/kembali santri sesuai prosedur.
        </p>
    </div>

    <!-- MENU -->
    <h5 class="section-title mb-3">Menu Keamanan</h5>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card menu-card h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold">Penjemputan Santri</h5>
                    <p class="text-muted">
                        Mencatat data izin pulang / penjemputan santri langsung ke tabel <code>log_pulang</code>.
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
                    <p class="text-muted mb-1">Disetujui / Aktif</p>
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
                            <th>Tanggal / Waktu</th>
                            <th>Metode / Catatan</th>
                            <th>Catatan Pengurus</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;
                    $jumlah_izin = $result_izin ? mysqli_num_rows($result_izin) : 0;

                    while ($result_izin && ($row = mysqli_fetch_assoc($result_izin))):
                        $id_izin = (int) $row['id'];
                        $tipe_izin = $row['tipe_izin'];
                        $nama_santri = $row['nama_santri'] ?? '-';
                        $status = strtolower($row['status'] ?? '');
                        $badge_class = 'bg-secondary';

                        if ($status === 'menunggu') {
                            $badge_class = 'bg-warning text-dark';
                        } elseif ($status === 'diterima') {
                            $badge_class = 'bg-success';
                        } elseif ($status === 'ditolak') {
                            $badge_class = 'bg-danger';
                        } elseif ($status === 'keluar' || $status === 'pulang') {
                            $badge_class = 'bg-info text-dark';
                        } elseif ($status === 'kembali') {
                            $badge_class = 'bg-primary';
                        }
                    ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($nama_santri); ?></td>
                            <td><?= htmlspecialchars($row['jenis_izin']); ?></td>
                            <td><?= htmlspecialchars($row['alasan'] ?? '-'); ?></td>
                            <td>
                                <small class="d-block">
                                    <strong>Mulai / Rencana:</strong> <?= htmlspecialchars($row['tanggal_mulai'] ?? '-'); ?>
                                </small>
                                <?php if (!empty($row['tanggal_aktual_keluar'])): ?>
                                    <small class="d-block text-info">
                                        <strong>Pulang:</strong> <?= htmlspecialchars($row['tanggal_aktual_keluar']); ?>
                                    </small>
                                <?php endif; ?>
                                <?php if (!empty($row['tanggal_kembali'])): ?>
                                    <small class="d-block text-primary">
                                        <strong>Kembali:</strong> <?= htmlspecialchars($row['tanggal_kembali']); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['metode_pulang'] ?? '-'); ?></td>
                            <td>
                                <?php if ($row['jenis_tabel'] === 'log_keluar'): ?>
                                    <?= nl2br(htmlspecialchars(trim($row['catatan_pengurus'] ?? '') !== '' ? $row['catatan_pengurus'] : '-')); ?>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $badge_class; ?>">
                                    <?= ucfirst(htmlspecialchars($status)); ?>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <?php if ($status === 'diterima'): ?>
                                    <a href="proses-status.php?tipe=<?= urlencode($tipe_izin); ?>&id=<?= $id_izin; ?>&aksi=keluar"
                                       class="btn btn-sm btn-info text-white"
                                       onclick="return confirm('Ubah status santri <?= htmlspecialchars(addslashes($nama_santri)); ?> menjadi KELUAR?');">
                                        Keluar
                                    </a>
                                <?php elseif ($status === 'keluar' || $status === 'pulang'): ?>
                                    <a href="proses-status.php?tipe=<?= urlencode($tipe_izin); ?>&id=<?= $id_izin; ?>&aksi=kembali"
                                       class="btn btn-sm btn-primary"
                                       onclick="return confirm('Ubah status santri <?= htmlspecialchars(addslashes($nama_santri)); ?> menjadi KEMBALI?');">
                                        Kembali
                                    </a>
                                <?php elseif ($status === 'kembali'): ?>
                                    <span class="text-muted small">Selesai</span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                    <?php if ($jumlah_izin === 0): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Belum ada data perizinan santri.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL PENJEMPUTAN (sesuai kolom aktual tabel log_pulang) -->
    <div class="modal fade" id="modalPenjemputan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Form Penjemputan Santri</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <form method="POST" action="proses-penjemputan.php">

                        <div class="mb-3">
                            <label class="form-label">Santri</label>
                            <select name="id_santri" class="form-select" required>
                                <option value="">-- Pilih Santri --</option>
                                <?php if ($result_santri && mysqli_num_rows($result_santri) > 0): ?>
                                    <?php while ($santri = mysqli_fetch_assoc($result_santri)): ?>
                                        <option value="<?= (int) $santri['id']; ?>">
                                            <?= htmlspecialchars($santri['nama_lengkap']); ?>
                                            (<?= htmlspecialchars($santri['username']); ?>)
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alasan</label>
                            <textarea name="alasan" class="form-control" rows="2"
                                placeholder="Masukkan alasan pulang / penjemputan" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rencana Pulang</label>
                            <input type="date" name="rencana_pulang"
                                class="form-control"
                                value="<?= date('Y-m-d'); ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tanggal &amp; Jam Pulang (Aktual)</label>
                            <input type="datetime-local" name="tanggal_pulang"
                                class="form-control"
                                value="<?= date('Y-m-d\TH:i'); ?>">
                            <div class="form-text">Kosongkan jika santri belum benar-benar keluar.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Metode Pulang</label>
                            <select name="metode_pulang" class="form-select" required>
                                <option value="">-- Pilih Metode Pulang --</option>
                                <option value="Dijemput Orang Tua">Dijemput Orang Tua</option>
                                <option value="Dijemput Wali">Dijemput Wali</option>
                                <option value="Dijemput Saudara">Dijemput Saudara</option>
                                <option value="Mandiri">Mandiri</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status Awal</label>
                            <select name="status" class="form-select" required>
                                <option value="diterima">Diterima (siap keluar)</option>
                                <option value="keluar" selected>Keluar (langsung dijemput)</option>
                                <option value="menunggu">Menunggu</option>
                            </select>
                        </div>

                        <button type="submit" name="submit" class="btn btn-success w-100">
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