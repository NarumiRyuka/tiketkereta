<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// Proteksi halaman langsung membaca Session Role Petugas
if (!is_logged() || !isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'petugas') {
    header("Location: ../auth/login.php");
    exit;
}

// ambil keyword pencarian
$keyword = trim($_GET['keyword'] ?? '');

// query utama data pemesanan
$sql = "SELECT 
            p.id_pemesanan,
            p.jumlah_penumpang,
            p.total_harga,
            p.status_pembayaran,
            u.nama AS nama_user,
            j.tanggal,
            j.jam_berangkat,
            j.jam_sampai,
            k.nama AS nama_kereta
        FROM pemesanan p
        JOIN user u ON p.id_user = u.id_user
        JOIN jadwal j ON p.id_jadwal = j.id_jadwal
        JOIN kereta k ON j.id_kereta = k.id_kereta";

if ($keyword !== '') {
    $sql .= " WHERE EXISTS (
        SELECT 1 FROM detail_pemesanan d
        WHERE d.id_pemesanan = p.id_pemesanan AND d.kode LIKE ?
    )";
}

$sql .= " ORDER BY p.id_pemesanan DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Query error: " . $conn->error);
}

if ($keyword !== '') {
    $like = "%$keyword%";
    $stmt->bind_param("s", $like);
}

$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas - TiketKereta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        /* TEMA EMERALD / TEAL UNTUK ROLE PETUGAS */
        body {
            background-color: #f2f7f5;
            color: #233731;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }

        /* NAVBAR OPERASIONAL */
        .navbar-petugas {
            background-color: #ffffff;
            border-bottom: 2px solid #d1e7dd;
            box-shadow: 0 4px 20px rgba(15, 118, 110, 0.04);
        }
        .navbar-brand-petugas {
            font-weight: 800;
            color: #0f766e !important;
            letter-spacing: -0.5px;
        }

        /* CARD DAN FORM */
        .panel-box {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d1e7dd;
            box-shadow: 0 10px 30px rgba(15, 118, 110, 0.02);
            overflow: hidden;
        }
        .search-input-custom {
            border: 1px solid #a3cfbb;
            padding: 11px 16px;
            border-radius: 12px 0 0 12px;
        }
        .search-input-custom:focus {
            border-color: #0f766e;
            box-shadow: 0 0 0 4px rgba(15, 118, 110, 0.15);
        }
        .btn-search-custom {
            border-radius: 0 12px 12px 0;
            background-color: #0f766e;
            color: #ffffff;
            border: none;
            padding: 0 24px;
            font-weight: 600;
        }
        .btn-search-custom:hover {
            background-color: #115e56;
            color: #ffffff;
        }

        /* MODEL TABEL MODERN */
        .table-custom {
            margin-bottom: 0;
        }
        .table-custom th {
            background-color: #e6f2ed;
            color: #115e56;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 16px;
            border-bottom: 2px solid #badbcc;
        }
        .table-custom td {
            padding: 16px;
            vertical-align: middle;
            border-bottom: 1px solid #edf5f2;
            font-size: 0.9rem;
        }
        .table-custom tr:hover {
            background-color: #f9fbfb;
        }

        /* BADGE STATUS DYNAMIC */
        .badge-status {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-block;
        }
        .status-lunas { background-color: #d1e7dd; color: #0f5132; }
        .status-belum { background-color: #fff3cd; color: #664d03; }
        
        .text-teal { color: #0f766e; }
        .bg-teal-light { background-color: #e6f2ed; color: #0f766e; }

        /* BUTTON AKSI MINI */
        .btn-action-view {
            background-color: #e6f2ed;
            color: #0f766e;
            border: 1px solid #c3e6cb;
        }
        .btn-action-view:hover {
            background-color: #0f766e;
            color: #ffffff;
        }
        .btn-action-manage {
            background-color: #f8fafc;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        .btn-action-manage:hover {
            background-color: #64748b;
            color: #ffffff;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-petugas py-3 mb-5">
    <div class="container">
        <a class="navbar-brand navbar-brand-petugas d-flex align-items-center gap-2" href="petugasdashboard.php">
            <span>🛠️</span> Workspace Petugas
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="d-none d-md-inline-block text-muted small">
                Petugas Aktif: <strong class="text-teal"><?= htmlspecialchars($_SESSION['user']['nama'] ?? 'Staff') ?></strong>
            </span>
            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm px-3 rounded-pill fw-bold">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar
            </a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12">

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'success'): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <strong>Berhasil!</strong> Status pembayaran tiket penumpang telah diperbarui.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'failed'): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm border-0 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <strong>Gagal!</strong> Perubahan ditolak oleh sistem. Pastikan nilai sesuai opsi database.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-teal-light rounded-4 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                        <i class="bi bi-receipt-cutoff" style="font-size: 22px;"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0">Validasi Data Pemesanan Tiket</h4>
                        <p class="text-muted small mb-0">Kelola tiket penumpukan transaksi dan status keberangkatan kereta.</p>
                    </div>
                </div>

                <form method="get" style="min-width: 300px;">
                    <div class="input-group">
                        <input type="text" name="keyword" class="form-control search-input-custom" 
                               placeholder="Masukkan Kode Tiket..." 
                               value="<?= htmlspecialchars($keyword) ?>" autocomplete="off">
                        <button type="submit" class="btn btn-search-custom">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                    <?php if($keyword !== ''): ?>
                        <div class="text-end mt-1">
                            <a href="petugasdashboard.php" class="text-decoration-none small text-danger"><i class="bi bi-x-circle"></i> Bersihkan Filter</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <div class="panel-box shadow-sm mb-5">
                <div class="table-responsive">
                    <table class="table table-custom align-middle">
                        <thead>
                            <tr>
                                <th>Kode Tiket</th>
                                <th>Nama Penumpang</th>
                                <th>Armada Kereta</th>
                                <th class="text-center">Tanggal</th>
                                <th class="text-center">Jam Operasional</th>
                                <th class="text-center">Pax</th>
                                <th class="text-end">Total Pembayaran</th>
                                <th class="text-center">Status Transaksi</th>
                                <th class="text-center" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($res->num_rows > 0): ?>
                            <?php while ($r = $res->fetch_assoc()): ?>

                                <?php
                                $kodeTiket = 'MENCARI...';
                                $stmtKode = $conn->prepare("SELECT kode FROM detail_pemesanan WHERE id_pemesanan=? LIMIT 1");
                                $stmtKode->bind_param("i", $r['id_pemesanan']);
                                $stmtKode->execute();
                                $hasilKode = $stmtKode->get_result();

                                if ($hasilKode->num_rows > 0) {
                                    $kodeTiket = $hasilKode->fetch_assoc()['kode'];
                                }
                                
                                // Bersihkan string status
                                $statusLower = strtolower(trim($r['status_pembayaran']));
                                $statusClass = 'status-belum';
                                $statusTextOutput = 'BELUM LUNAS';
                                
                                // Hanya mendeteksi lunas atau belum lunas
                                if ($statusLower === 'lunas' || $statusLower === 'sudah bayar' || $statusLower === 'success') {
                                    $statusClass = 'status-lunas';
                                    $statusTextOutput = 'LUNAS';
                                }
                                ?>

                                <tr>
                                    <td><code class="fw-bold text-dark px-2 py-1 bg-light rounded border" style="font-size: 0.85rem;"><?= htmlspecialchars($kodeTiket) ?></code></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($r['nama_user']) ?></td>
                                    <td>
                                        <div class="fw-bold text-teal"><i class="bi bi-train-front-fill me-1"></i><?= htmlspecialchars($r['nama_kereta']) ?></div>
                                    </td>
                                    <td class="text-center text-secondary"><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                                    <td class="text-center fw-medium text-dark">
                                        <span><?= substr($r['jam_berangkat'], 0, 5) ?></span>
                                        <span class="text-muted mx-1">-</span>
                                        <span class="text-muted"><?= substr($r['jam_sampai'], 0, 5) ?></span>
                                    </td>
                                    <td class="text-center"><span class="badge bg-secondary rounded-pill"><?= $r['jumlah_penumpang'] ?> Orang</span></td>
                                    <td class="text-end fw-bold text-dark">Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></td>
                                    <td class="text-center">
                                        <span class="badge-status <?= $statusClass ?>">
                                            <i class="bi bi-circle-fill me-1" style="font-size: 6px; vertical-align: middle;"></i>
                                            <?= $statusTextOutput ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="detail_tiket.php?id_pemesanan=<?= $r['id_pemesanan'] ?>" class="btn btn-sm btn-action-view rounded-3" title="Lihat Detail Penumpang">
                                                <i class="bi bi-eye-fill"></i>
                                            </a>
                                            <button type="button" 
                                                    class="btn btn-sm btn-action-manage rounded-3" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#modalStatus<?= $r['id_pemesanan'] ?>" 
                                                    title="Ubah Status Pembayaran">
                                                <i class="bi bi-gear-fill"></i>
                                            </button>
                                        </div>

                                        <div class="modal fade" id="modalStatus<?= $r['id_pemesanan'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4 border-0 shadow">
                                                    <div class="modal-header border-bottom-0 pt-4 px-4">
                                                        <h5 class="modal-title fw-bold text-dark"><i class="bi bi-shield-check text-teal me-2"></i>Verifikasi Pembayaran</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form action="proses_status.php" method="POST">
                                                        <div class="modal-body text-start px-4 pb-4">
                                                            <input type="hidden" name="id_pemesanan" value="<?= $r['id_pemesanan'] ?>">
                                                            
                                                            <div class="bg-light p-3 rounded-3 mb-4 border">
                                                                <div class="small text-muted mb-1">Pemesan Atas Nama:</div>
                                                                <div class="fw-bold text-dark mb-2"><?= htmlspecialchars($r['nama_user']) ?></div>
                                                                <div class="small text-muted mb-1">Total Tagihan:</div>
                                                                <div class="fw-bold text-teal">Rp <?= number_format($r['total_harga'], 0, ',', '.') ?></div>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold text-secondary small text-uppercase">Pilih Status Validasi Baru:</label>
                                                                <select name="status_pembayaran" class="form-select rounded-3 py-2 border-secondary-subtle" required>
                                                                    <option value="belum lunas" <?= ($statusTextOutput === 'BELUM LUNAS') ? 'selected' : '' ?>>❌ BELUM LUNAS</option>
                                                                    <option value="lunas" <?= ($statusTextOutput === 'LUNAS') ? 'selected' : '' ?>>✅ LUNAS (ACC)</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-top-0 px-4 pb-4 pt-0">
                                                            <button type="button" class="btn btn-light rounded-3 fw-semibold px-3" data-bs-dismiss="modal">Tutup</button>
                                                            <button type="submit" class="btn btn-search-custom rounded-3 px-4">Simpan Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-database-exclamation d-block mb-2" style="font-size: 32px;"></i>
                                    Tidak ada riwayat pemesanan tiket yang ditemukan.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>