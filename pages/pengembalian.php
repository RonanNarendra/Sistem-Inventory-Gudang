<?php
session_start();
include '../config/koneksi.php';


// Set page aktif otomatis
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil data pengembalian dari tb_peminjaman + tb_barang
$query = "
SELECT p.id_peminjaman, b.nama_barang, b.merk, p.unit_kerja, p.jumlah_pinjam, 
       p.tanggal_pinjam, p.tanggal_kembali, p.status, p.keterangan
FROM tb_peminjaman p
JOIN tb_barang b ON p.id_barang = b.id_barang
ORDER BY p.id_peminjaman DESC
";
$result = mysqli_query($koneksi, $query);

// Proses pengembalian barang
if (isset($_POST['proses_kembali'])) {

    $id_peminjaman   = $_POST['id_peminjaman'];
    $tanggal_kembali = $_POST['tanggal_kembali'];
    $kondisi         = $_POST['kondisi_setelah'];
    $ket             = $_POST['keterangan'];

    // ambil data peminjaman
    $q1 = mysqli_query($koneksi, "
        SELECT id_barang, jumlah_pinjam 
        FROM tb_peminjaman 
        WHERE id_peminjaman = '$id_peminjaman'
    ");
    $d = mysqli_fetch_assoc($q1);

    $id_barang = $d['id_barang'];
    $jumlah    = $d['jumlah_pinjam'];

    // 1. Tambahkan riwayat ke tb_pengembalian
    mysqli_query($koneksi, "
        INSERT INTO tb_pengembalian (id_peminjaman, id_barang, jumlah, tanggal_kembali, kondisi_setelah, keterangan)
        VALUES ('$id_peminjaman', '$id_barang', '$jumlah', '$tanggal_kembali', '$kondisi', '$ket')
    ");

    // 2. Update status peminjaman
    mysqli_query($koneksi, "
        UPDATE tb_peminjaman 
        SET status='Dikembalikan', tanggal_kembali='$tanggal_kembali'
        WHERE id_peminjaman='$id_peminjaman'
    ");

    // 3. Kembalikan stok barang
    mysqli_query($koneksi, "
        UPDATE tb_barang 
        SET jumlah = jumlah + $jumlah
        WHERE id_barang = '$id_barang'
    ");

    echo "<script>
            alert('Barang telah dikembalikan!');
            window.location='pengembalian.php';
          </script>";
    exit;
}



?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Barang Kembali - Inventory Sarpras</title>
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

        .table thead th {
            text-align: center !important;
            vertical-align: middle !important;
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

    <!-- Main content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold m-0">Barang Kembali</h3>

            <div class="d-flex align-items-center">
                <span class="me-3 fw-semibold">👋 Halo, <?= ucfirst($_SESSION['username']); ?></span>
                <a href="#" onclick="return confirmLogout();" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>


        <div class="card shadow p-3">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Merk</th>
                        <th>Unit Kerja</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    while ($row = mysqli_fetch_assoc($result)) {
                        echo "<tr>";
                        echo "<td>{$no}</td>";
                        echo "<td>{$row['nama_barang']}</td>";
                        echo "<td>{$row['merk']}</td>";
                        echo "<td>{$row['unit_kerja']}</td>";
                        echo "<td>{$row['jumlah_pinjam']}</td>";
                        echo "<td>{$row['tanggal_pinjam']}</td>";
                        echo "<td>" . ($row['tanggal_kembali'] ?: '-') . "</td>";

                        // status badge
                        $badge = ($row['status'] == 'Dikembalikan')
                            ? '<span class="badge bg-success">Dikembalikan</span>'
                            : '<span class="badge bg-warning text-dark">Dipinjam</span>';
                        echo "<td>{$badge}</td>";

                        // kolom aksi
                        echo "<td>";

                        if ($row['status'] == 'Dipinjam') {
                            echo "
                                <button 
                                    class='btn btn-sm btn-primary'
                                    data-bs-toggle='modal'
                                    data-bs-target='#modalKembali'
                                    data-id='{$row['id_peminjaman']}'>
                                    Kembalikan
                                </button>
                            ";
                        } else {
                            echo "(selesai)";
                        }

                        echo "</td>";
                        echo "</tr>";

                        $no++;
                    }

                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Modal Pengembalian -->
    <div class="modal fade" id="modalKembali" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">

                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">Proses Pengembalian Barang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <input type="hidden" name="id_peminjaman" id="id_peminjaman">


                        <div class="mb-3">
                            <label class="fw-bold mt-3">Tanggal Kembali:</label>
                            <input type="date"
                                name="tanggal_kembali"
                                class="form-control"
                                max="<?= date('Y-m-d'); ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kondisi Setelah Dipakai</label>
                            <select class="form-select" name="kondisi_setelah" required>
                                <option value="" disabled selected>Pilih kondisi...</option>
                                <option value="baik">Baik</option>
                                <option value="rusak ringan">Rusak Ringan</option>
                                <option value="rusak berat">Rusak Berat</option>
                            </select>

                        </div>

                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control"></textarea>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="submit" name="proses_kembali" class="btn btn-primary">Simpan</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var modalKembali = document.getElementById("modalKembali");

            modalKembali.addEventListener("show.bs.modal", function(event) {
                var button = event.relatedTarget;
                var idPeminjaman = button.getAttribute("data-id");
                document.getElementById("id_peminjaman").value = idPeminjaman;
            });
        });
    </script>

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