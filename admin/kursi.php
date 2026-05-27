<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit;
}

// Pastikan ada id_kereta
if (!isset($_GET['id_kereta'])) { 
    echo "Pilih kereta terlebih dahulu"; 
    exit; 
}
$id_kereta = intval($_GET['id_kereta']);

// Ambil nama kereta
$qKereta = $conn->query("SELECT nama, jumlah_gerbong FROM kereta WHERE id_kereta = $id_kereta");
$namaKereta = "";
$jumlahGerbongAktif = 0;
if ($qKereta && $qKereta->num_rows > 0) {
    $rowKereta = $qKereta->fetch_assoc();
    $namaKereta = $rowKereta['nama'];
    $jumlahGerbongAktif = $rowKereta['jumlah_gerbong'];
}

// Ambil daftar gerbong kereta ini
$gerbongRes = $conn->query("SELECT * FROM gerbong WHERE id_kereta = $id_kereta ORDER BY id_gerbong");

// Ambil id_gerbong yang dipilih (kalau ada)
$idGerbongSelected = isset($_GET['id_gerbong']) ? intval($_GET['id_gerbong']) : 0;

// ====== PROSES GENERATE KURSI ======
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate'])) {
    $idGerbong = intval($_POST['id_gerbong']);
    $jumlah = intval($_POST['jumlah_kursi']);

    // 1. Hapus kursi lama untuk gerbong ini (Sesuai query asli kamu)
    $conn->query("DELETE FROM kursi WHERE id_kereta = $id_kereta AND id_gerbong = $idGerbong");

    // 2. Ambil kode nama gerbong untuk prefix (misal: A, B, C)
    $qKodeG = $conn->query("SELECT kode_gerbong FROM gerbong WHERE id_gerbong = $idGerbong");
    $kodeGerbongTxt = "K"; // Default backup jika tidak ketemu
    if ($qKodeG && $qKodeG->num_rows > 0) {
        $kodeGerbongTxt = $qKodeG->fetch_assoc()['kode_gerbong'];
    }

    // 3. Tambah kursi baru menggunakan looping
    for ($i = 1; $i <= $jumlah; $i++) { 
        // Mengubah format penamaan agar lebih informatif, contoh: A-001, A-002
        $nomor = $kodeGerbongTxt . "-" . str_pad($i, 3, "0", STR_PAD_LEFT);
        $sql = "INSERT INTO kursi (id_kereta, id_gerbong, nomor_kursi, status) VALUES (?, ?, ?, 'kosong')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $id_kereta, $idGerbong, $nomor);
        $stmt->execute();
    }

    // 4. Update jumlah kursi di tabel gerbong agar sinkron
    $conn->query("UPDATE gerbong SET jumlah_kursi = $jumlah WHERE id_gerbong = $idGerbong");

    header("Location: kursi.php?id_kereta=$id_kereta&id_gerbong=$idGerbong");
    exit;
}

// Ambil data kursi untuk ditampilkan ke denah layout
$res = null;
if ($idGerbongSelected > 0) {
    $res = $conn->query("SELECT * FROM kursi WHERE id_kereta = $id_kereta AND id_gerbong = $idGerbongSelected ORDER BY id_kursi");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Kursi Kereta - Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f7fc;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
        }

        /* PREMIUM NAVBAR */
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

        /* MODERN CARDS */
        .card-custom {
            border: 1px solid #e1effe;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.03);
            background: #ffffff;
            margin-bottom: 25px;
            overflow: hidden;
        }

        .card-header-custom {
            background-color: #f8fafc;
            border-bottom: 1px solid #e1effe;
            padding: 18px 24px;
        }

        .form-select, .form-control {
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            padding: 10px 16px;
            background-color: #f8fafc;
        }

        .form-select:focus, .form-control:focus {
            border-color: #3b82f6;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }

        /* DENAH GRID SYSTEM (Responsive Layout Map) */
        .seat-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(105px, 105px));
            gap: 14px;
            padding: 24px;
            background: #f8fafc;
            border-radius: 14px;
            border: 1px dashed #cbd5e1;
            justify-content: center;
        }

        /* STYLING KOTAK KURSI */
        .seat-box {
            background: #ffffff;
            border: 2px solid #0d6efd;
            color: #0d6efd;
            border-radius: 10px;
            padding: 12px 6px;
            text-align: center;
            font-weight: 700;
            font-size: 13px;
            box-shadow: 0 4px 6px rgba(13, 110, 253, 0.04);
            transition: all 0.2s ease;
        }

        .seat-box i {
            display: block;
            font-size: 22px;
            margin-bottom: 4px;
        }

        /* Warna Jika Kursi Sudah Dipesan/Terisi */
        .seat-box.occupied {
            border-color: #ef4444;
            color: #ef4444;
            background: #fef2f2;
        }

        /* Informasi kelanjutan Auto_increment ID Database di bagian bawah */
        .seat-id-badge {
            font-size: 10px;
            color: #64748b;
            font-weight: normal;
            display: block;
            margin-top: 4px;
            border-top: 1px solid #e2e8f0;
            padding-top: 2px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container">
        <span class="navbar-brand fw-bold">🚂 Dashboard Admin</span>
        <div class="ms-auto">
            <a href="kereta.php" class="btn btn-outline-secondary btn-sm fw-semibold" style="border-radius: 8px;">
                <i class="bi bi-arrow-left"></i> Kembali ke Kereta
            </a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <div class="mb-4">
        <h3 class="fw-bold text-dark mb-1">💺 Konfigurasi Denah Kursi</h3>
        <p class="text-muted mb-0">Unit Armada: <strong class="text-primary"><?= htmlspecialchars($namaKereta) ?></strong> (<?= $jumlahGerbongAktif ?> Gerbong Terdaftar)</p>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card card-custom">
                <div class="card-header-custom">
                    <h5 class="mb-0 fw-bold text-dark" style="font-size: 15px;">1. Pilih Kompartemen Gerbong</h5>
                </div>
                <div class="card-body p-4">
                    <form method="get" action="kursi.php" class="mb-3">
                        <input type="hidden" name="id_kereta" value="<?= $id_kereta ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Pilih Posisi Gerbong</label>
                            <select name="id_gerbong" class="form-select" onchange="this.form.submit()" required>
                                <option value="">-- Pilih Gerbong --</option>
                                <?php 
                                $gerbongRes->data_seek(0);
                                while($g = $gerbongRes->fetch_assoc()): ?>
                                    <option value="<?= $g['id_gerbong'] ?>" <?= ($idGerbongSelected == $g['id_gerbong']) ? 'selected' : '' ?>>
                                        Gerbong <?= htmlspecialchars($g['kode_gerbong']) ?> (<?= $g['jumlah_kursi'] ?> Kursi)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </form>

                    <?php if ($idGerbongSelected > 0): ?>
                        <hr class="text-muted my-4">
                        <form method="post">
                            <input type="hidden" name="id_gerbong" value="<?= $idGerbongSelected ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted">Set Total Kursi Gerbong Ini</label>
                                <input name="jumlah_kursi" type="number" class="form-control" min="1" max="120" placeholder="Masukkan angka total kursi, ex: 20" required>
                                <small class="text-danger small mt-2 d-block" style="font-size: 11px; line-height: 14px;">
                                    *Peringatan: Mengisi ulang form ini akan mengatur ulang cetakan data kursi lama pada kompartemen terpilih.
                                </small>
                            </div>
                            <button type="submit" name="generate" class="btn btn-primary w-100 py-2 fw-bold" style="border-radius: 10px;">
                                <i class="bi bi-lightning-charge-fill"></i> Generate Struktur Kursi
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card card-custom">
                <div class="card-header-custom">
                    <h5 class="mb-0 fw-bold text-dark" style="font-size: 15px;">2. Pratinjau Struktur Denah Fisik</h5>
                </div>
                <div class="card-body p-4">
                    <?php if ($idGerbongSelected == 0): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-layout-three-columns" style="font-size: 45px; color: #cbd5e1;"></i>
                            <p class="mt-3 mb-0 small fw-semibold">Silakan tentukan pilihan kompartemen gerbong di bilah menu bagian kiri terlebih dahulu.</p>
                        </div>
                    <?php else: ?>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="badge bg-primary px-3 py-2" style="border-radius: 6px; font-size: 12px;">
                                Terdaftar: <?= ($res) ? $res->num_rows : 0 ?> Kompartemen Kursi
                            </span>
                            <div class="small fw-semibold text-muted" style="font-size: 12px;">
                                <span class="me-3"><i class="bi bi-square-fill text-primary"></i> Kosong (Tersedia)</span>
                                <span><i class="bi bi-square-fill text-danger"></i> Terisi (Penuh)</span>
                            </div>
                        </div>

                        <?php if ($res && $res->num_rows > 0): ?>
                            <div class="seat-container">
                                <?php while($k = $res->fetch_assoc()): 
                                    // Deteksi Kelas Tambahan jika status bukan 'kosong'
                                    $occupiedClass = ($k['status'] !== 'kosong') ? 'occupied' : '';
                                ?>
                                    <div class="seat-box <?= $occupiedClass ?>">
                                        <i class="bi bi-armchair"></i>
                                        <span><?= htmlspecialchars($k['nomor_kursi']) ?></span>
                                        <span class="seat-id-badge">ID: <?= $k['id_kursi'] ?></span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-exclamation-circle text-warning" style="font-size: 40px;"></i>
                                <h6 class="fw-bold mt-3 text-dark">Struktur Kursi Belum Terbentuk</h6>
                                <p class="small mb-0">Gunakan fitur tombol kilat generator di sisi bagian kiri untuk mencetak otomatis denah awal.</p>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>