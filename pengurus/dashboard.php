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

$user_id = mysqli_real_escape_string($koneksi, (string)$_SESSION['user_id']);

// DATA PENGURUS
$query_user = mysqli_query($koneksi, "
    SELECT * FROM users WHERE id = '$user_id' LIMIT 1
");
$user = mysqli_fetch_assoc($query_user);

if (!$user) {
    exit("Data pengurus tidak ditemukan.");
}

$nama = $user['nama_lengkap'] ?? 'Pengurus';

// MENU DASHBOARD
$menu = $_GET['menu'] ?? 'dashboard';
$menu_valid = ['dashboard', 'pengajuan', 'santri', 'riwayat', 'laporan'];

if (!in_array($menu, $menu_valid, true)) {
    $menu = 'dashboard';
}

$pesan = '';
if (isset($_GET['pesan'])) {
    $pesan = $_GET['pesan'];
}

// TOKEN KEAMANAN FORM
if (empty($_SESSION['token_pengurus'])) {
    $_SESSION['token_pengurus'] = bin2hex(random_bytes(32));
}

// PROSES PERSETUJUAN / PENOLAKAN IZIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {

    if (!hash_equals(
        $_SESSION['token_pengurus'],
        $_POST['token'] ?? ''
    )) {
        exit("Permintaan tidak valid.");
    }

    $id_izin = (int)($_POST['id_izin'] ?? 0);
    $jenis_tabel = $_POST['jenis_tabel'] ?? '';
    $status_baru = $_POST['status_baru'] ?? '';

    $tabel_diizinkan = ['log_keluar', 'log_pulang'];
    $status_diizinkan = ['diterima', 'ditolak'];

    if (
        $id_izin > 0 &&
        in_array($jenis_tabel, $tabel_diizinkan, true) &&
        in_array($status_baru, $status_diizinkan, true)
    ) {
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE `$jenis_tabel`
             SET status = ?
             WHERE id = ? AND status = 'menunggu'"
        );

        mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_izin);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $pesan = $status_baru === 'diterima'
                ? 'Pengajuan berhasil disetujui.'
                : 'Pengajuan berhasil ditolak.';
        } else {
            $pesan = 'Pengajuan tidak ditemukan atau sudah diproses.';
        }

        mysqli_stmt_close($stmt);
    } else {
        $pesan = 'Data permintaan tidak valid.';
    }

    header("Location: dashboard.php?menu=pengajuan&pesan=" . urlencode($pesan));
    exit;
}

// HITUNG TOTAL SANTRI
$q_santri = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'santri'
");
$total_santri = mysqli_fetch_assoc($q_santri)['total'] ?? 0;

// HITUNG TOTAL PENGAJUAN
$q_total = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar
        UNION ALL
        SELECT id FROM log_pulang
    ) AS semua
");
$total_izin = mysqli_fetch_assoc($q_total)['total'] ?? 0;

// HITUNG IZIN MENUNGGU
$q_menunggu = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status = 'menunggu'
        UNION ALL
        SELECT id FROM log_pulang WHERE status = 'menunggu'
    ) AS semua
");
$total_menunggu = mysqli_fetch_assoc($q_menunggu)['total'] ?? 0;

// HITUNG IZIN DISETUJUI
$q_diterima = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar
        WHERE status IN ('diterima', 'keluar', 'kembali')
        UNION ALL
        SELECT id FROM log_pulang
        WHERE status IN ('diterima', 'pulang', 'kembali')
    ) AS semua
");
$total_diterima = mysqli_fetch_assoc($q_diterima)['total'] ?? 0;

// HITUNG IZIN DITOLAK
$q_ditolak = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total FROM (
        SELECT id FROM log_keluar WHERE status = 'ditolak'
        UNION ALL
        SELECT id FROM log_pulang WHERE status = 'ditolak'
    ) AS semua
");
$total_ditolak = mysqli_fetch_assoc($q_ditolak)['total'] ?? 0;

// DATA GABUNGAN IZIN KELUAR DAN PULANG
$query_semua = "
    SELECT
        l.id,
        l.id_santri,
        u.nama_lengkap,
        'Izin Keluar' AS jenis_izin,
        l.alasan,
        DATE_FORMAT(l.waktu_mulai, '%d %b %Y (%H:%i)') AS waktu_izin,
        l.status,
        IFNULL(l.catatan_pengurus, '-') AS catatan,
        'log_keluar' AS jenis_tabel,
        l.waktu_mulai AS urut
    FROM log_keluar l
    LEFT JOIN users u ON u.id = l.id_santri

    UNION ALL

    SELECT
        p.id,
        p.id_santri,
        u.nama_lengkap,
        'Izin Pulang' AS jenis_izin,
        p.alasan,
        DATE_FORMAT(p.rencana_pulang, '%d %b %Y') AS waktu_izin,
        p.status,
        IFNULL(p.metode_pulang, '-') AS catatan,
        'log_pulang' AS jenis_tabel,
        p.rencana_pulang AS urut
    FROM log_pulang p
    LEFT JOIN users u ON u.id = p.id_santri
";

$query_semua .= " ORDER BY urut DESC";

$result_semua = mysqli_query($koneksi, $query_semua);

if (!$result_semua) {
    exit("Gagal mengambil data perizinan. Periksa struktur tabel database.");
}

$data_izin = [];

while ($row = mysqli_fetch_assoc($result_semua)) {
    $data_izin[] = $row;
}

// FILTER PENGAJUAN DAN RIWAYAT
$data_pengajuan = array_filter($data_izin, function($row) {
    return $row['status'] === 'menunggu';
});

$data_riwayat = array_filter($data_izin, function($row) {
    return $row['status'] !== 'menunggu';
});

// DATA SANTRI
$result_santri = mysqli_query($koneksi, "
    SELECT id, nama_lengkap
    FROM users
    WHERE role = 'santri'
    ORDER BY nama_lengkap ASC
");

// JUDUL HALAMAN
$judul = [
    'dashboard' => 'Dashboard Pengurus',
    'pengajuan' => 'Pengajuan Perizinan Santri',
    'santri' => 'Data Santri',
    'riwayat' => 'Riwayat Perizinan',
    'laporan' => 'Laporan Perizinan'
];

function h($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

function badgeStatus($status) {
    $class = 'secondary';

    if ($status === 'menunggu') {
        $class = 'warning text-dark';
    } elseif ($status === 'diterima') {
        $class = 'success';
    } elseif ($status === 'ditolak') {
        $class = 'danger';
    } elseif (in_array($status, ['keluar', 'pulang'], true)) {
        $class = 'info text-dark';
    } elseif ($status === 'kembali') {
        $class = 'primary';
    }

    return '<span class="badge bg-' . $class . '">' .
        h(ucfirst($status)) . '</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Pengurus</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">
            E-Perizinan Pengurus
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link <?= $menu === 'dashboard' ? 'active' : '' ?>"
                       href="dashboard.php?menu=dashboard">Dashboard</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $menu === 'pengajuan' ? 'active' : '' ?>"
                       href="dashboard.php?menu=pengajuan">Pengajuan Izin</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $menu === 'santri' ? 'active' : '' ?>"
                       href="dashboard.php?menu=santri">Data Santri</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $menu === 'riwayat' ? 'active' : '' ?>"
                       href="dashboard.php?menu=riwayat">Riwayat</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $menu === 'laporan' ? 'active' : '' ?>"
                       href="dashboard.php?menu=laporan">Laporan</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-warning" href="../proses-logout.php"
                       onclick="return confirm('Yakin ingin logout?')">Logout</a>
                </li>

            </ul>
        </div>
    </div>
</nav>


<div class="container mt-4 mb-5">

    <!-- HEADER -->
    <div class="welcome-section mb-4">
        <h3>Selamat Datang, <?= h($nama) ?>!</h3>
        <p class="mb-0">
            Selamat datang di Sistem Informasi Perizinan Santri.
            Silakan kelola pengajuan perizinan santri melalui dashboard ini.
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <?= h($pesan) ?>
            <button type="button" class="btn-close"
                data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <h5 class="section-title mb-3"><?= h($judul[$menu]) ?></h5>


    <?php if ($menu === 'dashboard'): ?>

    <!-- RINGKASAN -->
    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Santri</p>
                    <h3 class="fw-bold text-primary"><?= $total_santri ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Pengajuan</p>
                    <h3 class="fw-bold"><?= $total_izin ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Menunggu</p>
                    <h3 class="fw-bold text-warning"><?= $total_menunggu ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Disetujui</p>
                    <h3 class="fw-bold text-success"><?= $total_diterima ?></h3>
                </div>
            </div>
        </div>

    </div>

    <!-- MENU PENGELOLAAN -->
    <h5 class="section-title mb-3">Menu Pengelolaan</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card menu-card h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold">📋 Pengajuan Izin</h5>
                    <p class="text-muted">
                        Periksa dan kelola pengajuan izin keluar maupun pulang.
                    </p>
                    <a href="dashboard.php?menu=pengajuan"
                       class="btn btn-primary w-100">
                        Periksa Pengajuan
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card menu-card h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold">👥 Data Santri</h5>
                    <p class="text-muted">
                        Melihat daftar santri yang terdaftar dalam sistem.
                    </p>
                    <a href="dashboard.php?menu=santri"
                       class="btn btn-success w-100">
                        Lihat Data Santri
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card menu-card h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold">🕘 Riwayat Perizinan</h5>
                    <p class="text-muted">
                        Melihat pengajuan yang sudah diproses.
                    </p>
                    <a href="dashboard.php?menu=riwayat"
                       class="btn btn-info w-100 text-white">
                        Lihat Riwayat
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card menu-card h-100">
                <div class="card-body p-4">
                    <h5 class="fw-bold">📊 Laporan Perizinan</h5>
                    <p class="text-muted">
                        Melihat ringkasan seluruh aktivitas perizinan.
                    </p>
                    <a href="dashboard.php?menu=laporan"
                       class="btn btn-dark w-100">
                        Lihat Laporan
                    </a>
                </div>
            </div>
        </div>

    </div>

    <!-- PENGAJUAN TERBARU -->
    <div class="card history-card">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Pengajuan Terbaru</h5>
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
                            <th>Waktu</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    foreach (array_slice($data_izin, 0, 5) as $row):
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= h($row['nama_lengkap'] ?? 'Tidak diketahui') ?></td>
                            <td><?= h($row['jenis_izin']) ?></td>
                            <td><?= h($row['alasan']) ?></td>
                            <td><?= h($row['waktu_izin']) ?></td>
                            <td><?= badgeStatus($row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($data_izin)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada pengajuan izin.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <?php elseif ($menu === 'pengajuan'): ?>

    <!-- DAFTAR PENGAJUAN -->
    <div class="card history-card">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Pengajuan Menunggu Pemeriksaan</h5>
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
                            <th>Waktu Izin</th>
                            <th>Status</th>
                            <th>Keputusan</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php $no = 1; foreach ($data_pengajuan as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= h($row['nama_lengkap'] ?? 'Tidak diketahui') ?></td>
                            <td><?= h($row['jenis_izin']) ?></td>
                            <td><?= h($row['alasan']) ?></td>
                            <td><?= h($row['waktu_izin']) ?></td>
                            <td><?= badgeStatus($row['status']) ?></td>
                            <td>
                                <div class="d-flex gap-2 flex-wrap">
                                    <form method="POST">
                                        <input type="hidden" name="token"
                                            value="<?= h($_SESSION['token_pengurus']) ?>">
                                        <input type="hidden" name="id_izin"
                                            value="<?= (int)$row['id'] ?>">
                                        <input type="hidden" name="jenis_tabel"
                                            value="<?= h($row['jenis_tabel']) ?>">
                                        <input type="hidden" name="status_baru"
                                            value="diterima">
                                        <button type="submit" name="ubah_status"
                                            class="btn btn-success btn-sm"
                                            onclick="return confirm('Setujui pengajuan ini?')">
                                            Setujui
                                        </button>
                                    </form>

                                    <form method="POST">
                                        <input type="hidden" name="token"
                                            value="<?= h($_SESSION['token_pengurus']) ?>">
                                        <input type="hidden" name="id_izin"
                                            value="<?= (int)$row['id'] ?>">
                                        <input type="hidden" name="jenis_tabel"
                                            value="<?= h($row['jenis_tabel']) ?>">
                                        <input type="hidden" name="status_baru"
                                            value="ditolak">
                                        <button type="submit" name="ubah_status"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Tolak pengajuan ini?')">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($data_pengajuan)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada pengajuan yang menunggu.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <?php elseif ($menu === 'santri'): ?>

    <!-- DATA SANTRI -->
    <div class="card history-card">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Daftar Santri</h5>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Santri</th>
                            <th>ID Santri</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; while ($row = mysqli_fetch_assoc($result_santri)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= h($row['nama_lengkap']) ?></td>
                            <td><?= h($row['id']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <?php if ($no === 1): ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                Belum ada data santri.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <?php elseif ($menu === 'riwayat'): ?>

    <!-- RIWAYAT -->
    <div class="card history-card">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Riwayat Perizinan Santri</h5>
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
                            <th>Waktu</th>
                            <th>Status</th>
                            <th>Catatan / Metode</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; foreach ($data_riwayat as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= h($row['nama_lengkap'] ?? 'Tidak diketahui') ?></td>
                            <td><?= h($row['jenis_izin']) ?></td>
                            <td><?= h($row['alasan']) ?></td>
                            <td><?= h($row['waktu_izin']) ?></td>
                            <td><?= badgeStatus($row['status']) ?></td>
                            <td><?= h($row['catatan']) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($data_riwayat)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Belum ada riwayat perizinan.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <?php elseif ($menu === 'laporan'): ?>

    <!-- LAPORAN -->
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted">Total Santri</p>
                    <h3 class="text-primary"><?= $total_santri ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted">Total Pengajuan</p>
                    <h3><?= $total_izin ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted">Menunggu</p>
                    <h3 class="text-warning"><?= $total_menunggu ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted">Disetujui</p>
                    <h3 class="text-success"><?= $total_diterima ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted">Ditolak</p>
                    <h3 class="text-danger"><?= $total_ditolak ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card history-card mt-4">
        <div class="card-body">
            <h5 class="fw-bold">Rekapitulasi Perizinan</h5>
            <p class="text-muted">
                Laporan ini menghitung seluruh pengajuan izin keluar
                dan izin pulang yang tercatat dalam sistem.
            </p>
            <button class="btn btn-primary" onclick="window.print()">
                Cetak Laporan
            </button>
        </div>
    </div>

    <?php endif; ?>

    <footer class="text-center mt-5 mb-3">
        © 2026 E-Perizinan Santri | Dashboard Pengurus
    </footer>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>