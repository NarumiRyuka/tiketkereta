<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";
if (!is_logged() || !is_admin()) { redirect("../auth/login.php"); }

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: kereta.php"); exit; }

// Ambil data kereta sebelum di-update
$stmt = $conn->prepare("SELECT * FROM kereta WHERE id_kereta=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
if (!$data) { 
    header("Location: kereta.php"); 
    exit; 
}

// Proses update data
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $nama = $conn->real_escape_string($_POST['nama']);
    $jumlah_gerbong_baru = intval($_POST['jumlah_gerbong']);
    $jumlah_gerbong_lama = intval($data['jumlah_gerbong']); // Ambil jumlah gerbong saat ini

    // 1. Jalankan update informasi dasar kereta terlebih dahulu
    $sql = "UPDATE kereta SET nama=?, jumlah_gerbong=? WHERE id_kereta=?";
    $up = $conn->prepare($sql);
    $up->bind_param("sii", $nama, $jumlah_gerbong_baru, $id);
    $up->execute();

    // 2. LOGIKA SINKRONISASI RELASI TABEL GERBONG
    if ($jumlah_gerbong_baru > $jumlah_gerbong_lama) {
        // JIKA GERBONG BERTAMBAH (Contoh: dari 4 ke 5) -> Tambahkan gerbong baru
        for ($i = $jumlah_gerbong_lama + 1; $i <= $jumlah_gerbong_baru; $i++) {
            $kode_gerbong = chr(64 + $i); 
            $jumlah_kursi_default = 0; 

            $ins_gerbong = $conn->prepare("INSERT INTO gerbong (id_kereta, kode_gerbong, jumlah_kursi) VALUES (?, ?, ?)");
            $ins_gerbong->bind_param("isi", $id, $kode_gerbong, $jumlah_kursi_default);
            $ins_gerbong->execute();
        }
    } 
    elseif ($jumlah_gerbong_baru < $jumlah_gerbong_lama) {
        // JIKA GERBONG DIKURANGI -> Hapus gerbong sisa dari belakang
        $q_ambil = $conn->prepare("SELECT id_gerbong FROM gerbong WHERE id_kereta = ? ORDER BY id_gerbong DESC LIMIT ?");
        $selisih = $jumlah_gerbong_lama - $jumlah_gerbong_baru;
        $q_ambil->bind_param("ii", $id, $selisih);
        $q_ambil->execute();
        $res_ambil = $q_ambil->get_result();

        while ($g_hapus = $res_ambil->fetch_assoc()) {
            $id_g = $g_hapus['id_gerbong'];
            $conn->query("DELETE FROM kursi WHERE id_gerbong = $id_g");
            $conn->query("DELETE FROM gerbong WHERE id_gerbong = $id_g");
        }
    }

    header("Location: kereta.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kereta - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f4f7fc; 
            color: #334155; 
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            min-height: 100vh;
        }

        /* CARD STYLE */
        .card-custom { 
            border: 1px solid #e1effe; 
            border-radius: 20px; 
            box-shadow: 0 10px 35px rgba(13, 110, 253, 0.04); 
            background: #ffffff; 
        }

        /* INPUT GROUP & FORM CONTROL */
        .input-group-text-custom {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: #64748b;
            padding-left: 16px;
            padding-right: 16px;
        }

        .form-control-custom { 
            border-radius: 0 12px 12px 0 !important; 
            padding: 12px 16px; 
            border: 1px solid #cbd5e1; 
            background-color: #ffffff;
            color: #334155;
            font-weight: 500;
        }

        .form-control-custom:focus { 
            border-color: #3b82f6; 
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15); 
        }

        /* ALERT WARNING BOX */
        .alert-warning-custom {
            background-color: #fefce8;
            border: 1px solid #fef08a;
            border-radius: 14px;
            padding: 16px;
            color: #713f12;
        }

        /* BUTTONS STYLE */
        .btn-custom { 
            border-radius: 12px; 
            padding: 12px 24px; 
            font-weight: 600; 
            transition: all 0.2s ease;
        }

        .btn-primary-custom {
            background-color: #0d6efd;
            border: none;
            color: #ffffff;
        }

        .btn-primary-custom:hover {
            background-color: #0b5ed7;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
        }

        .btn-secondary-custom {
            background-color: #f1f5f9;
            border: none;
            color: #64748b;
        }

        .btn-secondary-custom:hover {
            background-color: #e2e8f0;
            color: #334155;
        }

        /* TOP ICON VISUAL */
        .icon-box {
            background: rgba(13, 110, 253, 0.08);
            color: #0d6efd;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            font-size: 22px;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            
            <div class="d-flex align-items-center gap-3 mb-4 ps-1">
                <div class="icon-box">
                    <i class="bi bi-pencil-square"></i>
                </div>
                <div>
                    <h3 class="fw-bold text-dark mb-0" style="font-size: 22px;">Edit Data Kereta</h3>
                    <p class="text-muted small mb-0">Perbarui spesifikasi unit armada dan kapasitas gerbong.</p>
                </div>
            </div>

            <div class="card card-custom p-4">
                <form method="post">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted mb-2">Nama Armada Kereta</label>
                        <div class="input-group">
                            <span class="input-group-text input-group-text-custom"><i class="bi bi-train-front"></i></span>
                            <input type="text" name="nama" class="form-control form-control-custom" value="<?= htmlspecialchars($data['nama']) ?>" placeholder="Contoh: Argo Bromo Anggrek" required>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted mb-2">Jumlah Gerbong Aktif</label>
                        <div class="input-group">
                            <span class="input-group-text input-group-text-custom"><i class="bi bi-layers"></i></span>
                            <input type="number" name="jumlah_gerbong" class="form-control form-control-custom" min="1" max="20" value="<?= $data['jumlah_gerbong'] ?>" required>
                        </div>
                        
                        <div class="alert-warning-custom d-flex align-items-start gap-2 mt-3">
                            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0"></i>
                            <div style="font-size: 12px; line-height: 18px;">
                                <strong>Catatan Sistem:</strong> Mengurangi jumlah gerbong akan memangkas rangkaian posisi paling belakang serta menghapus seluruh data kursi di dalamnya.
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 justify-content-end border-top pt-3 mt-4">
                        <a href="kereta.php" class="btn btn-secondary-custom btn-custom">
                            Batal
                        </a>
                        <button type="submit" name="update" class="btn btn-primary-custom btn-custom shadow-sm">
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                    
                </form>
            </div>
            
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>