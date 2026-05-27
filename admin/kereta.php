<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit;
}

// ===== TAMBAH =====
if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['tambah'])) {

    $nama = $_POST['nama'];
    $jumlahGerbong = (int) $_POST['jumlah_gerbong'];

    if ($nama == '' || $jumlahGerbong < 1) {
        $error = "Data tidak valid!";
    } else {

        $stmt = $conn->prepare("INSERT INTO kereta (nama, jumlah_gerbong) VALUES (?, ?)");
        $stmt->bind_param("si", $nama, $jumlahGerbong);
        $stmt->execute();

        $id_kereta = $stmt->insert_id;

        for ($i = 1; $i <= $jumlahGerbong; $i++) {
            $kode = chr(64 + $i);
            $jumlahKursi = 20;

            $stmtG = $conn->prepare("INSERT INTO gerbong (id_kereta, kode_gerbong, jumlah_kursi) VALUES (?, ?, ?)");
            $stmtG->bind_param("isi", $id_kereta, $kode, $jumlahKursi);
            $stmtG->execute();
        }

        header("Location: kereta.php");
        exit;
    }
}

$res = $conn->query("SELECT * FROM kereta ORDER BY id_kereta DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kereta - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f7fc;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
        }

        /* MODERN NAVBAR */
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

        .nav-group .btn {
            margin-left: 6px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        /* PREMIUM CARDS */
        .card {
            border: 1px solid #e1effe;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.03);
            background: #ffffff;
            margin-bottom: 25px;
            overflow: hidden;
            animation: fadeInUp 0.4s ease-out;
        }

        .card-header-custom {
            background-color: #f8fafc;
            border-bottom: 1px solid #e1effe;
            padding: 18px 24px;
        }

        /* TEXT AND LABELS */
        .page-title {
            color: #1e293b;
            font-weight: 700;
            margin-top: 30px;
            margin-bottom: 20px;
        }

        /* COMPACT INPUT FORM */
        .form-control {
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            padding: 10px 16px;
            background-color: #f8fafc;
        }

        .form-control:focus {
            border-color: #3b82f6;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }

        /* CLEAN TABLE DESIGN */
        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }

        .table thead th {
            background: #f0f7ff;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
            padding: 16px 24px;
            border-bottom: 1px solid #e1effe;
        }

        .table tbody td {
            padding: 16px 24px;
            color: #334155;
            border-bottom: 1px solid #f1f5f9;
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* BADGES */
        .badge-gerbong {
            background-color: #e1effe;
            color: #0d6efd;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }

        /* ACTION BUTTONS */
        .btn-action {
            padding: 6px 12px;
            font-size: 13px;
            font-weight: 500;
            border-radius: 8px;
            margin-right: 4px;
        }

        /* ENTRY ANIMATION */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container">
        <span class="navbar-brand fw-bold">🚂 Dashboard Admin</span>
        
        <div class="nav-group">
            <a href="kereta.php" class="btn btn-primary btn-sm">Kereta</a>
            <a href="jadwal.php" class="btn btn-outline-primary btn-sm">Jadwal</a>
            <a href="stasiun.php" class="btn btn-outline-primary btn-sm">Stasiun</a>
            <a href="laporan.php" class="btn btn-outline-primary btn-sm">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">🚪 Keluar</a>
        </div>
    </div>
</nav>

<div class="container">
    
    <h3 class="page-title">🚄 Manajemen Armada Kereta</h3>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger rounded-3 shadow-sm mb-4">⚠️ <?= $error ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header-custom">
            <h5 class="mb-0 fw-bold text-dark" style="font-size: 16px;">Tambah Unit Kereta Baru</h5>
        </div>
        <div class="card-body p-4">
            <form method="post" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <label class="form-label small fw-bold text-muted">Nama Kereta Api</label>
                    <input name="nama" class="form-control" placeholder="Contoh: Argo Bromo Anggrek" required autocomplete="off">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Total Gerbong</label>
                    <input name="jumlah_gerbong" type="number" min="1" value="1" class="form-control">
                </div>

                <div class="col-md-3 mt-4 pt-2">
                    <button name="tambah" class="btn btn-primary w-100 py-2 fw-bold" style="border-radius: 10px;">
                        ➕ Simpan Kereta
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header-custom d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark" style="font-size: 16px;">Daftar Kereta Aktif</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="10%">ID</th>
                            <th width="45%">Nama Kereta</th>
                            <th width="20%">Kapasitas Gerbong</th>
                            <th width="25%" class="text-center">Aksi Operasional</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($res->num_rows > 0): ?>
                            <?php while ($r = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="text-muted fw-semibold">#<?= $r['id_kereta'] ?></span></td>
                                    <td>
                                        <strong class="text-dark" style="font-size: 15px;"><?= htmlspecialchars($r['nama']) ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge-gerbong">
                                            📦 <?= $r['jumlah_gerbong'] ?> Gerbong
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="kursi.php?id_kereta=<?= $r['id_kereta'] ?>" class="btn btn-outline-primary btn-action">💺 Kursi</a>
                                        <a href="edit_kereta.php?id=<?= $r['id_kereta'] ?>" class="btn btn-warning text-dark btn-action">✏️ Edit</a>
                                        <a href="hapus_kereta.php?id=<?= $r['id_kereta'] ?>"
                                           onclick="return confirm('Apakah Anda yakin ingin menghapus data kereta ini beserta seluruh relasi gerbongnya?')"
                                           class="btn btn-danger btn-action">🗑 Hapus</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    <span style="font-size: 30px;">🚫</span> <br>
                                    <span class="small mt-2 d-block">Belum ada data armada kereta terdaftar.</span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

</body>
</html>