<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if(!is_logged()) redirect("../auth/login.php");
if(!isset($_SESSION['tmp_pesan'])) {
    header("Location: cari_jadwal.php");
    exit;
}

$id_jadwal = $_SESSION['tmp_pesan']['id_jadwal'];
$jumlah_penumpang = $_SESSION['tmp_pesan']['jumlah_penumpang'];
$kursi = isset($_POST['kursi']) ? explode(',', $_POST['kursi']) : [];

// Validasi jumlah kursi
if(count($kursi) != $jumlah_penumpang){
    die("Jumlah kursi yang dipilih tidak sesuai dengan jumlah penumpang!");
}

// Ambil data jadwal
$sql = "
    SELECT j.*,
           k.nama AS nama_kereta,
           s1.nama_stasiun AS stasiun_awal,
           s2.nama_stasiun AS stasiun_akhir,
           j.harga
    FROM jadwal j
    JOIN kereta k ON j.id_kereta = k.id_kereta
    JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
    JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
    WHERE j.id_jadwal = $id_jadwal
";
$q = $koneksi->query($sql);
if(!$q){
    die("Query error: " . $koneksi->error);
}
$jadwal = $q->fetch_assoc();

// Hitung total harga
$total = $jadwal['harga'] * $jumlah_penumpang;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Pemesanan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .page-title {
            margin-top: 30px;
            margin-bottom: 20px;
            
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .card-body p {
            margin-bottom: 10px;
            font-size: 1rem;
        }
        .total {
            font-weight: 600;
            font-size: 1.2rem;
            color: #0d6efd;
        }
        .btn-primary, .btn-secondary {
            border-radius: 8px;
            padding: 10px 18px;
        }
    </style>
</head>
<body>
<div class="container">
    <h3 class="page-title">Konfirmasi Pemesanan</h3>

    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 col-sm-12">
            <div class="card mb-4">
                <div class="card-body">
                    <p><strong>Kereta:</strong> <?= htmlspecialchars($jadwal['nama_kereta']) ?></p>
                    <p><strong>Rute:</strong> <?= htmlspecialchars($jadwal['stasiun_awal']) ?> -> <?= htmlspecialchars($jadwal['stasiun_akhir']) ?></p>
                    <p><strong>Tanggal Berangkat:</strong> <?= htmlspecialchars($jadwal['tanggal']) ?> <?= htmlspecialchars($jadwal['jam_berangkat']) ?></p>
                    <p><strong>Jumlah Penumpang:</strong> <?= $jumlah_penumpang ?></p>
                    <p><strong>Kursi Dipilih:</strong> <?= implode(", ", $kursi) ?></p>
                    <p><strong>Harga per Tiket:</strong> Rp <?= number_format($jadwal['harga'], 0, ',', '.') ?></p>
                    <hr>
                    <p class="total">Total Bayar: Rp <?= number_format($total, 0, ',', '.') ?></p>

                    <form method="post" action="simpan_pesan.php" class="mt-3">
                        <?php foreach($kursi as $k): ?>
                            <input type="hidden" name="kursi[]" value="<?= htmlspecialchars($k) ?>">
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between">
                            <a href="pilih_kursi.php" class="btn btn-secondary">Kembali</a>
                            <button type="submit" class="btn btn-primary">Konfirmasi & Simpan</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>