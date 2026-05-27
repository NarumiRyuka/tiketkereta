<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// Proteksi halaman native membaca Session Role Petugas
if (!is_logged() || !isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'petugas') {
    header("Location: ../auth/login.php");
    exit;
}

// ambil id pemesanan dari GET
$id = isset($_GET['id_pemesanan']) ? (int) $_GET['id_pemesanan'] : 0;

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
$res = $stmt->get_result();
$pemesanan = $res->fetch_assoc();

// jika tidak ada data balikkan ke dashboard petugas
if (!$pemesanan) {
    header("Location: petugasdashboard.php");
    exit;
}

$det = $conn->query("SELECT dp.*, pen.nama AS nama_penumpang
                        FROM detail_pemesanan dp
                        JOIN penumpang pen ON dp.id_penumpang = pen.id_penumpang
                        WHERE dp.id_pemesanan = $id");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pemesanan #<?= $pemesanan['id_pemesanan'] ?> - Petugas Workspace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        /* TEMA EMERALD / TEAL (KHAS ROLE PETUGAS) */
        body {
            background-color: #f2f7f5;
            color: #233731;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }

        .title-page {
            font-weight: 800;
            color: #0f766e;
            letter-spacing: -0.5px;
        }

        /* CARD MODEL MODERN */
        .card-custom {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d1e7dd;
            box-shadow: 0 10px 30px rgba(15, 118, 110, 0.02);
            overflow: hidden;
        }
        
        .card-header-teal {
            background-color: #e6f2ed;
            border-bottom: 1px solid #badbcc;
            padding: 16px 24px;
        }

        .info-label {
            font-weight: 600;
            color: #587069;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: block;
            margin-bottom: 2px;
        }

        .info-value {
            font-weight: 600;
            color: #1e2d29;
            font-size: 1.05rem;
            margin-bottom: 15px;
        }

        /* TABEL STYLE */
        .table-custom-detail th {
            background-color: #e6f2ed;
            color: #115e56;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            padding: 14px;
            border-bottom: 2px solid #badbcc;
        }
        .table-custom-detail td {
            padding: 14px;
            vertical-align: middle;
            color: #233731;
        }

        /* BUTTON LAYOUT */
        .btn-teal {
            background-color: #0f766e;
            color: #ffffff;
            font-weight: 600;
            border-radius: 12px;
            border: none;
            transition: all 0.2s;
        }
        .btn-teal:hover {
            background-color: #115e56;
            color: #ffffff;
            box-shadow: 0 4px 15px rgba(15, 118, 110, 0.2);
        }
        .btn-secondary-custom {
            background-color: #e2e8f0;
            color: #475569;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            text-decoration: none;
        }
        .btn-secondary-custom:hover {
            background-color: #cbd5e1;
            color: #334155;
        }

        /* BADGE FORMAT */
        .badge-custom {
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
        }
        
        /* DEKORASI RUTE */
        .rute-badge {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>

<div class="container py-5">
    
    <div class="text-center mb-5">
        <h2 class="title-page mb-2"><i class="bi bi-ticket-detailed me-2"></i>Lembar Dokumen Pemesanan</h2>
        <p class="text-muted small">Periksa informasi rute perjalanan dan manifest data penumpang berikut.</p>
    </div>

    <div class="card card-custom mb-5">
        <div class="card-header card-header-teal d-flex justify-content-between align-items-center">
            <span class="fw-bold text-teal"><i class="bi bi-info-circle-fill me-2"></i>Resume Utama Log Transaksi</span>
            <span class="badge bg-dark rounded-pill px-3 py-2">ID: #<?= $pemesanan['id_pemesanan'] ?></span>
        </div>
        <div class="card-body p-4 p-md-5">
            <div class="row">
                <div class="col-md-6 border-end border-light-subtle">
                    <div>
                        <span class="info-label">Nama Akun Pemesan</span>
                        <div class="info-value"><i class="bi bi-person-fill text-muted me-2"></i><?= htmlspecialchars($pemesanan['nama_user']) ?></div>
                    </div>
                    <div>
                        <span class="info-label">Nama Armada Kereta</span>
                        <div class="info-value text-teal"><i class="bi bi-train-front-fill me-2"></i><?= htmlspecialchars($pemesanan['nama_kereta']) ?></div>
                    </div>
                    <div>
                        <span class="info-label">Rute Perjalanan</span>
                        <div class="info-value mt-1">
                            <div class="rute-badge">
                                <span class="text-teal fw-bold"><?= htmlspecialchars($pemesanan['st_awal']) ?></span>
                                <i class="bi bi-arrow-right text-muted"></i>
                                <span class="text-success fw-bold"><?= htmlspecialchars($pemesanan['st_akhir']) ?></span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <span class="info-label">Tanggal Keberangkatan</span>
                        <div class="info-value"><i class="bi bi-calendar3 text-muted me-2"></i><?= date('d M Y', strtotime($pemesanan['tanggal'])) ?></div>
                    </div>
                </div>
                
                <div class="col-md-6 ps-md-4">
                    <div>
                        <span class="info-label">Estimasi Jam Operasional</span>
                        <div class="info-value">
                            <span class="text-primary fw-bold"><?= substr($pemesanan['jam_berangkat'], 0, 5) ?></span>
                            <span class="text-muted mx-1">s/d</span>
                            <span class="text-secondary fw-bold"><?= substr($pemesanan['jam_sampai'], 0, 5) ?></span>
                        </div>
                    </div>
                    <div>
                        <span class="info-label">Kuantitas Boarding</span>
                        <div class="info-value"><i class="bi bi-people-fill text-muted me-2"></i><?= $pemesanan['jumlah_penumpang'] ?> Penumpang (Pax)</div>
                    </div>
                    <div>
                        <span class="info-label">Total Nominal Pembayaran</span>
                        <div class="info-value text-dark fw-bold" style="font-size: 1.2rem;">Rp <?= number_format($pemesanan['total_harga'], 0, ',', '.') ?></div>
                    </div>
                    <div>
                        <span class="info-label">Status Verifikasi Keuangan</span>
                        <div class="info-value">
                            <span class="badge badge-custom <?= $pemesanan['status_pembayaran'] == 'lunas' ? 'bg-success text-white' : 'bg-warning text-dark' ?>">
                                <i class="bi bi-circle-fill me-1" style="font-size: 6px; vertical-align: middle;"></i>
                                <?= strtoupper($pemesanan['status_pembayaran']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-people text-teal" style="font-size: 20px;"></i>
        <h5 class="fw-bold mb-0 text-dark">Manifest Boarding Tiket Penumpang</h5>
    </div>
    
    <div class="card card-custom mb-5">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom-detail table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width: 30%;">Kode Unik Tiket</th>
                            <th style="width: 45%;">Nama Lengkap Penumpang</th>
                            <th style="width: 25%;" class="text-center">Status Cetak Dokumen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($det->num_rows > 0): ?>
                            <?php while($d = $det->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <code class="fw-bold text-dark px-2 py-1 bg-light rounded border" style="font-size: 0.85rem;"><?= htmlspecialchars($d['kode']) ?></code>
                                    </td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($d['nama_penumpang']) ?></td>
                                    <td class="text-center">
                                        <span class="badge badge-custom <?= $d['status_cetak'] == 'sudah cetak' ? 'bg-success text-white' : 'bg-danger text-white' ?>">
                                            <?= strtoupper($d['status_cetak']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">
                                    <i class="bi bi-person-x d-block mb-1" style="font-size: 24px;"></i>
                                    Tidak ada data manifest penumpang untuk pesanan ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-center align-items-center gap-3">
        <a href="petugasdashboard.php" class="btn btn-secondary-custom px-4 py-2.5 d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left-short" style="font-size: 20px;"></i> Kembali ke Dashboard
        </a>
        
        <form action="proses_status.php" method="POST" target="_blank" class="m-0">
            <input type="hidden" name="id_pemesanan" value="<?= $pemesanan['id_pemesanan'] ?>">
            <button type="submit" name="konfirmasi_cetak" class="btn btn-teal px-4 py-2.5 d-inline-flex align-items-center gap-2 shadow-sm">
                <i class="bi bi-printer-fill"></i> Cetak Tiket Fisik
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>