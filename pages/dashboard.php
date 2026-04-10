<?php
session_start();
include '../config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
  header("Location: ../login.php");
  exit();
}

// Set page aktif otomatis
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil data ringkasan dari database
$total_barang_card = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM tb_barang"))['total'];
$total_pinjam_card = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM tb_peminjaman WHERE status='Dipinjam'"))['total'];
$total_kembali_card = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM tb_peminjaman WHERE status='Dikembalikan'"))['total'];
$total_distribusi_card = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM tb_distribusi"))['total'];

// BARANG PER BULAN
$qBarang = mysqli_query(
  $koneksi,
  "SELECT DATE_FORMAT(tanggal_masuk, '%b') AS bulan, COUNT(*) AS total 
 FROM tb_barang
 GROUP BY MONTH(tanggal_masuk)"
);

$bulan_barang = [];
$total_barang = [];
while ($r = mysqli_fetch_assoc($qBarang)) {
  $bulan_barang[] = $r['bulan'];
  $total_barang[] = (int)$r['total'];
}

// PEMINJAMAN PER BULAN
$qPinjam = mysqli_query(
  $koneksi,
  "SELECT DATE_FORMAT(tanggal_pinjam, '%b') AS bulan, COUNT(*) AS total 
 FROM tb_peminjaman
 GROUP BY MONTH(tanggal_pinjam)"
);

$bulan_pinjam = [];
$total_pinjam = [];
while ($r = mysqli_fetch_assoc($qPinjam)) {
  $bulan_pinjam[] = $r['bulan'];
  $total_pinjam[] = (int)$r['total'];
}

// PENGEMBALIAN PER BULAN
$qKembali = mysqli_query(
  $koneksi,
  "SELECT DATE_FORMAT(tanggal_kembali, '%b') AS bulan, COUNT(*) AS total 
 FROM tb_pengembalian
 GROUP BY MONTH(tanggal_kembali)"
);

$bulan_kembali = [];
$total_kembali = [];
while ($r = mysqli_fetch_assoc($qKembali)) {
  $bulan_kembali[] = $r['bulan'];
  $total_kembali[] = (int)$r['total'];
}

// DISTRIBUSI PER BULAN
$qDistribusi = mysqli_query(
  $koneksi,
  "SELECT DATE_FORMAT(tanggal_distribusi, '%b') AS bulan, COUNT(*) AS total 
 FROM tb_distribusi
 GROUP BY MONTH(tanggal_distribusi)"
);

$bulan_distribusi = [];
$total_distribusi = [];
while ($r = mysqli_fetch_assoc($qDistribusi)) {
  $bulan_distribusi[] = $r['bulan'];
  $total_distribusi[] = (int)$r['total'];
}


?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Inventory Sarpras</title>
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

    .hover-shadow:hover {
      transform: scale(1.03);
      transition: 0.2s;
      box-shadow: 0px 0px 12px rgba(0, 0, 0, 0.2) !important;
    }

    .card:hover {
      transform: translateY(-5px);
      transition: 0.3s ease-in-out;
      cursor: pointer;
    }

    .dashboard-card {
      transition: transform .2s ease-in-out, box-shadow .2s ease-in-out;
      cursor: pointer;
    }

    .dashboard-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
    }

    .chart-section {
      margin-top: 40px;
    }

    .chart-title {
      font-size: 20px;
      font-weight: bold;
      margin-bottom: 20px;
      text-align: center;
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

  <!-- Main Content -->
  <div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="fw-bold text-dark">Dashboard</h2>

      <!-- Tombol Logout di pojok kanan atas -->
      <div>
        <span class="me-3 fw-semibold">👋 Halo, <?= ucfirst($_SESSION['username']); ?></span>
        <a href="#" onclick="return confirmLogout();" class="btn btn-outline-danger btn-sm">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </div>

    <div class="row g-4">

      <!-- Total Barang -->
      <div class="col-md-3">
        <a href="barang.php" class="text-decoration-none">
          <div class="card shadow-lg border-0 dashboard-card"
            style="background: linear-gradient(135deg, #007bff, #00d4ff); color:white;">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h5 class="card-title fw-bold">Total Barang</h5>
                <h3 class="fw-bolder"><?= $total_barang_card ?></h3>
              </div>
              <i class="bi bi-box-seam fs-1 opacity-75"></i>
            </div>
          </div>
        </a>
      </div>

      <!-- Sedang Dipinjam -->
      <div class="col-md-3">
        <a href="peminjaman.php" class="text-decoration-none">
          <div class="card shadow-lg border-0 dashboard-card"
            style="background: linear-gradient(135deg, #ff8c00, #ffd000); color:white;">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h5 class="card-title fw-bold">Dipinjam</h5>
                <h3 class="fw-bolder"><?= $total_pinjam_card ?></h3>
              </div>
              <i class="bi bi-arrow-left-right fs-1 opacity-75"></i>
            </div>
          </div>
        </a>
      </div>

      <!-- Sudah Dikembalikan -->
      <div class="col-md-3">
        <a href="pengembalian.php" class="text-decoration-none">
          <div class="card shadow-lg border-0 dashboard-card"
            style="background: linear-gradient(135deg, #28a745, #7dd56f); color:white;">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h5 class="card-title fw-bold">Dikembalikan</h5>
                <h3 class="fw-bolder"><?= $total_kembali_card ?></h3>
              </div>
              <i class="bi bi-check-circle fs-1 opacity-75"></i>
            </div>
          </div>
        </a>
      </div>

      <!-- Distribusi -->
      <div class="col-md-3">
        <a href="distribusi.php" class="text-decoration-none">
          <div class="card shadow-lg border-0 dashboard-card"
            style="background: linear-gradient(135deg, #9d00ff, #ff00c8); color:white;">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h5 class="card-title fw-bold">Distribusi</h5>
                <h3 class="fw-bolder"><?= $total_distribusi_card ?></h3>
              </div>
              <i class="bi bi-truck fs-1 opacity-75"></i>
            </div>
          </div>
        </a>
      </div>

      <div class="container mt-5">
        <h4 class="fw-bold mb-4 text-dark">Statistik Bulanan</h4>

        <div class="row g-4">
          <div class="col-md-6">
            <div class="card shadow-sm p-3 rounded-3">
              <h6 class="text-primary fw-semibold mb-3">Total Barang Masuk</h6>
              <canvas id="chartBarang" height="140"></canvas>
            </div>
          </div>

          <div class="col-md-6">
            <div class="card shadow-sm p-3 rounded-3">
              <h6 class="text-warning fw-semibold mb-3">Peminjaman Barang</h6>
              <canvas id="chartPinjam" height="140"></canvas>
            </div>
          </div>

          <div class="col-md-6">
            <div class="card shadow-sm p-3 rounded-3">
              <h6 class="text-success fw-semibold mb-3">Pengembalian Barang</h6>
              <canvas id="chartKembali" height="140"></canvas>
            </div>
          </div>

          <div class="col-md-6">
            <div class="card shadow-sm p-3 rounded-3">
              <h6 class="text-danger  fw-semibold mb-3">Distribusi Barang</h6>
              <canvas id="chartDistribusi" height="140"></canvas>
            </div>
          </div>
        </div>
      </div>






    </div>
    <footer class="footer mt-5">
      <p>© <?= date('Y'); ?> Sistem Inventory Gudang | Internal Use Only</p>
    </footer>

  </div>


  <script>
    function toggleSidebar() {
      document.getElementById("sidebar").classList.toggle("collapsed");
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <script>
    const chartOptions = {
      responsive: true,
      plugins: {
        legend: {
          position: 'top'
        }
      }
    };

    // BARANG
    // BARANG
    new Chart(document.getElementById('chartBarang'), {
      type: 'bar',
      data: {
        labels: <?= json_encode($bulan_barang) ?>,
        datasets: [{
          label: 'Barang Masuk',
          data: <?= json_encode($total_barang) ?>,
          backgroundColor: 'rgba(49, 132, 255, 0.86)'
        }]
      }
    });

    // PEMINJAMAN
    new Chart(document.getElementById('chartPinjam'), {
      type: 'bar',
      data: {
        labels: <?= json_encode($bulan_pinjam) ?>,
        datasets: [{
          label: 'Peminjaman',
          data: <?= json_encode($total_pinjam) ?>,
          backgroundColor: 'rgba(255, 163, 42, 0.95)'
        }]
      }
    });

    // PENGEMBALIAN
    new Chart(document.getElementById('chartKembali'), {
      type: 'bar',
      data: {
        labels: <?= json_encode($bulan_kembali) ?>,
        datasets: [{
          label: 'Pengembalian',
          data: <?= json_encode($total_kembali) ?>,
          backgroundColor: 'rgba(75, 192, 75, 0.89)'
        }]
      }
    });

    // DISTRIBUSI
    new Chart(document.getElementById('chartDistribusi'), {
      type: 'bar',
      data: {
        labels: <?= json_encode($bulan_distribusi) ?>,
        datasets: [{
          label: 'Distribusi Barang',
          data: <?= json_encode($total_distribusi) ?>,
          backgroundColor: 'rgba(210, 8, 255, 0.99)'
        }]
      }
    });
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