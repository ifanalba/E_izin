
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Keamanan | E-Izin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f6fa;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: #174c3c;
        }

        .navbar-brand,
        .nav-link {
            color: white !important;
        }

        .nav-link:hover {
            color: #cde8dc !important;
        }

        .welcome {
            background: #174c3c;
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.06);
        }

        .menu-card {
            transition: 0.2s;
            cursor: pointer;
        }

        .menu-card:hover {
            transform: translateY(-4px);
        }

        .menu-icon {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .summary-number {
            font-size: 28px;
            font-weight: bold;
            color: #174c3c;
        }

        .section-title {
            font-weight: bold;
            color: #174c3c;
        }

        .btn-green {
            background: #174c3c;
            color: white;
        }

        .btn-green:hover {
            background: #103a2d;
            color: white;
        }

        .table thead {
            background: #e8f1ed;
        }

        .empty-data {
            color: #888;
            padding: 25px;
        }

        footer {
            text-align: center;
            color: #888;
            padding: 20px;
            margin-top: 30px;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">
            E-Izin | Keamanan
        </a>

        <button class="navbar-toggler bg-light" type="button"
            data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#dashboard">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#data-izin">Data Izin Pulang</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#penjemputan">Penjemputan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#riwayat">Riwayat</a>
                </li>
            </ul>
        </div>
    </div>
</nav>


<div class="container mt-4" id="dashboard">

    <!-- WELCOME -->
    <div class="welcome">
        <h3>Dashboard Keamanan</h3>
        <p class="mb-0">
            Selamat datang di halaman keamanan E-Izin.
            Kelola pemeriksaan izin dan proses penjemputan santri.
        </p>
    </div>


    <!-- MENU -->
    <h5 class="section-title mb-3">Menu Utama</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card menu-card p-4 h-100"
                onclick="location.href='#data-izin'">
                <div class="menu-icon">📋</div>
                <h5>Data Izin Pulang</h5>
                <p class="text-muted mb-0">
                    Melihat data izin pulang santri dari Pengurus Perizinan.
                </p>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card menu-card p-4 h-100"
                onclick="location.href='#penjemputan'">
                <div class="menu-icon">👨‍👩‍👧</div>
                <h5>Input Penjemputan</h5>
                <p class="text-muted mb-0">
                    Mencatat informasi orang tua atau wali yang menjemput santri.
                </p>
            </div>
        </div>

    </div>


    <!-- RINGKASAN -->
    <h5 class="section-title mb-3">Ringkasan Perizinan</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">
            <div class="card p-3 text-center">
                <p class="text-muted mb-1">Total Izin</p>
                <div class="summary-number" id="totalIzin">-</div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card p-3 text-center">
                <p class="text-muted mb-1">Menunggu</p>
                <div class="summary-number" id="menunggu">-</div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card p-3 text-center">
                <p class="text-muted mb-1">Disetujui</p>
                <div class="summary-number" id="disetujui">-</div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="card p-3 text-center">
                <p class="text-muted mb-1">Sudah Dijemput</p>
                <div class="summary-number" id="sudahDijemput">-</div>
            </div>
        </div>

    </div>


    <!-- DATA IZIN -->
    <div class="card p-3 mb-4" id="data-izin">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="section-title mb-0">Data Izin Pulang Santri</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover text-center align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Santri</th>
                        <th>Kamar</th>
                        <th>Tujuan</th>
                        <th>Tanggal Izin</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td colspan="6" class="empty-data">
                            Data izin akan ditampilkan setelah terhubung
                            dengan role Pengurus Perizinan.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>


    <!-- FORM PENJEMPUTAN -->
    <div class="card p-4 mb-4" id="penjemputan">

        <h5 class="section-title mb-3">Input Penjemputan Santri</h5>

        <form id="formPenjemputan">

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label">Nama Santri</label>
                    <input type="text" class="form-control"
                        placeholder="Nama santri" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nama Penjemput</label>
                    <input type="text" class="form-control"
                        placeholder="Nama orang tua/wali" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Hubungan dengan Santri</label>
                    <select class="form-select" required>
                        <option value="">Pilih hubungan</option>
                        <option>Ayah</option>
                        <option>Ibu</option>
                        <option>Wali</option>
                        <option>Saudara</option>
                        <option>Lainnya</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nomor HP Penjemput</label>
                    <input type="tel" class="form-control"
                        placeholder="08xxxxxxxxxx" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nomor Kendaraan</label>
                    <input type="text" class="form-control"
                        placeholder="Contoh: AG 1234 XX">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tanggal Penjemputan</label>
                    <input type="date" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Jam Penjemputan</label>
                    <input type="time" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Keterangan</label>
                    <textarea class="form-control" rows="1"
                        placeholder="Keterangan tambahan"></textarea>
                </div>

            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-green">
                    Simpan Penjemputan
                </button>
                <button type="reset" class="btn btn-secondary">
                    Reset
                </button>
            </div>

        </form>

        <div id="pesan" class="mt-3"></div>

    </div>


    <!-- RIWAYAT -->
    <div class="card p-3 mb-4" id="riwayat">

        <h5 class="section-title mb-3">Riwayat Penjemputan</h5>

        <div class="table-responsive">
            <table class="table table-bordered table-hover text-center align-middle">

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

                <tbody id="tabelRiwayat">
                    <tr>
                        <td colspan="6" class="empty-data">
                            Belum ada data penjemputan.
                        </td>
                    </tr>
                </tbody>

            </table>
        </div>

    </div>

</div>


<footer>
    <p class="mb-0">E-Izin &copy; 2026 | Sistem Manajemen Perizinan</p>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    /*
       FRONT END SAJA

       Data izin belum diambil dari role lain.
       Data penjemputan belum disimpan ke database.
       Bagian ini nantinya dapat dihubungkan ke backend.
    */

    document.getElementById("formPenjemputan")
        .addEventListener("submit", function(event) {

            event.preventDefault();

            document.getElementById("pesan").innerHTML =
                '<div class="alert alert-info">' +
                'Form penjemputan siap dihubungkan dengan backend. ' +
                'Data belum disimpan karena saat ini masih front end saja.' +
                '</div>';

        });
</script>

</body>
</html>
