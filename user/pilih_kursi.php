<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged()) redirect("../auth/login.php");
if (!isset($_SESSION['tmp_pesan'])) {
    header("Location: cari_jadwal.php");
    exit;
}

$id_jadwal       = $_SESSION['tmp_pesan']['id_jadwal'];
$jumlah_penumpang = $_SESSION['tmp_pesan']['jumlah_penumpang'];

// Data jadwal & kereta
$sql = "
    SELECT j.*,
           k.id_kereta,
           k.nama AS nama_kereta,
           s1.nama_stasiun AS stasiun_awal,
           s2.nama_stasiun AS stasiun_akhir
    FROM jadwal j
    JOIN kereta k ON j.id_kereta = k.id_kereta
    JOIN stasiun s1 ON j.id_stasiun_awal = s1.id_stasiun
    JOIN stasiun s2 ON j.id_stasiun_akhir = s2.id_stasiun
    WHERE j.id_jadwal = $id_jadwal
";
$q = $koneksi->query($sql);
if (!$q) die("Query error: " . $koneksi->error);
$jadwal = $q->fetch_assoc();
$id_kereta = $jadwal['id_kereta'];

// Data kursi
$kursi = [];
$res = $koneksi->query("SELECT * FROM kursi WHERE id_kereta = $id_kereta ORDER BY id_kursi ASC");
while ($r = $res->fetch_assoc()) {
    $kursi[$r['id_kursi']] = $r['nomor_kursi'];
}

// Kursi yang sudah terisi
$booked = [];
$res2 = $koneksi->query("
    SELECT dp.id_kursi
    FROM detail_pemesanan dp
    JOIN pemesanan p ON dp.id_pemesanan = p.id_pemesanan
    WHERE p.id_jadwal = $id_jadwal
");
while ($r2 = $res2->fetch_assoc()) {
    $booked[] = $r2['id_kursi'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Kursi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
        }
        .kursi {
            width: 60px;
            height: 60px;
            margin: 6px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .kursi.available { background: #28a745; color: #fff; cursor: pointer; }
        .kursi.available:hover { transform: scale(1.05); }
        .kursi.booked { background: #6c757d; color: #fff; cursor: not-allowed; }
        .kursi.selected { background: #ffc107; color: #000; }
        .legend-box {
            width: 20px;
            height: 20px;
            display: inline-block;
            border-radius: 4px;
            margin-right: 6px;
        }
    </style>
    <script>
    function pilihKursi(el) {
        if (el.classList.contains('booked')) return;
        el.classList.toggle('selected');

        let selected = document.querySelectorAll('.kursi.selected').length;
        let max = <?= $jumlah_penumpang ?>;
        if (selected > max) {
            alert("Maksimal hanya bisa memilih " + max + " kursi");
            el.classList.remove('selected');
        }
        updateHiddenInput();
    }

    function updateHiddenInput() {
        let kursi = [];
        document.querySelectorAll('.kursi.selected').forEach(k => kursi.push(k.dataset.nomor));
        document.getElementById('kursi_input').value = kursi.join(',');
    }
    </script>
</head>
<body>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h3 class="card-title mb-3 text-primary">
                        Pilih Kursi - <?= htmlspecialchars($jadwal['nama_kereta']) ?>
                    </h3>
                    <p class="mb-1"><strong>Rute:</strong> <?= htmlspecialchars($jadwal['stasiun_awal']) ?> → <?= htmlspecialchars($jadwal['stasiun_akhir']) ?></p>
                    <p class="mb-3"><strong>Jumlah Penumpang:</strong> <?= $jumlah_penumpang ?></p>

                    <!-- Legend -->
                    <div class="mb-3">
                        <span class="legend-box bg-success"></span> Tersedia
                        <span class="legend-box bg-warning ms-3"></span> Dipilih
                        <span class="legend-box bg-secondary ms-3"></span> Terisi
                    </div>

                    <form method="post" action="konfirmasi.php">
                        <div class="d-flex flex-wrap justify-content-center">
                            <?php foreach ($kursi as $id_kursi => $nomor): 
                                $kelas = in_array($id_kursi, $booked) ? "booked" : "available"; ?>
                                <div class="kursi <?= $kelas ?>" 
                                     data-nomor="<?= $nomor ?>"
                                     onclick="pilihKursi(this)">
                                    <?= $nomor ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="kursi" id="kursi_input" required>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="javascript:history.back()" class="btn btn-secondary">Kembali</a>
                            <button class="btn btn-primary">Lanjut Konfirmasi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
