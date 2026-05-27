<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

if (!is_logged() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit;
}

// ====== TAMBAH ======
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $nama = $_POST['nama_stasiun'];
    $kota = $_POST['kota'];

    $stmt = $conn->prepare("INSERT INTO stasiun (nama_stasiun, kota) VALUES (?, ?)");
    $stmt->bind_param("ss", $nama, $kota);
    $stmt->execute();

    header("Location: stasiun.php");
    exit;
}

// ====== HAPUS ======
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);

    $stmt = $conn->prepare("DELETE FROM stasiun WHERE id_stasiun=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: stasiun.php");
    exit;
}

// ====== DATA ======
$res = $conn->query("SELECT * FROM stasiun ORDER BY id_stasiun DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Stasiun - Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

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

        /* TITLE */
        .page-title {
            color: #1e293b;
            font-weight: 700;
            margin-top: 30px;
        }

        /* PREMIUM CARDS */
        .card-custom {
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

        /* INPUTS */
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

        /* REPOSITIONED ACTION BUTTONS */
        .btn-action-edit {
            color: #d97706;
            background-color: #fef3c7;
            border: 1px solid #fde68a;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .btn-action-edit:hover {
            background-color: #fcd34d;
            color: #78350f;
        }

        .btn-action-delete {
            color: #dc2626;
            background-color: #fee2e2;
            border: 1px solid #fecaca;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .btn-action-delete:hover {
            background-color: #fca5a5;
            color: #7f1d1d;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #64748b;
        }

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
            <a href="kereta.php" class="btn btn-outline-primary btn-sm">Kereta</a>
            <a href="jadwal.php" class="btn btn-outline-primary btn-sm">Jadwal</a>
            <a href="stasiun.php" class="btn btn-primary btn-sm">Stasiun</a>
            <a href="laporan.php" class="btn btn-outline-primary btn-sm">Laporan</a>
            <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">🚪 Keluar</a>
        </div>
    </div>
</nav>

<div class="container">

    <div class="mb-4">
        <h3 class="page-title">🚉 Manajemen Data Stasiun</h3>
    </div>

    <div class="card card-custom">
        <div class="card-header-custom">
            <h5 class="mb-0 fw-bold text-dark" style="font-size: 16px;">Tambah Stasiun Baru</h5>
        </div>
        <div class="card-body p-4">
            <form method="post" class="row g-3 align-items-center">
                <div class="col-md-5">
                    <label class="form-label small fw-bold text-muted">Nama Stasiun</label>
                    <input name="nama_stasiun" class="form-control" placeholder="Contoh: Gambir" required autocomplete="off">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-bold text-muted">Kota Lokasi</label>
                    <input name="kota" class="form-control" placeholder="Contoh: Jakarta Pusat" required autocomplete="off">
                </div>
                <div class="col-md-2 mt-4 pt-2">
                    <button name="tambah" class="btn btn-primary w-100 py-2 fw-bold" style="border-radius: 10px;">
                        <i class="bi bi-plus-lg"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-custom">
        <div class="card-header-custom">
            <h5 class="mb-0 fw-bold text-dark" style="font-size: 16px;">Daftar Operasional Stasiun</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="15%">ID Stasiun</th>
                            <th width="40%">Nama Stasiun</th>
                            <th width="30%">Kota</th>
                            <th width="15%" class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($res->num_rows > 0): ?>
                            <?php while($r = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="text-muted fw-semibold">#<?= $r['id_stasiun'] ?></span></td>
                                    <td><strong class="text-dark"><?= htmlspecialchars($r['nama_stasiun']) ?></strong></td>
                                    <td class="text-secondary fw-medium"><?= htmlspecialchars($r['kota']) ?></td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="edit_stasiun.php?id=<?= $r['id_stasiun'] ?>" 
                                               class="btn-action-edit" 
                                               title="Edit Stasiun">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="?delete_id=<?= $r['id_stasiun'] ?>"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus stasiun ini?')"
                                               class="btn-action-delete" 
                                               title="Hapus Stasiun">
                                                <i class="bi bi-trash3-fill"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">
                                        <span style="font-size: 30px;">🚫</span>
                                        <h5 class="fw-bold mt-2 mb-1 text-dark">Belum Ada Data Stasiun</h5>
                                        <p class="small text-muted mb-0">Silakan tambahkan data stasiun pertama Anda melalui form di atas.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>