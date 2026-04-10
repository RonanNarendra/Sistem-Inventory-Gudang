<?php
include 'koneksi.php';

$id_peminjaman   = $_POST['id_peminjaman'];
$kondisi_setelah = $_POST['kondisi_setelah'];

// 1. Ambil id_barang dari peminjaman
$q1 = mysqli_query($koneksi, "SELECT id_barang FROM tb_peminjaman WHERE id_peminjaman='$id_peminjaman'");
$data = mysqli_fetch_assoc($q1);
$id_barang = $data['id_barang'];

// 2. Insert ke tabel pengembalian
mysqli_query($koneksi, "
    INSERT INTO tb_pengembalian
    (id_peminjaman, tanggal_kembali, kondisi_setelah)
    VALUES
    ('$id_peminjaman', NOW(), '$kondisi_setelah')
");

// 3. Update status peminjaman
mysqli_query($koneksi, "
    UPDATE tb_peminjaman
    SET status='Selesai'
    WHERE id_peminjaman='$id_peminjaman'
");

// 4. Tambah stok barang
mysqli_query($koneksi, "
    UPDATE tb_barang
    SET stok = stok + 1
    WHERE id_barang='$id_barang'
");

header("Location: peminjaman.php?msg=kembali_sukses");
exit;
