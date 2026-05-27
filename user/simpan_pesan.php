<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// ===== VALIDASI LOGIN =====
if (!isset($_SESSION['user']['id_user'])) {
    session_destroy();
    redirect("../auth/login.php");
}

$id_user = (int)$_SESSION['user']['id_user'];

// ===== VALIDASI SESSION PESAN =====
if (!isset($_SESSION['tmp_pesan'])) {
    redirect("cari_jadwal.php");
}

$id_jadwal = $_SESSION['tmp_pesan']['id_jadwal'];
$jumlah = (int)$_POST['jumlah_penumpang'];

// ===== AMBIL JADWAL =====
$stmt = $conn->prepare("SELECT harga, id_kereta FROM jadwal WHERE id_jadwal=?");
$stmt->bind_param("i", $id_jadwal);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

$harga = $data['harga'];
$id_kereta = $data['id_kereta'];
$total = $harga * $jumlah;

// ===== INSERT PEMESANAN =====
// Pastikan id_user pembeli asli masuk ke tabel pemesanan agar tidak tertukar dengan admin
$stmt = $conn->prepare("
INSERT INTO pemesanan (id_jadwal, jumlah_penumpang, total_harga, status_pembayaran, id_user)
VALUES (?, ?, ?, 'belum lunas', ?)
");

$stmt->bind_param("iiii", $id_jadwal, $jumlah, $total, $id_user);
$stmt->execute();

$id_pemesanan = $stmt->insert_id;

// ===== DETAIL =====
$kursi = explode(",", $_POST['kursi']);

// Ambil data nama pembeli dari session konstan saat dia memesan tiket
$nama_pembeli_asli = $_SESSION['user']['nama']; 

foreach ($kursi as $k) {

    $k = trim($k);

    $cek = $conn->prepare("SELECT id_kursi FROM kursi WHERE nomor_kursi=? AND id_kereta=?");
    $cek->bind_param("si", $k, $id_kereta);
    $cek->execute();

    $r = $cek->get_result()->fetch_assoc();
    if (!$r) continue;

    $id_kursi = $r['id_kursi'];

    // Penumpang disimpan menggunakan variabel nama pembeli asli saat transaksi dibuat
    // Untuk NIK, sementara diisi dummy/ID jika form tidak meminta input NIK KTP
    $nik_dummy = rand(100000, 999999); 
    
    $stmtPen = $conn->prepare("INSERT INTO penumpang (nik, nama) VALUES (?, ?)");
    $stmtPen->bind_param("ss", $nik_dummy, $nama_pembeli_asli);
    $stmtPen->execute();

    $id_penumpang = $stmtPen->insert_id;

    $kode = rand(100000, 999999);

    $stmtDet = $conn->prepare("
    INSERT INTO detail_pemesanan (id_pemesanan, id_penumpang, id_kursi, kode, status_cetak)
    VALUES (?, ?, ?, ?, 'belum cetak')
    ");

    $stmtDet->bind_param("iiii", $id_pemesanan, $id_penumpang, $id_kursi, $kode);
    $stmtDet->execute();

    $conn->query("UPDATE kursi SET status='terisi' WHERE id_kursi=$id_kursi");
}

// ===== BERSIHKAN =====
unset($_SESSION['tmp_pesan']);

// ===== REDIRECT =====
header("Location: cetak_tiket.php?id_pemesanan=$id_pemesanan");
exit;
?>