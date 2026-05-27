<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../config/koneksi.php";

// proteksi admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// ambil data kereta
$kereta = $conn->query("SELECT * FROM kereta ORDER BY nama");

// ambil data stasiun
$stasiun = $conn->query("SELECT * FROM stasiun ORDER BY nama_stasiun");

if (!$kereta || !$stasiun) {
    die("Query error: " . $conn->error);
}

// proses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $id_kereta        = (int) $_POST['id_kereta'];
    $id_stasiun_awal  = (int) $_POST['id_stasiun_awal'];
    $id_stasiun_akhir = (int) $_POST['id_stasiun_akhir'];
    $jam_berangkat    = $_POST['jam_berangkat'];
    $jam_sampai       = $_POST['jam_sampai'];
    $harga            = (int) $_POST['harga'];
    $tanggal          = $_POST['tanggal'];

    // validasi sederhana
    if ($id_stasiun_awal == $id_stasiun_akhir) {
        $error = "Stasiun awal dan tujuan tidak boleh sama!";
    } else {

        $sql = "INSERT INTO jadwal 
                (id_kereta, id_stasiun_awal, id_stasiun_akhir, jam_berangkat, jam_sampai, harga, tanggal)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Prepare error: " . $conn->error);
        }

        $stmt->bind_param(
            "iiissis",
            $id_kereta,
            $id_stasiun_awal,
            $id_stasiun_akhir,
            $jam_berangkat,
            $jam_sampai,
            $harga,
            $tanggal
        );

        if ($stmt->execute()) {
            $success = "Jadwal berhasil ditambahkan!";
        } else {
            $error = "Gagal: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Tambah Jadwal Kereta</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

<h3 class="mb-4">Tambah Jadwal Kereta</h3>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if (isset($error)): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post" class="card p-4 shadow-sm">

<!-- KERETA -->
<div class="mb-3">
<label>Kereta</label>
<select name="id_kereta" class="form-select" required>
<option value="">-- Pilih Kereta --</option>
<?php while ($k = $kereta->fetch_assoc()): ?>
<option value="<?= $k['id_kereta'] ?>">
<?= htmlspecialchars($k['nama']) ?>
</option>
<?php endwhile; ?>
</select>
</div>

<!-- STASIUN -->
<div class="row">
<div class="col-md-6 mb-3">
<label>Stasiun Awal</label>
<select name="id_stasiun_awal" class="form-select" required>
<option value="">-- Pilih --</option>
<?php while ($s = $stasiun->fetch_assoc()): ?>
<option value="<?= $s['id_stasiun'] ?>">
<?= htmlspecialchars($s['nama_stasiun']) ?>
</option>
<?php endwhile; ?>
</select>
</div>

<div class="col-md-6 mb-3">
<label>Stasiun Akhir</label>
<select name="id_stasiun_akhir" class="form-select" required>
<option value="">-- Pilih --</option>
<?php
$stasiun->data_seek(0); // reset
while ($s = $stasiun->fetch_assoc()):
?>
<option value="<?= $s['id_stasiun'] ?>">
<?= htmlspecialchars($s['nama_stasiun']) ?>
</option>
<?php endwhile; ?>
</select>
</div>
</div>

<!-- JAM -->
<div class="row">
<div class="col-md-6 mb-3">
<label>Jam Berangkat</label>
<input type="time" name="jam_berangkat" class="form-control" required>
</div>

<div class="col-md-6 mb-3">
<label>Jam Sampai</label>
<input type="time" name="jam_sampai" class="form-control" required>
</div>
</div>

<!-- TANGGAL & HARGA -->
<div class="row">
<div class="col-md-6 mb-3">
<label>Tanggal</label>
<input type="date" name="tanggal" class="form-control" required>
</div>

<div class="col-md-6 mb-3">
<label>Harga</label>
<input type="number" name="harga" class="form-control" required>
</div>
</div>

<!-- BUTTON -->
<button class="btn btn-primary">Simpan</button>
<a href="jadwal.php" class="btn btn-secondary">Kembali</a>

</form>

</div>

</body>
</html>