<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// Proteksi halaman login & role petugas
if (!is_logged() || !isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'petugas') {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ===== FITUR 1: UPDATE STATUS PENCETAKAN TIKET (YANG BARU) =====
    if (isset($_POST['konfirmasi_cetak'])) {
        $id_pemesanan = isset($_POST['id_pemesanan']) ? (int)$_POST['id_pemesanan'] : 0;

        if ($id_pemesanan > 0) {
            try {
                // Update status_cetak di tabel detail_pemesanan menjadi 'sudah cetak'
                $sql = "UPDATE detail_pemesanan SET status_cetak = 'sudah cetak' WHERE id_pemesanan = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id_pemesanan);

                if ($stmt->execute()) {
                    // Jika berhasil, arahkan ke halaman cetak milik user agar window.print() terbuka
                    header("Location: ../user/cetak_tiket.php?id_pemesanan=" . $id_pemesanan);
                    exit;
                } else {
                    header("Location: detail_tiket.php?id_pemesanan=" . $id_pemesanan . "&msg=failed");
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                header("Location: detail_tiket.php?id_pemesanan=" . $id_pemesanan . "&msg=failed");
                exit;
            }
        }
    }

    // ===== FITUR 2: UPDATE STATUS VERIFIKASI PEMBAYARAN (YANG LAMA) =====
    $id_pemesanan = isset($_POST['id_pemesanan']) ? (int)$_POST['id_pemesanan'] : 0;
    $status_baru = strtolower(trim($_POST['status_pembayaran'] ?? ''));

    // Hanya izinkan opsi yang pasti didukung oleh database ENUM kamu
    $status_valid = ['belum lunas', 'lunas'];

    if ($id_pemesanan > 0 && in_array($status_baru, $status_valid)) {
        try {
            $sql = "UPDATE pemesanan SET status_pembayaran = ? WHERE id_pemesanan = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $status_baru, $id_pemesanan);

            if ($stmt->execute()) {
                header("Location: petugasdashboard.php?msg=success");
                exit;
            } else {
                header("Location: petugasdashboard.php?msg=failed");
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            header("Location: petugasdashboard.php?msg=failed");
            exit;
        }
    }
}

header("Location: petugasdashboard.php");
exit;
?>