<?php
session_start();
// 1. Memanggil file koneksi milikmu
require_once "../config/koneksi.php"; 

// 2. Jembatan variabel: Mengubah $conn dari koneksi.php menjadi $koneksi agar dibaca oleh kode di bawahnya
$koneksi = $conn; 

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    // Langsung ambil dari $_POST karena bind_param di bawah sudah otomatis sangat aman (Anti SQL Injection)
    $nama = $_POST['nama'];
    $nik = $_POST['nik'];
    $no_tlp = $_POST['no_tlp'];
    
    // Tetap disimpan sebagai plaintext sesuai permintaanmu (MD5 dihapus)
    $password = $_POST['password']; 

    $sql = "INSERT INTO user (nik, no_tlp, nama, password, role) VALUES (?, ?, ?, ?, 'pengguna')";
    
    if ($stmt = $koneksi->prepare($sql)) {
        $stmt->bind_param("ssss", $nik, $no_tlp, $nama, $password);

        if ($stmt->execute()) {
            $success = "Registrasi sukses! Silakan <a href='login.php'>Login</a>";
        } else {
            $error = "Gagal mendaftar: " . $koneksi->error;
        }
        $stmt->close();
    } else {
        $error = "Error sistem database: " . $koneksi->error;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Registrasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .card { width: 400px; border-radius: 15px; }
    </style>
</head>
<body>
<div class="card shadow-sm p-4">
    <h3 class="text-center mb-4">Daftar Akun</h3>
    <?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
    <form method="POST">
        <div class="mb-3"><label>Nama Lengkap</label><input type="text" name="nama" class="form-control" required></div>
        <div class="mb-3"><label>NIK</label><input type="text" name="nik" class="form-control" required></div>
        <div class="mb-3"><label>No Telp</label><input type="text" name="no_tlp" class="form-control" required></div>
        <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <button type="submit" class="btn btn-success w-100">Daftar</button>
        <p class="text-center mt-3 small">Sudah punya akun? <a href="login.php">Login</a></p>
    </form>
</div>
</body>
</html>