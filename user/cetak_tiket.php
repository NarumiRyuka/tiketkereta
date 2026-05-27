<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged()) {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_GET['id_pemesanan'] ?? null;

if (!$id) {
    die("ID pemesanan tidak tersedia!");
}

// ===== THEME =====
$warna = $_GET['warna'] ?? 'ungu';

$themes = [
    'ungu' => ['#4f46e5','#4338ca'],
    'biru' => ['#3b82f6','#1e40af'],
    'hijau' => ['#22c55e','#15803d'],
    'merah' => ['#ef4444','#b91c1c'],
    'orange' => ['#f97316','#c2410c']
];

$color1 = $themes[$warna][0] ?? '#4f46e5';
$color2 = $themes[$warna][1] ?? '#4338ca';

// ===== DATA =====
$stmt = $conn->prepare("
SELECT 
    p.id_pemesanan,
    p.total_harga,
    p.jumlah_penumpang,
    j.tanggal,
    j.jam_berangkat,
    j.jam_sampai,
    k.nama AS nama_kereta
FROM pemesanan p
JOIN jadwal j ON p.id_jadwal = j.id_jadwal
JOIN kereta k ON j.id_kereta = k.id_kereta
WHERE p.id_pemesanan = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Data tidak ditemukan!");
}

// ===== DETAIL =====
$q = $conn->prepare("
SELECT d.kode, k.nomor_kursi 
FROM detail_pemesanan d
JOIN kursi k ON d.id_kursi = k.id_kursi
WHERE d.id_pemesanan = ?
");
$q->bind_param("i", $id);
$q->execute();
$detail = $q->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Tiket Kereta</title>

<style>
:root{
    --primary: <?= $color1 ?>;
    --secondary: <?= $color2 ?>;
}

body{
    font-family:'Inter', sans-serif;
    background:linear-gradient(135deg,var(--primary),var(--secondary));
    margin:0;
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
}

.ticket{
    width:520px;
    background:white;
    border-radius:20px;
    overflow:hidden;
    box-shadow:0 20px 40px rgba(0,0,0,0.2);
}

/* HEADER */
.header{
    background:linear-gradient(135deg,var(--primary),var(--secondary));
    color:white;
    padding:20px;
    text-align:center;
    position:relative;
}

.logout{
    position:absolute;
    top:15px;
    right:15px;
}

.logout a{
    text-decoration:none;
    background:rgba(255,255,255,0.2);
    color:white;
    padding:6px 12px;
    border-radius:8px;
    font-size:13px;
    transition:0.2s;
}

.logout a:hover{
    background:rgba(255,255,255,0.4);
}

/* CONTENT */
.content{
    padding:20px;
}

.info{
    display:flex;
    justify-content:space-between;
    margin-bottom:10px;
}

.label{
    color:#64748b;
}

.value{
    font-weight:bold;
}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    margin-top:10px;
}

th{
    background:#f1f5f9;
    padding:10px;
}

td{
    padding:10px;
    text-align:center;
    border-bottom:1px solid #eee;
}

.total{
    text-align:right;
    margin-top:10px;
    font-weight:bold;
    color:var(--primary);
}

/* FOOTER */
.footer{
    padding:15px;
    text-align:center;
}

.btn{
    width:100%;
    padding:10px;
    border:none;
    border-radius:10px;
    background:linear-gradient(135deg,var(--primary),var(--secondary));
    color:white;
    cursor:pointer;
}

/* THEME */
.theme{
    margin-top:10px;
    font-size:13px;
}

.theme a{
    margin:0 5px;
    text-decoration:none;
    font-weight:bold;
    color:var(--primary);
}

/* PRINT */
@media print{
    body{background:white}
    .btn,.theme,.logout{display:none}
}
</style>

</head>

<body>

<div class="ticket">

<div class="header">
    <div class="logout">
        <a href="../auth/logout.php">🚪 Logout</a>
    </div>

    <h2>🎫 Tiket Kereta</h2>
    <small>ID: <?= $data['id_pemesanan'] ?></small>
</div>

<div class="content">

<div class="info">
    <span class="label">Kereta</span>
    <span class="value"><?= htmlspecialchars($data['nama_kereta']) ?></span>
</div>

<div class="info">
    <span class="label">Tanggal</span>
    <span class="value"><?= htmlspecialchars($data['tanggal']) ?></span>
</div>

<div class="info">
    <span class="label">Jam</span>
    <span class="value">
        <?= htmlspecialchars($data['jam_berangkat']) ?> - 
        <?= htmlspecialchars($data['jam_sampai']) ?>
    </span>
</div>

<div class="info">
    <span class="label">Penumpang</span>
    <span class="value"><?= $data['jumlah_penumpang'] ?></span>
</div>

<h4>Detail Kursi</h4>

<table>
<tr>
    <th>Kode</th>
    <th>Kursi</th>
</tr>

<?php while($d = $detail->fetch_assoc()): ?>
<tr>
    <td><?= $d['kode'] ?></td>
    <td><?= $d['nomor_kursi'] ?></td>
</tr>
<?php endwhile; ?>
</table>

<div class="total">
Total: Rp <?= number_format($data['total_harga'],0,',','.') ?>
</div>

</div>

<div class="footer">
    <button class="btn" onclick="window.print()">🖨 Cetak Tiket</button>

    <div class="theme">
        🎨 Tema:
        <a href="?id_pemesanan=<?= $id ?>&warna=ungu">Ungu</a>
        <a href="?id_pemesanan=<?= $id ?>&warna=biru">Biru</a>
        <a href="?id_pemesanan=<?= $id ?>&warna=hijau">Hijau</a>
        <a href="?id_pemesanan=<?= $id ?>&warna=merah">Merah</a>
        <a href="?id_pemesanan=<?= $id ?>&warna=orange">Orange</a>
    </div>
</div>

</div>

</body>
</html>