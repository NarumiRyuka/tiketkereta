<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$sql = "SELECT j.*,
               k.nama AS nama_kereta,
               s1.nama_stasiun AS stasiun_awal,
               s2.nama_stasiun AS stasiun_akhir
        FROM jadwal j
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
        JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
        ORDER BY j.tanggal, j.jam_berangkat";

$jadwal = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Jadwal Kereta - Admin Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f4f7fc;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
        }

        /* MODERN NAVBAR */
        .navbar {
            background: #ffffff !important;
            box-shadow: 0 4px 20px rgba(13, 110, 253, 0.05);
            border-bottom: 1px solid #e1effe;
            padding: 15px 0;
        }

        .navbar-brand {
            color: #0d6efd !important;
            font-size: 22px;
        }

        .nav-group .btn {
            margin-left: 6px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        /* TITLE */
        .page-title {
            color: #1e293b;
            font-weight: 700;
        }

        /* PREMIUM CARDS */
        .card {
            border: 1px solid #e1effe;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.03);
            background: #ffffff;
            overflow: hidden;
            animation: fadeInUp 0.4s ease-out;
        }

        /* SEARCH INPUT */
        .search-control {
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            padding: 10px 16px;
            background-color: #ffffff;
            max-width: 280px;
            transition: all 0.3s;
        }

        .search-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
            outline: none;
        }

        /* CLEAN TABLE DESIGN (Sudah diperbaiki dari versi sebelumnya) */
        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }

        .table thead th {
            background: #f0f7ff !important;
            color: #0369a1;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
            padding: 16px 24px;
            border-bottom: 2px solid #bae6fd;
        }

        .table tbody td {
            padding: 16px 24px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* MODERN BADGES */
        .badge-time {
            background-color: #e0f2fe;
            color: #0369a1;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
        }

        .badge-price {
            background-color: #dcfce7;
            color: #15803d;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
        }

        .text-route {
            font-weight: 500;
            color: #475569;
        }

        .route-arrow {
            color: #3b82f6;
            margin: 0 4px;
        }

        /* ENTRY ANIMATION */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container">
        <span class="navbar-brand fw-bold">🚂 Dashboard Admin</span>
        
        <div class="nav-group">
            <a href="kereta.php" class="btn btn-outline-primary btn-sm">Kereta</a>
            <a href="jadwal.php" class="btn btn-primary btn-sm">Jadwal</a>
            <a href="stasiun.php" class="btn btn-outline-primary btn-sm">Stasiun</a>
            <a href="laporan.php" class="btn btn-outline-primary btn-sm">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">🚪 Keluar</a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <?php if (isset($_GET['pesan'])): ?>
        <?php if ($_GET['pesan'] == 'sukses'): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px;">
                🎉 <strong>Berhasil!</strong> Data jadwal perjalanan telah sukses dihapus.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif ($_GET['pesan'] == 'gagal'): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px;">
                ⚠️ <strong>Gagal!</strong> Tidak dapat menghapus jadwal karena data ini sudah digunakan pada transaksi tiket.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h3 class="page-title mb-0">📅 Manajemen Jadwal Perjalanan</h3>

        <div class="d-flex gap-2 w-sm-100">
            <input type="text" id="search" class="form-control search-control" placeholder="🔍 Cari jadwal...">
            <a href="tambah_jadwal.php" class="btn btn-primary px-4 fw-bold" style="border-radius: 10px;">
                + Tambah Jadwal
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table" id="tbl">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="20%">Armada Kereta</th>
                            <th width="25%">Rute Perjalanan</th>
                            <th width="15%">Waktu Operasional</th>
                            <th width="13%">Tanggal Berangkat</th>
                            <th width="12%">Harga Tiket</th>
                            <th width="10%" class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($jadwal->num_rows > 0): ?>
                            <?php $no=1; while($j=$jadwal->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="text-muted fw-semibold">#<?= $no++ ?></span></td>
                                    <td>
                                        <strong class="text-dark">🚆 <?= htmlspecialchars($j['nama_kereta']) ?></strong>
                                    </td>
                                    <td class="text-route">
                                        <?= htmlspecialchars($j['stasiun_awal']) ?> 
                                        <span class="route-arrow">➔</span> 
                                        <?= htmlspecialchars($j['stasiun_akhir']) ?>
                                    </td>
                                    <td>
                                        <span class="badge-time">
                                            🕒 <?= date('H:i', strtotime($j['jam_berangkat'])) ?>
                                        </span>
                                        <span class="text-muted small mx-1">s/d</span>
                                        <span class="text-muted fw-medium"><?= date('H:i', strtotime($j['jam_sampai'])) ?></span>
                                    </td>
                                    <td class="text-secondary fw-medium">
                                        <?= date('d M Y', strtotime($j['tanggal'])) ?>
                                    </td>
                                    <td>
                                        <span class="badge-price">
                                            Rp <?= number_format($j['harga'],0,',','.') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="hapus_jadwal.php?id=<?= $j['id_jadwal'] ?>" 
                                           class="btn btn-sm btn-outline-danger fw-bold rounded-3 px-3"
                                           onclick="return confirm('Apakah Anda yakin ingin menghapus jadwal kereta <?= htmlspecialchars($j['nama_kereta']) ?> ini?');">
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <span style="font-size: 30px;">🚫</span> <br>
                                    <span class="small mt-2 d-block">Belum ada data jadwal perjalanan kereta.</span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.getElementById("search").addEventListener("keyup", function(){
    let v = this.value.toLowerCase();
    document.querySelectorAll("#tbl tbody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(v) ? "" : "none";
    });
});
</script>

</body>
</html>