<?php
session_start();
require_once "../config/koneksi.php";

// Pastikan hanya admin yang bisa mengakses file eksekusi ini
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Cek apakah parameter ID jadwal ada di URL
if (isset($_GET['id'])) {
    $id_jadwal = (int)$_GET['id'];

    // Menggunakan try-catch agar jika gagal karena foreign key (sudah dipesan penumpang) tidak bikin web crash
    try {
        $sql = "DELETE FROM jadwal WHERE id_jadwal = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_jadwal);
        
        if ($stmt->execute()) {
            // Jika berhasil terhapus, kembalikan ke jadwal.php dengan status sukses
            header("Location: jadwal.php?pesan=sukses");
            exit;
        } else {
            header("Location: jadwal.php?pesan=gagal");
            exit;
        }
    } catch (Exception $e) {
        // Menangkap error jika ID jadwal ini sudah terlanjur dibeli/masuk tabel pemesanan
        header("Location: jadwal.php?pesan=gagal");
        exit;
    }
} else {
    // Jika diakses langsung tanpa ID, balikkan ke halaman utama jadwal
    header("Location: jadwal.php");
    exit;
}