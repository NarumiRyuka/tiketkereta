<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// Hanya admin & petugas yang bisa akses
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
    <title>Laporan Pembelian Tiket - Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    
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
            margin-top: 30px;
        }

        /* PREMIUM CARDS */
        .card-custom {
            border: 1px solid #e1effe;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.03);
            background: #ffffff;
            margin-bottom: 25px;
            overflow: hidden;
            animation: fadeInUp 0.4s ease-out;
        }

        .card-header-custom {
            background-color: #f8fafc;
            border-bottom: 1px solid #e1effe;
            padding: 18px 24px;
        }

        /* INPUTS & SEARCH Form */
        .form-control {
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            padding: 10px 16px;
            background-color: #f8fafc;
        }

        .form-control:focus {
            border-color: #3b82f6;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }

        /* CLEAN TABLE DESIGN */
        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }

        .table thead th {
            background: #f0f7ff;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            padding: 16px 20px;
            border-bottom: 1px solid #e1effe;
        }

        .table tbody td {
            padding: 16px 20px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* BADGES */
        .badge-time {
            background-color: #e0f2fe;
            color: #0369a1;
            padding: 6px 10px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-lunas {
            background-color: #dcfce7;
            color: #15803d;
            padding: 6px 10px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-pending {
            background-color: #fef3c7;
            color: #b45309;
            padding: 6px 10px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
        }

        /* COMPACT ACTION BUTTON */
        .btn-action-detail {
            color: #2563eb;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-action-detail:hover {
            background-color: #3b82f6;
            color: #ffffff;
            border-color: #3b82f6;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #64748b;
        }

        /* PRINT STYLING */
        @media print {
            .no-print, .navbar, .card-custom-search, .btn-action-detail { 
                display: none !important; 
            }
            body { 
                background: #ffffff; 
                padding: 0;
            }
            .card-custom {
                border: none;
                box-shadow: none;
            }
            .table thead th {
                background: #f1f5f9 !important;
                color: #000000 !important;
            }
        }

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
        <span class="navbar-brand fw-bold">📋 Laporan Transaksi</span>
        
        <div class="nav-group no-print">
            <a href="kereta.php" class="btn btn-outline-primary btn-sm">Kereta</a>
            <a href="jadwal.php" class="btn btn-outline-primary btn-sm">Jadwal</a>
            <a href="stasiun.php" class="btn btn-outline-primary btn-sm">Stasiun</a>
            <a href="laporan.php" class="btn btn-primary btn-sm">Laporan</a>
            <a href="laporan_cetak.php?kode=<?= urlencode($kode) ?>" target="_blank" class="btn btn-success btn-sm">🖨️ Cetak</a>
        </div>
    </div>
</nav>

<div class="container">

    <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="page-title mb-1">📊 Laporan Pembelian Tiket</h3>
            <p class="text-muted small mb-0">Data riwayat pesanan dan status pembayaran penumpang</p>
        </div>
    </div>

    <div class="card card-custom card-custom-search no-print">
        <div class="card-body p-3">
            <form method="get" class="row g-2 align-items-center">
                <div class="col-md-4 col-sm-8">
                    <input type="text" name="kode" class="form-control" placeholder="🔍 Masukkan kode tiket..." value="<?= htmlspecialchars($kode) ?>" autocomplete="off">
                </div>
                <div class="col-md-2 col-sm-4">
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold" style="border-radius: 10px;">Cari Data</button>
                </div>
                <?php if($kode !== ''): ?>
                <div class="col-auto">
                    <a href="laporan.php" class="btn btn-secondary py-2" style="border-radius: 10px;">Reset</a>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-header-custom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-dark" style="font-size: 16px;">Log Ringkasan Penjualan</h5>
            <span class="badge bg-primary px-2 py-1.5" style="border-radius:6px;">Total: <?= $res->num_rows ?> Record</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="12%">Kode Tiket</th>
                            <th width="18%">Nama Pemesan</th>
                            <th width="15%">Armada Kereta</th>
                            <th width="12%">Tanggal</th>
                            <th width="13%">Waktu</th>
                            <th width="8%" class="text-center">Penumpang</th>
                            <th width="12%">Total Harga</th>
                            <th width="10%">Status</th>
                            <th width="5%" class="text-center no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($res->num_rows > 0): ?>
                        <?php while($r = $res->fetch_assoc()): ?>
                            <?php
                            $kodeTiket = '-';
                            $qkode = $conn->query("SELECT kode FROM detail_pemesanan WHERE id_pemesanan=".$r['id_pemesanan']." LIMIT 1");
                            if ($qkode && $qkode->num_rows > 0) {
                                $kodeTiket = $qkode->fetch_assoc()['kode'];
                            }
                            ?>
                            <tr>
                                <td><span class="text-primary fw-bold text-uppercase"><?= htmlspecialchars($kodeTiket) ?></span></td>
                                <td><strong class="text-dark"><?= htmlspecialchars($r['nama_user']) ?></strong></td>
                                <td class="fw-medium text-secondary">🚆 <?= htmlspecialchars($r['nama_kereta']) ?></td>
                                <td class="text-secondary small"><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                                <td>
                                    <span class="badge-time">
                                        🕒 <?= date('H:i', strtotime($r['jam_berangkat'])) ?>
                                    </span>
                                </td>
                                <td class="text-center fw-bold text-dark"><?= $r['jumlah_penumpang'] ?></td>
                                <td class="fw-bold text-dark">Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                                <td>
                                    <?php if(strtolower($r['status_pembayaran']) == 'lunas'): ?>
                                        <span class="badge-lunas"><i class="bi bi-check-circle-fill"></i> Lunas</span>
                                    <?php else: ?>
                                        <span class="badge-pending"><i class="bi bi-clock-history"></i> <?= ucfirst($r['status_pembayaran']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center no-print">
                                    <a href="laporan_detail.php?id=<?= $r['id_pemesanan'] ?>" class="btn-action-detail" title="Lihat Detail Transaksi">
                                        <i class="bi bi-eye-fill"></i>
                                    </h2>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">
                                <div class="empty-state">
                                    <span style="font-size: 32px;">🚫</span>
                                    <h5 class="fw-bold mt-2 mb-1 text-dark">Data Transaksi Tidak Ditemukan</h5>
                                    <p class="small text-muted mb-0">Periksa kembali filter pencarian kata kunci kode tiket Anda.</p>
                                </div>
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
</body>
</html>