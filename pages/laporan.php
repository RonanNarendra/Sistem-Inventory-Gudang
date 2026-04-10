<?php
session_start();
include '../config/koneksi.php';

// Set halaman aktif
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Laporan Inventory</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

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

        .container-box {
            max-width: 800px;
            margin: 50px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .section-title {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .btn-excel-small {
            background: #28a745;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex !important;
            align-items: center;
            gap: 8px;
            width: auto !important;
            max-width: fit-content !important;
            white-space: nowrap;

            transition: 0.2s;
        }

        .btn-excel-small:hover {
            background: #218838;
            color: white;
        }

        .btn-excel-small i {
            font-size: 18px;
            width: 18px;
            height: 18px;
            line-height: 18px;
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
            <h3 class="fw-bold m-0">Laporan</h3>

            <div>
                <span class="me-3 fw-semibold">👋 Halo, <?= ucfirst($_SESSION['username']); ?></span>
                <a href="#" onclick="return confirmLogout();" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <div class="card">
            <p>Pilih jenis laporan yang ingin Anda unduh.</p>

            <a href="../export/export_laporan.php" class="btn-excel-small">
                <i class="fa-solid fa-file-excel"></i> Unduh Excel
            </a>
            <hr>
            <h3>Isi Laporan Excel</h3>
            <ul>
                <li><strong>Sheet 1:</strong> Data Barang</li>
                <li><strong>Sheet 2:</strong> Peminjaman Barang</li>
                <li><strong>Sheet 3:</strong> Pengembalian Barang</li>
                <li><strong>Sheet 4:</strong> Distribusi Barang</li>
            </ul>
        </div>

    </div>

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