<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Ambil data barang untuk dropdown
$barang = mysqli_query($koneksi, "SELECT * FROM tb_barang ORDER BY nama_barang ASC");

// Ambil data distribusi (JOIN)
$distribusi = mysqli_query($koneksi, "
    SELECT d.*, b.nama_barang, b.merk
    FROM tb_distribusi d
    JOIN tb_barang b ON d.id_barang = b.id_barang
    ORDER BY d.id_distribusi DESC
");

$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Distribusi Barang</title>
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        /* Sidebar Modern */
        .sidebar {
            width: 260px;
            height: 100vh;
            background: #1b1f3b;
            padding-top: 20px;
            position: fixed;
            transition: 0.3s;
            overflow: hidden;
            z-index: 10;
        }

        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 18px;
            margin-bottom: 40px;
            position: relative;
            text-align: center;
        }

        .sidebar h4 {
            color: white;
            font-weight: 700;
        }

        .toggle-btn {
            background: none;
            border: none;
            color: white;
            font-size: 22px;
            cursor: pointer;
            margin-top: 22px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 15px 30px;
            color: #cfd3ff;
            text-decoration: none;
            font-size: 15px;
            transition: 0.2s;
        }

        .sidebar a:hover {
            background: #30345c;
            color: white;
        }

        .sidebar a.active {
            background: #0d6efd;
            font-weight: bold;
            color: white;
        }

        .sidebar a i {
            margin-right: 12px;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar.collapsed h4,
        .sidebar.collapsed a span {
            display: none;
        }

        .main-content {
            margin-left: 260px;
            padding: 25px;
            transition: 0.3s;
        }

        .sidebar.collapsed+.main-content {
            margin-left: 80px;
        }
    </style>
</head>

<body>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4>INVENTORY GUDANG</h4>
            <button class="toggle-btn" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
        </div>

        <a href="dashboard.php" class="<?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
        </a>

        <a href="barang.php" class="<?= ($current_page == 'barang.php') ? 'active' : ''; ?>">
            <i class="bi bi-box-seam"></i> <span>Data Barang</span>
        </a>

        <a href="peminjaman.php" class="<?= ($current_page == 'peminjaman.php') ? 'active' : ''; ?>">
            <i class="bi bi-arrow-left-right"></i> <span>Barang Dipinjam</span>
        </a>

        <a href="pengembalian.php" class="<?= ($current_page == 'pengembalian.php') ? 'active' : ''; ?>">
            <i class="bi bi-arrow-counterclockwise"></i> <span>Barang Kembali</span>
        </a>

        <a href="distribusi.php" class="<?= ($current_page == 'distribusi.php') ? 'active' : ''; ?>">
            <i class="bi bi-truck"></i> <span>Distribusi Barang</span>
        </a>

        <a href="laporan.php" class="<?= ($current_page == 'laporan.php') ? 'active' : ''; ?>">
            <i class="bi bi-file-earmark-text"></i> <span>Laporan</span>
        </a>


    </div>

    <div class="main-content p-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-primary">Distribusi Barang</h3>

            <!-- Tombol Logout Pojok Kanan Atas -->
            <div>
                <span class="me-3 fw-semibold">👋 Halo, <?= ucfirst($_SESSION['username']); ?></span>
                <a href="#" onclick="return confirmLogout();" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <!-- Tombol Tambah Distribusi (rapi dan sesuai layout dashboard) -->
        <div class="mb-3">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle"></i> Tambah Distribusi
            </button>
        </div>

        <div class="card p-3">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-primary text-center">
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Merk</th>
                            <th>Unit Kerja Tujuan</th>
                            <th>Jumlah</th>
                            <th>Tanggal Distribusi</th>
                            <th>Penanggung Jawab</th>
                            <th>Bukti Pengiriman</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while ($d = mysqli_fetch_assoc($distribusi)) { ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td><?= $d['nama_barang']; ?></td>
                                <td><?= $d['merk']; ?></td>
                                <td><?= $d['unit_kerja_tujuan']; ?></td>
                                <td class="text-center"><?= $d['jumlah_distribusi']; ?></td>
                                <td><?= $d['tanggal_distribusi']; ?></td>
                                <td><?= $d['penanggung_jawab']; ?></td>
                                <td>
                                    <?php if (!empty($d['bukti_pengiriman'])) { ?>
                                        <a href="pages/uploads/<?= $d['bukti_pengiriman']; ?>" target="_blank" class="btn btn-sm btn-info">
                                            Lihat Bukti
                                        </a>
                                    <?php } else { ?>
                                        <span class="text-muted">-</span>
                                    <?php } ?>
                                </td>

                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH DISTRIBUSI -->
    <div class="modal fade" id="modalTambah">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="tambah_distribusi.php" method="POST" enctype="multipart/form-data">

                    <div class="modal-header">
                        <h5 class="modal-title">Tambah Distribusi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <label class="form-label">Pilih Barang</label>
                        <select name="id_barang" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <?php while ($b = mysqli_fetch_assoc($barang)) { ?>
                                <option value="<?= $b['id_barang']; ?>">
                                    <?= $b['nama_barang']; ?> (<?= $b['merk']; ?>) - Stok: <?= $b['jumlah']; ?>
                                </option>
                            <?php } ?>
                        </select>

                        <label class="form-label mt-3">Unit Kerja Tujuan</label>
                        <input type="text" name="unit_kerja_tujuan" class="form-control" required>

                        <label class="form-label mt-3">Jumlah Distribusi</label>
                        <input type="number" name="jumlah_distribusi" class="form-control" required>

                        <label class="form-label mt-3">Penanggung Jawab</label>
                        <input type="text" name="penanggung_jawab" class="form-control" required>

                        <label>Bukti Pengiriman (PDF/JPG)</label>
                        <input type="file" name="bukti_pengiriman" class="form-control"
                            accept=".pdf,.jpg,.jpeg,.png">


                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>

                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById("sidebar").classList.toggle("collapsed");
        }
    </script>
    <script>
        function confirmLogout() {
            return confirm("Apakah Anda yakin ingin logout?") ?
                window.location.href = "../logout.php" :
                false;
        }
    </script>

</body>

</html>