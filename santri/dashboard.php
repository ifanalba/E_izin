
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
                    <a class="nav-link" href="#izin-keluar">
                        Izin Keluar
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#izin-pulang">
                        Izin Pulang
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#riwayat">
                        Riwayat Izin
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-warning" href="#">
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

        <h3>Selamat Datang, Nabila!</h3>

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
                    <h3 class="fw-bold">12</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Disetujui</p>
                    <h3 class="fw-bold text-success">8</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Menunggu</p>
                    <h3 class="fw-bold text-warning">3</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card summary-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Ditolak</p>
                    <h3 class="fw-bold text-danger">1</h3>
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
                            <th>Tanggal Pengajuan</th>
                            <th>Jenis Izin</th>
                            <th>Tujuan</th>
                            <th>Tanggal Izin</th>
                            <th>Status</th>
                            <th>Catatan Pengurus</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td>1</td>
                            <td>20 Nov 2026</td>
                            <td>Izin Keluar</td>
                            <td>Keperluan keluarga</td>
                            <td>21 Nov 2026</td>
                            <td>
                                <span class="badge bg-success">
                                    Disetujui
                                </span>
                            </td>
                            <td>Silakan menjaga waktu kembali.</td>
                        </tr>

                        <tr>
                            <td>2</td>
                            <td>18 Nov 2026</td>
                            <td>Izin Pulang</td>
                            <td>Keperluan keluarga</td>
                            <td>22-24 Nov 2026</td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    Menunggu
                                </span>
                            </td>
                            <td>-</td>
                        </tr>

                        <tr>
                            <td>3</td>
                            <td>15 Nov 2026</td>
                            <td>Izin Keluar</td>
                            <td>Berobat</td>
                            <td>16 Nov 2026</td>
                            <td>
                                <span class="badge bg-danger">
                                    Ditolak
                                </span>
                            </td>
                            <td>Silakan ajukan ulang.</td>
                        </tr>

                    </tbody>

                </table>

            </div>
        </div>
    </div>

</div>


<!-- MODAL IZIN KELUAR -->
<div class="modal fade" id="modalKeluar" tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Form Izin Keluar</h5>

                <button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <form>

                    <div class="mb-3">
                        <label class="form-label">Nama Santri</label>
                        <input type="text" class="form-control"
                            placeholder="Masukkan nama santri">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tujuan Keluar</label>
                        <input type="text" class="form-control"
                            placeholder="Masukkan tujuan keluar">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alasan Izin</label>
                        <textarea class="form-control"
                            rows="2" placeholder="Masukkan alasan izin"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Keluar</label>
                        <input type="date" class="form-control">
                    </div>

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jam Keluar</label>
                            <input type="time" class="form-control">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jam Kembali</label>
                            <input type="time" class="form-control">
                        </div>

                    </div>

                    <button type="button" class="btn btn-primary w-100">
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

                <button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <form>

                    <div class="mb-3">
                        <label class="form-label">Nama Santri</label>
                        <input type="text" class="form-control"
                            placeholder="Masukkan nama santri">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat Tujuan</label>
                        <textarea class="form-control"
                            rows="2" placeholder="Masukkan alamat rumah"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alasan Pulang</label>
                        <textarea class="form-control"
                            rows="2" placeholder="Masukkan alasan pulang"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Mulai Pulang</label>
                        <input type="date" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Kembali</label>
                        <input type="date" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nomor Telepon Wali</label>
                        <input type="tel" class="form-control"
                            placeholder="08xxxxxxxxxx">
                    </div>

                    <button type="button" class="btn btn-success w-100">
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
