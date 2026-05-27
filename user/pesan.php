<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged()) redirect("../auth/login.php");

$id_jadwal = (int)($_GET['id_jadwal'] ?? 0);

if ($id_jadwal === 0) {
    // Jika tidak ada ID jadwal, kembalikan ke halaman cari tiket / dashboard user
    header("Location: index.php");
    exit;
}

$_SESSION['tmp_pesan'] = [
    'id_jadwal' => $id_jadwal,
    'jumlah_penumpang' => 1
];

// Query di-upgrade agar mengambil info nama kereta, stasiun awal, dan akhir untuk detail card
$sql = "SELECT j.*, k.nama AS nama_kereta, 
               s1.nama_stasiun AS stasiun_awal, 
               s2.nama_stasiun AS stasiun_akhir
        FROM jadwal j
        JOIN kereta k ON j.id_kereta = k.id_kereta
        JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
        JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
        WHERE j.id_jadwal = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_jadwal);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

// Jika jadwal tidak ditemukan di database
if (!$data) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pemesanan Tiket</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f7fc;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
        }

        .booking-card {
            background: #ffffff;
            border: none;
            border-top: 6px solid #0d6efd; /* Aksen garis biru tebal di atas */
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.04);
        }

        .ticket-header {
            background-color: #f8fafc;
            border-radius: 12px;
            border: 1px dashed #cbd5e1;
        }

        .route-badge {
            background-color: #e0f2fe;
            color: #0369a1;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 20px;
            display: inline-block;
        }

        .form-control-custom {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1px solid #cbd5e1;
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-control-custom:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
            outline: none;
        }

        .btn-order {
            background: #0d6efd;
            color: #ffffff;
            font-weight: 700;
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            transition: all 0.2s;
            width: 100%;
        }

        .btn-order:hover {
            background: #0b5ed7;
            transform: translateY(-1px);
        }

        .price-tag {
            color: #15803d;
            font-weight: 700;
            font-size: 1.3rem;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-purple shadow-sm mb-5 py-3" style="background: #6366f1;">
    <div class="container">
        <span class="navbar-brand fw-bold text-white">🔮 TiketKereta Hub</span>
        <a href="cari_jadwal.php" class="btn btn-light btn-sm rounded-2 fw-semibold text-indigo" style="color: #4f46e5;">← Kembali ke Cari Jadwal</a>
    </div>
</nav>

<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            
            <h3 class="fw-bold mb-4 text-center text-dark">📋 Konfirmasi Pemesanan</h3>
            
            <div class="card booking-card p-4 p-sm-5">
                
                <div class="ticket-header p-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small fw-semibold">Armada Kereta</span>
                        <span class="badge bg-primary rounded-pill px-3">Eksekutif</span>
                    </div>
                    <h4 class="fw-bold text-dark mb-3">🚆 <?= htmlspecialchars($data['nama_kereta']) ?></h4>
                    
                    <div class="mb-3">
                        <span class="text-muted d-block small fw-semibold mb-1">Rute Perjalanan</span>
                        <div class="route-badge">
                            <?= htmlspecialchars($data['stasiun_awal']) ?> 
                            <span class="mx-1">➔</span> 
                            <?= htmlspecialchars($data['stasiun_akhir']) ?>
                        </div>
                    </div>

                    <div class="row g-2 pt-2 border-top border-light">
                        <div class="col-6">
                            <span class="text-muted d-block small">Tanggal</span>
                            <strong class="text-secondary"><?= date('d M Y', strtotime($data['tanggal'])) ?></strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block small">Jam Berangkat</span>
                            <strong class="text-secondary">🕒 <?= date('H:i', strtotime($data['jam_berangkat'])) ?> WIB</strong>
                        </div>
                    </div>
                </div>

                <form method="POST" action="simpan_pesan.php">
                    <input type="hidden" name="jumlah_penumpang" value="1">
                    
                    <div class="mb-4">
                        <label for="kursi" class="form-label fw-bold text-secondary mb-2">Pilih Nomor Kursi</label>
                        <input type="text" 
                               id="kursi"
                               name="kursi" 
                               class="form-control form-control-custom text-uppercase fw-bold text-center" 
                               placeholder="Contoh: A-001" 
                               required 
                               autocomplete="off">
                        <div class="form-text mt-2 text-muted">
                            *Silakan masukkan nomor gerbong beserta kursi yang Anda inginkan.
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 mb-4 border-top">
                        <div>
                            <span class="text-muted small d-block">Total Pembayaran</span>
                            <span class="price-tag">Rp <?= number_format($data['harga'], 0, ',', '.') ?></span>
                        </div>
                        <div class="text-muted small text-end">
                            1x Pax (Penumpang)
                        </div>
                    </div>

                    <button type="submit" class="btn btn-order shadow-sm">
                        Selesaikan Pemesanan &rarr;
                    </button>
                </form>

            </div>
            
        </div>
    </div>
</div>

</body>
</html>