<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged() || (!is_admin() && !is_petugas())) {
    redirect("../auth/login.php");
}

$id = (int) ($_GET['id'] ?? 0);

// 1. Ambil data utama pemesanan (Menggunakan variabel $conn)
$sql = "SELECT p.*, u.nama AS nama_user, j.tanggal, j.jam_berangkat, j.jam_sampai,
               k.nama AS nama_kereta, sa.nama_stasiun AS st_awal, sb.nama_stasiun AS st_akhir
        FROM pemesanan p
        JOIN user u ON p.id_user = u.id_user
        JOIN jadwal j ON p.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun sa ON j.id_stasiun_awal = sa.id_stasiun
        JOIN stasiun sb ON j.id_stasiun_akhir = sb.id_stasiun
        WHERE p.id_pemesanan = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$pemesanan = $stmt->get_result()->fetch_assoc();

// Jika data tidak ditemukan, kembalikan ke halaman laporan
if (!$pemesanan) {
    header("Location: laporan.php");
    exit;
}

// 2. Ambil data detail penumpang (Menggunakan prepared statement agar lebih aman)
$sql_det = "SELECT dp.*, pen.nama AS nama_penumpang
            FROM detail_pemesanan dp
            JOIN penumpang pen ON dp.id_penumpang = pen.id_penumpang
            WHERE dp.id_pemesanan = ?";
$stmt_det = $conn->prepare($sql_det);
$stmt_det->bind_param("i", $id);
$stmt_det->execute();
$det = $stmt_det->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Pemesanan #<?= $id ?> - TiketKereta</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f4f7fc;
            color: #1e293b;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }

        /* CARD STYLE BERWARNA BIRU/PUTIH MODERN */
        .card-custom {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }

        /* HEADER AKSEN BIRU UTAMA */
        .main-header-box {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(2, 132, 199, 0.15);
        }

        /* INFORMASI LABEL */
        .info-group {
            padding: 8px 0;
            border-bottom: 1px dashed #f1f5f9;
        }
        .info-group:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #64748b;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .info-value {
            font-weight: 700;
            color: #0f172a;
            font-size: 1.05rem;
        }

        /* TABEL MODERN */
        .table-custom-blue th {
            background-color: #f0f7ff;
            color: #0369a1;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            padding: 16px;
            border-bottom: 2px solid #bae6fd;
        }
        .table-custom-blue td {
            padding: 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.95rem;
        }
        .table-custom-blue tr:hover {
            background-color: #f8fafc;
        }

        /* BADGE KUSTOM */
        .badge-status-pay {
            font-size: 0.8rem;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 8px;
            display: inline-block;
        }
        .pay-lunas { background-color: #d1e7dd; color: #0f5132; }
        .pay-belum { background-color: #fff3cd; color: #664d03; }

        .badge-print {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
        }
        .print-sudah { background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .print-belum { background-color: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }

        /* DEKORASI RUTE */
        .route-badge {
            background-color: #e0f2fe;
            color: #0369a1;
            padding: 4px 12px;
            border-radius: 30px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
    </style>
</head>
<body>

<div class="container py-5">
    
    <div class="main-header-box mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-20 rounded-3 p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                <i class="bi bi-file-earmark-text-fill text-white fs-3"></i>
            </div>
            <div>
                <h2 class="fw-bold mb-0 text-white">Detail Transaksi Pemesanan</h2>
                <p class="mb-0 text-white text-opacity-75 small">ID Pemesanan: #<?= htmlspecialchars($pemesanan['id_pemesanan']) ?></p>
            </div>
        </div>
        <a href="laporan.php" class="btn btn-light rounded-pill px-4 fw-bold text-primary shadow-sm btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card card-custom mb-4">
        <div class="card-body p-4">
            <div class="row g-4">
                
                <div class="col-md-6">
                    <div class="info-group">
                        <div class="info-label">Nama Pemesan / Akun</div>
                        <div class="info-value text-primary"><i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($pemesanan['nama_user']) ?></div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Armada Kereta</div>
                        <div class="info-value"><i class="bi bi-train-front me-1 text-secondary"></i> <?= htmlspecialchars($pemesanan['nama_kereta']) ?></div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Rute Perjalanan</div>
                        <div class="info-value mt-1">
                            <span class="route-badge"><?= htmlspecialchars($pemesanan['st_awal']) ?></span>
                            <i class="bi bi-arrow-right mx-2 text-muted"></i>
                            <span class="route-badge"><?= htmlspecialchars($pemesanan['st_akhir']) ?></span>
                        </div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Tanggal Keberangkatan</div>
                        <div class="info-value"><i class="bi bi-calendar3 me-1 text-secondary"></i> <?= date('d F Y', strtotime($pemesanan['tanggal'])) ?></div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="info-group">
                        <div class="info-label">Jam Operasional Berangkat & Sampai</div>
                        <div class="info-value"><i class="bi bi-clock me-1 text-secondary"></i> <?= substr($pemesanan['jam_berangkat'], 0, 5) . " - " . substr($pemesanan['jam_sampai'], 0, 5) ?> WIB</div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Kapasitas / Pax</div>
                        <div class="info-value"><span class="badge bg-slate bg-secondary px-2 rounded"><?= $pemesanan['jumlah_penumpang'] ?> Orang</span></div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Total Nominal Tagihan</div>
                        <div class="info-value text-dark fs-4">Rp <?= number_format($pemesanan['total_harga'], 0, ',', '.') ?></div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Status Validasi Pembayaran</div>
                        <div class="info-value mt-1">
                            <?php 
                            $statusPay = strtolower(trim($pemesanan['status_pembayaran'])); 
                            if ($statusPay === 'lunas' || $statusPay === 'sudah bayar' || $statusPay === 'success'): ?>
                                <span class="badge-status-pay pay-lunas"><i class="bi bi-check-circle-fill me-1"></i> LUNAS</span>
                            <?php else: ?>
                                <span class="badge-status-pay pay-belum"><i class="bi bi-exclamation-circle-fill me-1"></i> BELUM LUNAS</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <h4 class="mb-3 fw-bold text-dark d-flex align-items-center gap-2 mt-5">
        <i class="bi bi-people-fill text-primary"></i> Manifest Daftar Penumpang Kereta
    </h4>
    
    <div class="card card-custom">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom-blue align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 250px;">Kode Tiket / Boarding</th>
                            <th>Nama Penumpang Sesuai ID</th>
                            <th class="pe-4 text-center" style="width: 200px;">Status Cetak Tiket</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($det->num_rows > 0): ?>
                            <?php while($d = $det->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4">
                                    <code class="fw-bold text-dark px-3 py-1 bg-light rounded border" style="font-size: 0.9rem; letter-spacing: 0.5px;">
                                        <?= htmlspecialchars($d['kode']) ?>
                                    </code>
                                </td>
                                <td class="fw-semibold text-slate-800"><?= htmlspecialchars($d['nama_penumpang']) ?></td>
                                <td class="pe-4 text-center">
                                    <?php if (strtolower(trim($d['status_cetak'])) === 'sudah cetak'): ?>
                                        <span class="badge-print print-sudah"><i class="bi bi-printer-fill me-1"></i> SUDAH CETAK</span>
                                    <?php else: ?>
                                        <span class="badge-print print-belum"><i class="bi bi-x-circle-fill me-1"></i> BELUM CETAK</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x d-block mb-2 fs-2 text-secondary"></i>
                                    Tidak ada manifes penumpang terdaftar untuk kode manifes ini.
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