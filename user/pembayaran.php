<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if(!is_logged()) redirect("../auth/login.php");
if(!isset($_GET['id_pemesanan'])) { echo "ID Pesanan hilang"; exit; }
$id_pemesanan = intval($_GET['id_pemesanan']);

// Detail pesanan
$stmt = $koneksi->prepare("
    SELECT p.*, j.tanggal, j.jam_berangkat, k.nama AS nama_kereta,
    s1.nama_stasiun AS stasiun_awal, s2.nama_stasiun AS stasiun_akhir
    FROM pemesanan p
    JOIN jadwal j ON p.id_jadwal = j.id_jadwal
    JOIN kereta k ON j.id_kereta = k.id_kereta
    JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
    JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
    WHERE p.id_pemesanan = ?
");
$stmt->bind_param("i", $id_pemesanan);
$stmt->execute();
$res = $stmt->get_result();
$p = $res->fetch_assoc();

if(!$p){
    die("Data pemesanan tidak ditemukan.");
}

if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['bayar'])) {
    // simulasi pembayaran
    $koneksi->query("UPDATE pemesanan SET status_pembayaran = 'lunas' WHERE id_pemesanan = $id_pemesanan");
    header("Location: cetak_tiket.php?id_pemesanan=$id_pemesanan");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran Pemesanan duluu yaaa....</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                Ringkasan Pemesanan anda...
            </div>
            <div class="card-body bg-white p-4">
                <p><strong>ID Pemesanan:</strong> <?= htmlspecialchars($id_pemesanan) ?></p>
                <p><strong>Kereta:</strong> <?= htmlspecialchars($p['nama_kereta']) ?></p>
                <p><strong>Rute:</strong> <?= htmlspecialchars($p['stasiun_awal']) ?> -> <?= htmlspecialchars($p['stasiun_akhir']) ?></p>
                <p><strong>Tanggal:</strong> <?= htmlspecialchars($p['tanggal']) ?> | <strong>Jam:</strong> <?= htmlspecialchars($p['jam_berangkat']) ?></p>
                <p><strong>Jumlah Penumpang:</strong> <?= htmlspecialchars($p['jumlah_penumpang']) ?></p>
                <p><strong>Total Bayar:</strong> Rp <?= number_format($p['total_harga'],0,',','.') ?></p>
                <p><strong>Status Pembayaran:</strong>
                    <span class="badge bg-<?= $p['status_pembayaran']=='lunas'?'success':'warning text-dark' ?>">
                        <?= htmlspecialchars($p['status_pembayaran']) ?>
                    </span>
                </p>

                <?php if($p['status_pembayaran']!='lunas'): ?>
                <form method="post" class="text-center mt-4">
                    <button type="submit" name="bayar" class="btn btn-success">Bayar (Simulasi)</button>
                </form>
                <?php else: ?>
                <div class="text-center mt-4">
                    <a href="cetak_tiket.php?id_pemesanan=<?= $id_pemesanan ?>" class="btn btn-primary">Cetak Tiket</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>