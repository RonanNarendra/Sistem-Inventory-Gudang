include '../config/koneksi.php';
session_start();

if (!isset($_SESSION['username'])) {
header("Location: ../login.php");
exit();
}

$id_barang = $_POST['id_barang'];
$unit_kerja_tujuan = $_POST['unit_kerja_tujuan'];
$jumlah_distribusi = $_POST['jumlah_distribusi'];
$tanggal_distribusi = date('Y-m-d');
$penanggung_jawab = $_POST['penanggung_jawab'];

// ==== PROSES UPLOAD BUKTI PENGIRIMAN ====
$bukti_pengiriman = "";

if (isset($_FILES['bukti_pengiriman']) && $_FILES['bukti_pengiriman']['error'] == 0) {

$nama_file = time() . "_" . basename($_FILES['bukti_pengiriman']['name']);
$target_dir = __DIR__ . "/uploads/";
$target_file = $target_dir . $nama_file;

move_uploaded_file($_FILES['bukti_pengiriman']['tmp_name'], $target_file);

// Simpan nama file ke database
$bukti_pengiriman = $nama_file;
}

// ==== CEK STOK BARANG ====
$cek = mysqli_fetch_assoc(mysqli_query(
$koneksi,
"SELECT jumlah FROM tb_barang WHERE id_barang='$id_barang'"
));

if ($cek['jumlah'] < $jumlah_distribusi) {
    echo "<script>alert('Stok tidak mencukupi!'); window.location='distribusi.php';</script>" ;
    exit();
    }

    //====KURANGI STOK====mysqli_query($koneksi, "
    UPDATE tb_barang SET jumlah = jumlah - $jumlah_distribusi
    WHERE id_barang='$id_barang'
" );

    //====INSERT KE TABEL DISTRIBUSI====mysqli_query($koneksi, "
    INSERT INTO tb_distribusi 
    (id_barang, unit_kerja_tujuan, jumlah_distribusi, tanggal_distribusi, penanggung_jawab, bukti_pengiriman)
    VALUES (
        '$id_barang', 
        '$unit_kerja_tujuan', 
        '$jumlah_distribusi', 
        '$tanggal_distribusi', 
        '$penanggung_jawab', 
        '$bukti_pengiriman'
    )
" );

    header("Location: distribusi.php");
    exit();