<?php
// 1. Tetap aktifkan pelaporan error untuk mempermudah debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// 2. Proteksi login (menggunakan fungsi bawaan is_logged)
if (!is_logged()) {
    header("Location: ../auth/login.php");
    exit;
}

// Cek koneksi database
if (!$conn) {
    die("Koneksi database gagal!");
}

// 3. Simpan data ke SESSION jika ada form pencarian yang disubmit (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cari'])) {
    $st_awal  = (int)$_POST['stasiun_awal'];
    $st_akhir = (int)$_POST['stasiun_akhir'];
    $tanggal  = $_POST['tanggal'];

    // Validasi agar stasiun asal & tujuan tidak sama
    if ($st_awal == $st_akhir) {
        $error = "Stasiun awal dan tujuan tidak boleh sama!";
        // Reset session pencarian jika terjadi error validasi
        $_SESSION['search_stasiun_awal']  = '';
        $_SESSION['search_stasiun_akhir'] = '';
        $_SESSION['search_tanggal']       = '';
    } else {
        $_SESSION['search_stasiun_awal']  = $st_awal;
        $_SESSION['search_stasiun_akhir'] = $st_akhir;
        $_SESSION['search_tanggal']       = $tanggal;
    }
}

// 4. Ambil nilai pencarian dari Session (supaya pas klik 'Kembali', data otomatis terisi)
$search_awal  = $_SESSION['search_stasiun_awal'] ?? '';
$search_akhir = $_SESSION['search_stasiun_akhir'] ?? '';
$search_tgl   = $_SESSION['search_tanggal'] ?? '';

// 5. Ambil data stasiun untuk isi dropdown select (menggunakan nama variabel lama kamu: $stasiun)
$stasiun = $conn->query("SELECT * FROM stasiun ORDER BY nama_stasiun ASC");
if (!$stasiun) {
    die("Query stasiun error: " . $conn->error);
}

// Inisialisasi variabel hasil data jadwal (menggunakan nama variabel lama kamu: $res)
$res = null;

// 6. Jalankan query pencarian jika data session tidak kosong
if (!empty($search_awal) && !empty($search_akhir) && !empty($search_tgl)) {
    // Query disesuaikan menggunakan alias kolom lama kamu (sa.nama_stasiun AS st_awal, sb.nama_stasiun AS st_akhir)
    $sql = "SELECT j.*, 
                   k.nama AS nama_kereta, 
                   sa.nama_stasiun AS st_awal, 
                   sb.nama_stasiun AS st_akhir
            FROM jadwal j
            JOIN kereta k ON j.id_kereta = k.id_kereta
            JOIN stasiun sa ON j.id_stasiun_awal = sa.id_stasiun
            JOIN stasiun sb ON j.id_stasiun_akhir = sb.id_stasiun
            WHERE j.id_stasiun_awal = ? 
              AND j.id_stasiun_akhir = ? 
              AND j.tanggal = ?
            ORDER BY j.jam_berangkat ASC";
            
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare error: " . $conn->error);
    }
    
    $stmt->bind_param("iis", $search_awal, $search_akhir, $search_tgl);
    $stmt->execute();
    $res = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Jadwal Kereta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        /* TEMA WARNA USER: PREMIUM VIOLET */
        body {
            background-color: #f6f5fa;
            color: #3c345c;
            font-family: 'Segoe UI', Roboto, sans-serif;
        }

        /* NAVBAR CUSTOM */
        .navbar-user {
            background: #ffffff;
            border-bottom: 2px solid #eadeff;
            box-shadow: 0 4px 20px rgba(102, 16, 242, 0.05);
        }
        .navbar-brand-user {
            font-weight: 800;
            color: #6f42c1 !important;
            letter-spacing: -0.5px;
        }

        /* UTILITY CLASS */
        .text-violet { color: #6f42c1; }
        .bg-violet-light { background-color: #f3ebff; color: #6f42c1; }

        /* FORM BOX */
        .search-container {
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid #eadeff;
            box-shadow: 0 15px 35px rgba(111, 66, 193, 0.05);
        }
        .form-label-custom {
            font-weight: 600;
            font-size: 0.85rem;
            color: #5c527f;
            margin-bottom: 8px;
        }
        .input-group-custom-icon {
            background-color: #fbf9ff;
            border: 1px solid #d1c4e9;
            border-right: none;
            color: #6f42c1;
            border-radius: 12px 0 0 12px;
        }
        .form-control-custom {
            border: 1px solid #d1c4e9;
            padding: 12px 16px;
            border-radius: 0 12px 12px 0 !important;
            background-color: #ffffff;
            color: #3c345c;
        }
        .form-control-custom:focus {
            border-color: #6f42c1;
            box-shadow: 0 0 0 4px rgba(111, 66, 193, 0.15);
            background-color: #ffffff;
        }

        /* BUTTONS */
        .btn-violet {
            background: #6f42c1;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.2s ease;
        }
        .btn-violet:hover {
            background: #59339e;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(111, 66, 193, 0.25);
            transform: translateY(-1px);
        }

        /* TABLE & CARDS RESULT */
        .results-box {
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid #eadeff;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02);
        }
        .table-custom {
            margin-bottom: 0;
        }
        .table-custom th {
            background-color: #f8f6fc;
            color: #5c527f;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 16px;
            border-bottom: 2px solid #eadeff;
        }
        .table-custom td {
            padding: 18px 16px;
            vertical-align: middle;
            color: #3c345c;
            border-bottom: 1px solid #f1edfa;
        }
        .btn-action-order {
            background-color: #198754;
            color: white;
            font-weight: 600;
            border-radius: 10px;
            padding: 8px 16px;
            transition: all 0.2s;
        }
        .btn-action-order:hover {
            background-color: #146c43;
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.2);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-user py-3 mb-5">
    <div class="container">
        <a class="navbar-brand navbar-brand-custom navbar-brand-user d-flex align-items-center gap-2" href="#">
            <span>🔮</span> TiketKereta
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="d-none d-md-inline-block text-muted small">
                Masuk sebagai: <strong class="text-violet"><?= htmlspecialchars($_SESSION['user']['nama'] ?? 'Pengguna') ?></strong>
            </span>
            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm px-3 rounded-pill fw-bold">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar
            </a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-xl-10">

            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="p-3 bg-violet-light rounded-4 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="bi bi-search" style="font-size: 22px;"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0">Cari Jadwal Kereta Api</h3>
                    <p class="text-muted small mb-0">Tentukan rute terbaik untuk kenyamanan perjalanan berlibur Anda.</p>
                </div>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 p-3 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <div class="search-container p-4 p-md-5 mb-5">
                <form method="POST" action="cari_jadwal.php">
                    <div class="row g-3">
                        
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">📍 Stasiun Awal</label>
                            <select name="stasiun_awal" class="form-select" required>
                                <option value="">-- Pilih Stasiun --</option>
                                <?php 
                                if ($stasiun) {
                                    $stasiun->data_seek(0); // Reset pointer agar nama variabel $stasiun sinkron
                                    while($s = $stasiun->fetch_assoc()): 
                                ?>
                                    <option value="<?= $s['id_stasiun'] ?>" <?= ($s['id_stasiun'] == $search_awal) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['nama_stasiun']) ?>
                                    </option>
                                <?php 
                                    endwhile;
                                } 
                                ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">📍 Stasiun Akhir</label>
                            <select name="stasiun_akhir" class="form-select" required>
                                <option value="">-- Pilih Stasiun --</option>
                                <?php 
                                if ($stasiun) {
                                    $stasiun->data_seek(0); // Reset pointer agar nama variabel $stasiun sinkron
                                    while($s = $stasiun->fetch_assoc()): 
                                ?>
                                    <option value="<?= $s['id_stasiun'] ?>" <?= ($s['id_stasiun'] == $search_akhir) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['nama_stasiun']) ?>
                                    </option>
                                <?php 
                                    endwhile;
                                } 
                                ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">📅 Tanggal Perjalanan</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($search_tgl) ?>" required>
                        </div>

                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" name="cari" class="btn btn-violet px-5">
                            🔍 Temukan Tiket Tersedia
                        </button>
                    </div>
                </form>
            </div>

            <div class="mt-5">

                <?php if ($res !== null): ?>
                    
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-list-stars text-violet" style="font-size: 20px;"></i>
                        <h5 class="fw-bold mb-0">Hasil Jadwal Perjalanan</h5>
                    </div>

                    <?php if ($res->num_rows > 0): ?>
                        <div class="results-box shadow-sm mb-5">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Nama Kereta</th>
                                            <th>Rute Perjalanan</th>
                                            <th class="text-center">Tanggal</th>
                                            <th class="text-center">Waktu Operasional</th>
                                            <th class="text-end">Harga Tiket</th>
                                            <th class="text-center">Opsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($r = $res->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($r['nama_kereta']) ?></div>
                                                <span class="badge bg-violet-light px-2 py-1 rounded-pill style-badge-role" style="font-size: 0.7rem;">Reguler</span>
                                            </td>
                                            <td class="small">
                                                <span class="fw-semibold text-violet"><?= htmlspecialchars($r['st_awal']) ?></span> 
                                                <i class="bi bi-arrow-right mx-1 text-muted"></i> 
                                                <span class="fw-semibold text-success"><?= htmlspecialchars($r['st_akhir']) ?></span>
                                            </td>
                                            <td class="text-center small"><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                                            <td class="text-center small fw-medium">
                                                <span class="text-primary"><i class="bi bi-clock me-1"></i><?= substr($r['jam_berangkat'], 0, 5) ?></span>
                                                <span class="text-muted mx-1">→</span>
                                                <span class="text-secondary"><?= substr($r['jam_sampai'], 0, 5) ?></span>
                                            </td>
                                            <td class="text-end fw-bold text-violet">
                                                Rp <?= number_format($r['harga'], 0, ',', '.') ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="pesan.php?id_jadwal=<?= $r['id_jadwal'] ?>" class="btn btn-action-order btn-sm shadow-sm d-inline-flex align-items-center gap-1">
                                                    <i class="bi bi-cart-plus-fill"></i> Pesan
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning border-0 shadow-sm rounded-4 p-4 text-center mb-5">
                            <i class="bi bi-folder-x text-warning mb-2" style="font-size: 40px; display: block;"></i>
                            <h6 class="fw-bold text-dark">Jadwal Tidak Ditemukan</h6>
                            <p class="text-muted small mb-0">Maaf, tidak ada rute kereta api yang beroperasi pada tanggal dan stasiun tersebut.</p>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="alert alert-info border-0 shadow-sm rounded-4 p-4 text-center mb-5" style="background: #f5f3ff; color: #6d28d9;">
                        <i class="bi bi-info-circle mb-2" style="font-size: 40px; display: block;"></i>
                        <h6 class="fw-bold">Mulai Pencarian Tiket</h6>
                        <p class="small mb-0 opacity-75">Silakan tentukan rute stasiun dan tanggal di atas terlebih dahulu untuk memuat jadwal kereta api aktif.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>