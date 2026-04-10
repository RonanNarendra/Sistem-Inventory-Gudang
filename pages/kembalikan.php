<?php
include '../config/koneksi.php';
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'];

// Ambil data peminjaman
$data = mysqli_fetch_assoc(mysqli_query(
    $koneksi,
    "SELECT * FROM tb_peminjaman WHERE id_peminjaman='$id'"
));

$id_barang     = $data['id_barang'];
$jumlah_pinjam = $data['jumlah_pinjam'];
$tgl_kembali   = date('Y-m-d');

// Update status di tabel peminjaman
mysqli_query($koneksi, "
    UPDATE tb_peminjaman 
    SET status='Dikembalikan', tanggal_kembali='$tgl_kembali'
    WHERE id_peminjaman='$id'
");

// Tambahkan stok kembali ke tb_barang
mysqli_query($koneksi, "
    UPDATE tb_barang 
    SET stok = stok + $jumlah_pinjam
    WHERE id_barang='$id_barang'
");

// Insert ke tabel pengembalian (sesuai struktur tabel kamu)
mysqli_query($koneksi, "
    INSERT INTO tb_pengembalian (id_peminjaman, tanggal_kembali, kondisi_setelah, keterangan)
    VALUES ('$id', '$tgl_kembali', 'Baik', '-')
");

header("Location: ../pages/peminjaman.php");
exit();
