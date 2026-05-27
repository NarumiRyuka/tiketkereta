<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// Hanya admin & petugas yang bisa akses cetak laporan
if (!is_logged() || (!is_admin() && !is_petugas())) {
    header("Location: ../auth/login.php");
    exit;
}

$kode = isset($_GET['kode']) ? $conn->real_escape_string($_GET['kode']) : '';

$sql = "SELECT p.*, u.nama AS nama_user, j.tanggal, j.jam_berangkat, j.jam_sampai, k.nama AS nama_kereta
        FROM pemesanan p
        JOIN user u ON p.id_user = u.id_user
        JOIN jadwal j ON p.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta";

if ($kode !== '') {
    $sql .= " JOIN detail_pemesanan dp ON p.id_pemesanan = dp.id_pemesanan
              WHERE dp.kode = '$kode'";
}

$sql .= " ORDER BY p.id_pemesanan DESC";
$res = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Transaksi Pembelian Tiket</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #ffffff;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #000000;
            padding: 20px;
        }
        .table thead th {
            background-color: #f1f5f9 !important;
            color: #000000 !important;
            border-bottom: 2px solid #cbd5e1;
            font-size: 12px;
            text-transform: uppercase;
        }
        .print-header {
            border-bottom: 3px double #000000;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="print-header text-center">
        <h2 class="fw-bold mb-1">TIKETKERETA INDONESIA</h2>
        <p class="text-secondary mb-0">Laporan Resmi Transaksi Penjualan dan Pembelian Tiket Kereta Api</p>
        <small class="text-muted">Dicetak pada: <?= date('d M Y H:i:s') ?></small>
    </div>

    <div class="mb-3">
        <h4 class="fw-bold m-0">📊 Log Ringkasan Penjualan</h4>
        <?php if ($kode !== ''): ?>
            <p class="text-muted small">Ditemukan berdasarkan filter kode tiket: "<strong><?= htmlspecialchars($kode) ?></strong>"</p>
        <?php endif; ?>
    </div>

    <table class="table table-bordered table-striped align-middle">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="12%">Kode Tiket</th>
                <th width="20%">Nama Pemesan</th>
                <th width="15%">Armada Kereta</th>
                <th width="13%">Tanggal</th>
                <th width="10%">Waktu</th>
                <th width="8%" class="text-center">Penumpang</th>
                <th width="17%">Total Harga</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($res->num_rows > 0): ?>
            <?php 
            $no = 1; 
            $grand_total = 0;
            while($r = $res->fetch_assoc()): 
                $kodeTiket = '-';
                $qkode = $conn->query("SELECT kode FROM detail_pemesanan WHERE id_pemesanan=".$r['id_pemesanan']." LIMIT 1");
                if ($qkode && $qkode->num_rows > 0) {
                    $kodeTiket = $qkode->fetch_assoc()['kode'];
                }
                $grand_total += $r['total_harga'];
            ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><strong class="text-uppercase"><?= htmlspecialchars($kodeTiket) ?></strong></td>
                    <td><?= htmlspecialchars($r['nama_user']) ?></td>
                    <td>🚆 <?= htmlspecialchars($r['nama_kereta']) ?></td>
                    <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                    <td>🕒 <?= date('H:i', strtotime($r['jam_berangkat'])) ?></td>
                    <td class="text-center"><?= $r['jumlah_penumpang'] ?></td>
                    <td>Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                </tr>
            <?php endwhile; ?>
            <tr class="fw-bold table-light">
                <td colspan="7" class="text-end">Total Pendapatan :</td>
                <td>Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
            </tr>
        <?php else: ?>
            <tr>
                <td colspan="8" class="text-center py-4">Data Transaksi Tidak Ditemukan.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
    
    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary px-4 fw-bold">🖨️ Cetak Dokumen</button>
        <button onclick="window.close()" class="btn btn-secondary px-4">Tutup Halaman</button>
    </div>
</div>

<script>
    window.onload = function() {
        window.print();
    };
</script>

</body>
</html>