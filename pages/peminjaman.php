<?php
include '../config/koneksi.php';
session_start();

// Set page aktif otomatis
$current_page = basename($_SERVER['PHP_SELF']);

// cek login (sesuaikan nama session jika beda)
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// helper: ambil nama kolom stok di tb_barang (stok / jumlah / qty / jumlah_barang)
function detect_stock_column($koneksi)
{
    $candidates = ['stok', 'jumlah', 'jumlah_barang', 'qty'];
    foreach ($candidates as $col) {
        $q = mysqli_query($koneksi, "SHOW COLUMNS FROM tb_barang LIKE '$col'");
        if ($q && mysqli_num_rows($q) > 0) return $col;
    }
    // fallback
    return 'jumlah';
}
$stock_col = detect_stock_column($koneksi);

// ambil data dropdown barang (untuk form tambah)
$barang_q = mysqli_query(
    $koneksi,
    "SELECT id_barang, nama_barang, merk, $stock_col, jumlah 
     FROM tb_barang 
     ORDER BY nama_barang ASC"
);


// ------------------ TAMBAH PEMINJAMAN ------------------
if (isset($_POST['tambah'])) {
    $id_barang = mysqli_real_escape_string($koneksi, $_POST['id_barang']);
    $unit_kerja = mysqli_real_escape_string($koneksi, $_POST['unit_kerja']);
    $jumlah_pinjam = (int) $_POST['jumlah_pinjam'];
    $tanggal_pinjam = mysqli_real_escape_string($koneksi, $_POST['tanggal_pinjam']);
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    $status = 'Dipinjam';


    mysqli_begin_transaction($koneksi);
    $r = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT $stock_col FROM tb_barang WHERE id_barang='$id_barang' FOR UPDATE"));
    $stok_sekarang = (int) ($r[$stock_col] ?? 0);
    if ($jumlah_pinjam <= 0) {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Jumlah peminjaman harus lebih dari 0.";
        header("Location: peminjaman.php");
        exit();
    }
    if ($stok_sekarang < $jumlah_pinjam) {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Stok tidak mencukupi. Stok saat ini: $stok_sekarang";
        header("Location: peminjaman.php");
        exit();
    }
    $ins = "INSERT INTO tb_peminjaman (id_barang, unit_kerja, jumlah_pinjam, tanggal_pinjam, status, keterangan)
            VALUES ('$id_barang', '$unit_kerja', '$jumlah_pinjam', '$tanggal_pinjam', '$status', '$keterangan')";
    $ok1 = mysqli_query($koneksi, $ins);
    $upd = "UPDATE tb_barang SET $stock_col = $stock_col - $jumlah_pinjam WHERE id_barang='$id_barang'";
    $ok2 = mysqli_query($koneksi, $upd);
    if ($ok1 && $ok2) {
        mysqli_commit($koneksi);
        $_SESSION['msg_ok'] = "Peminjaman tersimpan.";
    } else {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Gagal menyimpan peminjaman.";
    }
    header("Location: peminjaman.php");
    exit();
}

// ------------------ PROSES KEMBALIKAN via GET ------------------
if (isset($_GET['kembalikan'])) {

    $id_peminjaman = (int) $_GET['kembalikan'];

    mysqli_begin_transaction($koneksi);

    // Ambil data peminjaman
    $p = mysqli_fetch_assoc(mysqli_query($koneksi, "
        SELECT id_barang, jumlah_pinjam, status 
        FROM tb_peminjaman 
        WHERE id_peminjaman='$id_peminjaman' 
        FOR UPDATE
    "));

    if (!$p) {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Data peminjaman tidak ditemukan.";
        header("Location: peminjaman.php");
        exit();
    }

    if ($p['status'] == 'Dikembalikan') {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Barang sudah dikembalikan sebelumnya.";
        header("Location: peminjaman.php");
        exit();
    }

    $id_barang = $p['id_barang'];
    $jumlah_pinjam = (int) $p['jumlah_pinjam'];
    $tgl = date('Y-m-d');

    // 1) Update tb_peminjaman
    $u1 = mysqli_query($koneksi, "
        UPDATE tb_peminjaman 
        SET status='Dikembalikan', tanggal_kembali='$tgl'
        WHERE id_peminjaman='$id_peminjaman'
    ");

    // 2) Tambah stok kembali
    $u2 = mysqli_query($koneksi, "
        UPDATE tb_barang 
        SET $stock_col = $stock_col + $jumlah_pinjam 
        WHERE id_barang='$id_barang'
    ");

    // 3) INSERT ke tb_pengembalian (WAJIB!)
    $u3 = mysqli_query($koneksi, "
        INSERT INTO tb_pengembalian (id_peminjaman, tanggal_kembali, kondisi_setelah, keterangan)
        VALUES ('$id_peminjaman', '$tgl', '-', '-')
    ");

    if ($u1 && $u2 && $u3) {
        mysqli_commit($koneksi);
        $_SESSION['msg_ok'] = "Barang berhasil dikembalikan.";
    } else {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Gagal memproses pengembalian.";
    }

    header("Location: peminjaman.php");
    exit();
}


// ------------------ HAPUS PEMINJAMAN ------------------
if (isset($_GET['hapus'])) {

    $id_peminjaman = (int) $_GET['hapus'];
    mysqli_begin_transaction($koneksi);
    $p = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_barang, jumlah_pinjam, status FROM tb_peminjaman WHERE id_peminjaman='$id_peminjaman' FOR UPDATE"));
    if (!$p) {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Data tidak ditemukan.";
        header("Location: peminjaman.php");
        exit();
    }
    if ($p['status'] == 'Dipinjam') {
        $ret = mysqli_query($koneksi, "UPDATE tb_barang SET $stock_col = $stock_col + {$p['jumlah_pinjam']} WHERE id_barang='{$p['id_barang']}'");
        if (!$ret) {
            mysqli_rollback($koneksi);
            $_SESSION['msg_error'] = "Gagal mengembalikan stok saat hapus.";
            header("Location: peminjaman.php");
            exit();
        }
    }
    $d = mysqli_query($koneksi, "DELETE FROM tb_peminjaman WHERE id_peminjaman='$id_peminjaman'");
    if ($d) {
        mysqli_commit($koneksi);
        $_SESSION['msg_ok'] = "Data peminjaman dihapus.";
    } else {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Gagal menghapus data.";
    }
    header("Location: peminjaman.php");
    exit();
}

// ------------------ MODE EDIT DI HALAMAN SAMA ------------------
$edit_mode = false;
$edit_row = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $q = mysqli_query($koneksi, "SELECT p.*, b.$stock_col AS stok_barang, b.nama_barang FROM tb_peminjaman p JOIN tb_barang b ON p.id_barang=b.id_barang WHERE p.id_peminjaman='$edit_id'");
    $edit_row = mysqli_fetch_assoc($q);
    if ($edit_row) $edit_mode = true;
}

// proses update jika form edit disubmit
if (isset($_POST['update'])) {

    $id_peminjaman = (int) $_POST['id_peminjaman'];
    $jumlah_baru = (int) $_POST['jumlah_pinjam'];
    $tanggal_pinjam = mysqli_real_escape_string($koneksi, $_POST['tanggal_pinjam']);
    $unit_kerja = mysqli_real_escape_string($koneksi, $_POST['unit_kerja']);
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    mysqli_begin_transaction($koneksi);
    $old = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_barang, jumlah_pinjam FROM tb_peminjaman WHERE id_peminjaman='$id_peminjaman' FOR UPDATE"));
    if (!$old) {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Data peminjaman tidak ditemukan.";
        header("Location: peminjaman.php");
        exit();
    }
    $id_barang = $old['id_barang'];
    $jumlah_lama = (int) $old['jumlah_pinjam'];
    $b = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT $stock_col FROM tb_barang WHERE id_barang='$id_barang' FOR UPDATE"));
    $stok_saat_ini = (int) ($b[$stock_col] ?? 0);
    $stok_temp = $stok_saat_ini + $jumlah_lama;
    $stok_final = $stok_temp - $jumlah_baru;
    if ($stok_final < 0) {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Stok tidak cukup untuk perubahan jumlah. Stok tersedia (sebelum perubahan): $stok_saat_ini";
        header("Location: peminjaman.php?edit=$id_peminjaman");
        exit();
    }
    $u1 = mysqli_query($koneksi, "UPDATE tb_barang SET $stock_col = $stok_final WHERE id_barang='$id_barang'");
    $u2 = mysqli_query($koneksi, "UPDATE tb_peminjaman SET jumlah_pinjam='$jumlah_baru', tanggal_pinjam='$tanggal_pinjam', unit_kerja='$unit_kerja', keterangan='$keterangan' WHERE id_peminjaman='$id_peminjaman'");
    if ($u1 && $u2) {
        mysqli_commit($koneksi);
        $_SESSION['msg_ok'] = "Data peminjaman berhasil diupdate.";
    } else {
        mysqli_rollback($koneksi);
        $_SESSION['msg_error'] = "Gagal update data peminjaman.";
    }
    header("Location: peminjaman.php");
    exit();
}

// ambil data peminjaman untuk tampilan tabel
$peminjaman = mysqli_query($koneksi, "SELECT p.*, b.nama_barang FROM tb_peminjaman p LEFT JOIN tb_barang b ON p.id_barang=b.id_barang ORDER BY p.id_peminjaman DESC");

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Data Peminjaman</title>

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

        .table tbody td {
            text-align: center;
            vertical-align: middle;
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

    <div class="main-content">
        <div class="d-flex justify-content-between mb-3">
            <h3>Data Peminjaman</h3>
            <div>
                <?php if (!empty($_SESSION['msg_ok'])) {
                    echo '<div class="alert alert-success">' . $_SESSION['msg_ok'] . '</div>';
                    unset($_SESSION['msg_ok']);
                } ?>
                <?php if (!empty($_SESSION['msg_error'])) {
                    echo '<div class="alert alert-danger">' . $_SESSION['msg_error'] . '</div>';
                    unset($_SESSION['msg_error']);
                } ?>
            </div>
            <div>
                <span class="me-3 fw-semibold">👋 Halo, <?= ucfirst($_SESSION['username']); ?></span>
                <a href="#" onclick="return confirmLogout();" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <?php if ($edit_mode && $edit_row): ?>
            <div class="card mb-3">
                <div class="card-header">Edit Peminjaman</div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="id_peminjaman" value="<?= $edit_row['id_peminjaman'] ?>">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label">Barang</label>
                                <input class="form-control" value="<?= htmlspecialchars($edit_row['nama_barang']) ?>" disabled>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Unit Kerja</label>
                                <input name="unit_kerja" class="form-control" value="<?= htmlspecialchars($edit_row['unit_kerja']) ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Jumlah (dipinjam)</label>
                                <input type="number" name="jumlah_pinjam" class="form-control" min="1" value="<?= htmlspecialchars($edit_row['jumlah_pinjam']) ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Tanggal Pinjam</label>
                                <input type="date" name="tanggal_pinjam" class="form-control" value="<?= htmlspecialchars($edit_row['tanggal_pinjam']) ?>">
                            </div>
                            <div class="col-12 mt-2">
                                <label class="form-label">Keterangan</label>
                                <input name="keterangan" class="form-control" value="<?= htmlspecialchars($edit_row['keterangan']) ?>">
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="peminjaman.php" class="btn btn-secondary">Batal</a>
                            <button type="submit" name="update" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card mb-3">
                <div class="card-header">Tambah Peminjaman</div>
                <div class="card-body">
                    <form method="post">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label">Nama Barang</label>
                                <select name="id_barang" class="form-select" required>
                                    <option value="">-- Pilih Barang --</option>
                                    <?php
                                    mysqli_data_seek($barang_q, 0);
                                    while ($b = mysqli_fetch_assoc($barang_q)) {
                                        echo '<option value="' . $b['id_barang'] . '">' .
                                            $b['nama_barang'] . ' - ' . $b['merk'] . ' (Stok: ' . $b['jumlah'] . ')</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Unit Kerja</label>
                                <input name="unit_kerja" class="form-control" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Jumlah Dipinjam</label>
                                <input type="number" name="jumlah_pinjam" class="form-control" min="1" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Pinjam</label>
                                <input type="date" name="tanggal_pinjam" class="form-control" required>
                            </div>
                            <div class="col-12 mt-2">
                                <label class="form-label">Keterangan</label>
                                <input name="keterangan" class="form-control">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" name="tambah" class="btn btn-success">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">Daftar Peminjaman</div>
            <div class="card-body table-responsive">
                <table class="table table-striped table-bordered align-middle">
                    <thead class="table-light text-center">
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Unit Kerja</th>
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1;
                        while ($r = mysqli_fetch_assoc($peminjaman)): ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td><?= htmlspecialchars($r['nama_barang']); ?></td>
                                <td><?= htmlspecialchars($r['unit_kerja']); ?></td>
                                <td class="text-center"><?= htmlspecialchars($r['jumlah_pinjam']); ?></td>
                                <td class="text-center">
                                    <?= ($r['tanggal_pinjam'] == "" || $r['tanggal_pinjam'] == "0000-00-00") ? '-' : date('d-m-Y', strtotime($r['tanggal_pinjam'])); ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($r['status'] == 'Dipinjam'): ?>
                                        <span class="badge bg-warning text-dark">Dipinjam</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($r['keterangan']); ?></td>
                                <td class="text-center">
                                    <a href="peminjaman.php?edit=<?= $r['id_peminjaman']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <a href="peminjaman.php?hapus=<?= $r['id_peminjaman']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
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