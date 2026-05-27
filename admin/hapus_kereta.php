<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php"; 

// Cek login & role_admin
if (!is_logged() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
    // 1. Hapus kursi terkait kereta ini (Mengubah $koneksi menjadi $conn)
    $sqlKursi = "DELETE FROM kursi WHERE id_kereta=?";
    $stmtK = $conn->prepare($sqlKursi);
    $stmtK->bind_param("i", $id); 
    $stmtK->execute();
    
    // 2. Hapus gerbong terkait kereta ini (Mengubah $koneksi menjadi $conn)
    $sqlGerbong = "DELETE FROM gerbong WHERE id_kereta=?";
    $stmtG = $conn->prepare($sqlGerbong);
    $stmtG->bind_param("i", $id);
    $stmtG->execute();

    // 3. Terakhir hapus kereta (Mengubah $koneksi menjadi $conn)
    $sqlKereta = "DELETE FROM kereta WHERE id_kereta=?";
    $stmt = $conn->prepare($sqlKereta);
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Redirect kembali ke halaman kereta
header("Location: kereta.php");
exit;
?>