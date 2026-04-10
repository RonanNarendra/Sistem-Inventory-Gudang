<?php
session_start();
include '../config/koneksi.php';

// pastikan user login
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);
$alert = null;

// --- Ambil list kategori kalau ada tabel tb_kategori ---
$kategori_options = [
    'Barang Elektronik',
    'Peralatan Kerja dan Mesin',
    'Mebeler'
];

$check = mysqli_query($koneksi, "SHOW TABLES LIKE 'tb_kategori'");
if ($check && mysqli_num_rows($check) > 0) {
    $kq = mysqli_query($koneksi, "SELECT nama_kategori FROM tb_kategori ORDER BY nama_kategori ASC");
    $kategori_options = [];
    while ($kr = mysqli_fetch_assoc($kq)) {
        $kategori_options[] = $kr['nama_kategori'];
    }
}

// ----------------------
// HANDLE: TAMBAH BARANG
// ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {

    $nama_barang     = trim($_POST['nama_barang'] ?? '');
    $merk            = trim($_POST['merk'] ?? '');
    $kategori        = trim($_POST['kategori'] ?? '');
    $jumlah          = (int) ($_POST['jumlah'] ?? 0);
    $tanggal_masuk   = trim($_POST['tanggal_masuk'] ?? null);
    $lokasi_disimpan = trim($_POST['lokasi_disimpan'] ?? '');
    $keterangan      = trim($_POST['keterangan'] ?? '');

    // ---- HANDLE UPLOAD FILE ----
    $dokumen_name = null;
    if (!empty($_FILES['dokumen_penerimaan']['name'])) {
        $uploadDir = "uploads/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName   = time() . "_" . basename($_FILES["dokumen_penerimaan"]["name"]);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES["dokumen_penerimaan"]["tmp_name"], $targetFile)) {
            $dokumen_name = $fileName;
        }
    }

    if ($nama_barang === '' || $jumlah <= 0) {
        $alert = ['type' => 'error', 'msg' => 'Nama barang wajib diisi & jumlah minimal 1'];
    } else {
        $stmt = $koneksi->prepare(
            "INSERT INTO tb_barang 
    (nama_barang, merk, kategori, jumlah, dokumen_penerimaan, tanggal_masuk, lokasi_disimpan, pihak_penyedia)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sssissss",
            $nama_barang,
            $merk,
            $kategori,
            $jumlah,
            $dokumen_name,       // FILE yang benar
            $tanggal_masuk,
            $lokasi_disimpan,
            $_POST['pihak_penyedia']   // variabel benar dari form
        );

        if ($stmt->execute()) {
            $alert = ['type' => 'success', 'msg' => 'Barang berhasil ditambahkan'];
        } else {
            $alert = ['type' => 'error', 'msg' => 'Gagal menambah barang: ' . $stmt->error];
        }
        $stmt->close();
    }
}

// ----------------------
// HANDLE: UPDATE BARANG
// ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id_barang       = (int) ($_POST['id_barang'] ?? 0);
    $nama_barang     = trim($_POST['nama_barang'] ?? '');
    $merk            = trim($_POST['merk'] ?? '');
    $kategori        = trim($_POST['kategori'] ?? '');
    $jumlah          = (int) ($_POST['jumlah'] ?? 0);
    $tanggal_masuk   = trim($_POST['tanggal_masuk'] ?? null);
    $lokasi_disimpan = trim($_POST['lokasi_disimpan'] ?? '');
    $pihak_penyedia  = trim($_POST['pihak_penyedia'] ?? '');

    // FILE UPLOAD
    $dokumen_lama = trim($_POST['dokumen_lama'] ?? ''); // hidden input

    if (!empty($_FILES['dokumen_penerimaan']['name'])) {
        $file        = $_FILES['dokumen_penerimaan'];
        $target_dir  = "uploads/";
        $new_name    = time() . "_" . basename($file['name']);
        $target_file = $target_dir . $new_name;

        $ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png'];

        if (!in_array($ext, $allowed_ext)) {
            $alert = ['type' => 'error', 'msg' => 'Format dokumen tidak diizinkan'];
            return;
        }

        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            // Hapus file lama jika ada
            if ($dokumen_lama && file_exists("uploads/" . $dokumen_lama)) {
                unlink("uploads/" . $dokumen_lama);
            }
            $dokumen_baru = $new_name;
        } else {
            $dokumen_baru = $dokumen_lama;
        }
    } else {
        $dokumen_baru = $dokumen_lama;
    }

    if ($id_barang <= 0 || $nama_barang === '' || $jumlah <= 0) {
        $alert = ['type' => 'error', 'msg' => 'Data tidak lengkap untuk update'];
    } else {
        $stmt = $koneksi->prepare("UPDATE tb_barang 
                                   SET nama_barang=?, merk=?, kategori=?, jumlah=?, tanggal_masuk=?, 
                                       lokasi_disimpan=?, pihak_penyedia=?, dokumen_penerimaan=? 
                                   WHERE id_barang=?");

        $stmt->bind_param(
            "sssissssi",
            $nama_barang,
            $merk,
            $kategori,
            $jumlah,
            $tanggal_masuk,
            $lokasi_disimpan,
            $pihak_penyedia,
            $dokumen_baru,
            $id_barang
        );

        if ($stmt->execute()) {
            $alert = ['type' => 'success', 'msg' => 'Perubahan berhasil disimpan'];
        } else {
            $alert = ['type' => 'error', 'msg' => 'Gagal mengupdate: ' . $stmt->error];
        }
        $stmt->close();
    }
}


// ----------------------
// HANDLE: HAPUS BARANG
// ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    $id_barang = (int) ($_POST['id_barang'] ?? 0);
    if ($id_barang <= 0) {
        $alert = ['type' => 'error', 'msg' => 'ID barang tidak valid'];
    } else {
        $stmt = $koneksi->prepare("DELETE FROM tb_barang WHERE id_barang = ?");
        $stmt->bind_param("i", $id_barang);
        if ($stmt->execute()) {
            $alert = ['type' => 'success', 'msg' => 'Data berhasil dihapus'];
        } else {
            $alert = ['type' => 'error', 'msg' => 'Gagal menghapus: ' . $stmt->error];
        }
        $stmt->close();
    }
}

// ambil semua data untuk ditampilkan
$res = mysqli_query($koneksi, "SELECT * FROM tb_barang ORDER BY id_barang DESC");
$rows = [];
while ($r = mysqli_fetch_assoc($res)) {
    $rows[] = $r; // simpan setiap baris supaya nanti bisa render modal di luar tbody
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Data Barang | Inventory Sarpras</title>

    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

    <!-- MAIN -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="m-0">Data Barang</h3>
            <div>
                <span class="me-3">👋 <?= htmlspecialchars(ucfirst($_SESSION['username'])); ?></span>
                <a href="#" onclick="return confirmLogout();" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>

        <div class="mb-3">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-circle"></i> Tambah Barang</button>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>Merk</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                                <th>Tanggal Masuk</th>
                                <th>Lokasi</th>
                                <th>Pihak Penyedia</th>
                                <th>Dokumen Serah Terima</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1;
                            foreach ($rows as $row): ?>
                                <tr>
                                    <td class="text-center"><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($row['nama_barang']); ?></td>
                                    <td><?= htmlspecialchars($row['merk']); ?></td>
                                    <td><?= htmlspecialchars($row['kategori']); ?></td>
                                    <td class="text-center"><?= (int)$row['jumlah']; ?></td>
                                    <td><?= htmlspecialchars($row['tanggal_masuk']); ?></td>
                                    <td><?= htmlspecialchars($row['lokasi_disimpan']); ?></td>
                                    <td><?= htmlspecialchars($row['pihak_penyedia']); ?></td>

                                    <td class="text-center">
                                        <?php if (!empty($row['dokumen_penerimaan'])): ?>
                                            <a href="uploads/<?= $row['dokumen_penerimaan']; ?>"
                                                target="_blank"
                                                class="btn btn-sm btn-success">
                                                <i class="bi bi-file-earmark-arrow-down"></i> Lihat
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Tidak ada</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center">
                                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_barang']; ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $row['id_barang']; ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div> <!-- table-responsive -->
            </div>
        </div>

    </div>

    <!-- ============
         MODAL: EDIT 
         ============
    <?php foreach ($rows as $row): ?>
        <!-- EDIT MODAL -->
    <div class="modal fade" id="editModal<?= $row['id_barang']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="id_barang" value="<?= $row['id_barang']; ?>">

                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">Edit Barang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-2">
                            <label>Nama Barang</label>
                            <input type="text" name="nama_barang" class="form-control"
                                value="<?= $row['nama_barang']; ?>" required>
                        </div>

                        <div class="mb-2">
                            <label>Merk</label>
                            <input type="text" name="merk" class="form-control"
                                value="<?= $row['merk']; ?>" required>
                        </div>

                        <div class="mb-2">
                            <label>Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach ($kategori_options as $opt): ?>
                                    <option value="<?= $opt; ?>" <?= ($row['kategori'] == $opt) ? 'selected' : ''; ?>>
                                        <?= $opt; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label>Jumlah</label>
                            <input type="number" name="jumlah" class="form-control"
                                value="<?= $row['jumlah']; ?>" required>
                        </div>

                        <div class="mb-2">
                            <label>Tanggal Masuk</label>
                            <input type="date" name="tanggal_masuk" class="form-control"
                                value="<?= $row['tanggal_masuk']; ?>" required>
                        </div>

                        <div class="mb-2">
                            <label>Lokasi Disimpan</label>
                            <input type="text" name="lokasi_disimpan" class="form-control"
                                value="<?= $row['lokasi_disimpan']; ?>" required>
                        </div>

                        <div class="mb-2">
                            <label>Pihak Penyedia</label>
                            <textarea name="pihak_penyedia"
                                class="form-control"><?= $row['pihak_penyedia']; ?></textarea>
                        </div>

                        <div class="mb-2">
                            <label>Dokumen Penerimaan</label>
                            <input type="file" name="dokumen_penerimaan" class="form-control">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="submit" name="update" class="btn btn-success">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETE MODAL -->
    <div class="modal fade" id="deleteModal<?= $row['id_barang']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="id_barang" value="<?= (int)$row['id_barang']; ?>">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Hapus Barang</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        Yakin ingin menghapus <strong><?= htmlspecialchars($row['nama_barang']); ?></strong> ?
                    </div>

                    <div class="modal-footer">
                        <button type="submit" name="hapus" class="btn btn-danger">Hapus</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- ============================
         MODAL: TAMBAH (di luar loop)
         ============================ -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- Tambahkan enctype -->
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Tambah Barang</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" name="nama_barang" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Merk</label>
                        <input type="text" name="merk" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach ($kategori_options as $opt): ?>
                                <option value="<?= htmlspecialchars($opt); ?>">
                                    <?= htmlspecialchars($opt); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Jumlah</label>
                        <div class="d-flex">
                            <button type="button" class="btn btn-outline-secondary me-2" onclick="changeQty(-1)">-</button>
                            <input type="number" name="jumlah" class="form-control w-25" value="1" min="1" required>
                            <button type="button" class="btn btn-outline-secondary ms-2" onclick="changeQty(1)">+</button>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Tanggal Masuk</label>
                        <input type="date" name="tanggal_masuk" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Lokasi Disimpan</label>
                        <input type="text" name="lokasi_disimpan" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Pihak Penyedia</label>
                        <textarea name="pihak_penyedia" class="form-control"></textarea>
                    </div>

                    <!-- Input dokumen penerimaan -->
                    <div class="mb-2">
                        <label class="form-label">Dokumen Penerimaan (PDF/JPG)</label>
                        <input type="file" name="dokumen_penerimaan" class="form-control"
                            accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('collapsed');
    }

    function changeQty(delta) {
        const input = document.querySelector('#modalTambah input[name="jumlah"]');
        if (!input) return;
        let v = parseInt(input.value || 0) + delta;
        if (v < 1) v = 1;
        input.value = v;
    }
</script>
<script>
    function confirmLogout() {
        return confirm("Apakah Anda yakin ingin logout?") ?
            window.location.href = "../logout.php" :
            false;
    }
</script>

<?php if ($alert): ?>
    <script>
        Swal.fire({
            icon: <?= json_encode($alert['type']); ?>,
            title: <?= json_encode(($alert['type'] === 'success') ? 'Berhasil' : 'Gagal'); ?>,
            text: <?= json_encode($alert['msg']); ?>
        }).then(() => {
            // reload to clear POST (prevents accidental resubmit)
            window.location = 'barang.php';
        });
    </script>
<?php endif; ?>
</body>

</html>