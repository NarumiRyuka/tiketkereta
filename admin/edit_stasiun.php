<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: stasiun.php");
    exit;
}

// ambil data
$stmt = $conn->prepare("SELECT * FROM stasiun WHERE id_stasiun=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    header("Location: stasiun.php");
    exit;
}

// update
if (isset($_POST['update'])) {
    $nama = $_POST['nama_stasiun'];

    $up = $conn->prepare("UPDATE stasiun SET nama_stasiun=? WHERE id_stasiun=?");
    $up->bind_param("si", $nama, $id);
    $up->execute();

    header("Location: stasiun.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Stasiun 🏢</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

<h3>✏️ Edit Stasiun</h3>

<form method="POST">

<div class="mb-3">
<label>Nama Stasiun 🏢</label>
<input type="text" name="nama_stasiun" class="form-control" value="<?= htmlspecialchars($data['nama_stasiun']) ?>" required>
</div>

<button class="btn btn-primary" name="update">✅ Simpan</button>
<a href="stasiun.php" class="btn btn-secondary">🔙 Kembali</a>

</form>

</div>

</body>
</html>