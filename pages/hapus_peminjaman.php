<?php
include '../config/koneksi.php';
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'];

// Ambil data pinjaman
$data = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT * FROM tb_peminjaman WHERE id_peminjaman='$id'"
));

$id_barang     = $data['id_barang'];
$jumlah_pinjam = $data['jumlah_pinjam'];

// Jika status masih dipinjam → stok harus dikembalikan
if ($data['status'] == 'Dipinjam') {
    mysqli_query($koneksi, "
        UPDATE tb_barang SET stok = stok + $jumlah_pinjam
        WHERE id_barang='$id_barang'
    ");
}

// Hapus data
mysqli_query($koneksi, "DELETE FROM tb_peminjaman WHERE id_peminjaman='$id'");

header("Location: peminjaman.php");
exit();
?>
