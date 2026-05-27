<?php
session_start();
require_once "../config/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($nama === '' || $password === '') {
        $error = "Nama dan password wajib diisi!";
    } else {
        $stmt = $conn->prepare("SELECT * FROM user WHERE nama=?");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $data = $res->fetch_assoc();

            // Sementara plaintext. (upgrade ke password_hash nanti)
            if ($password == $data['password']) {
                $_SESSION['user'] = [
                    'id_user' => (int)$data['id_user'],
                    'nama'    => $data['nama'],
                    'nik'     => $data['nik'],
                    'role'    => $data['role']
                ];

                // --- LOGIKA REDIRECT YANG SUDAH DIPERBAIKI ---
                if ($data['role'] === 'admin') {
                    header("Location: ../admin/kereta.php");
                } elseif ($data['role'] === 'petugas') {
                    header("Location: ../petugas/petugasdashboard.php"); 
                } elseif ($data['role'] === 'pengguna') {
                    header("Location: ../user/cari_jadwal.php");
                } else {
                    header("Location: ../index.php");
                }
                exit;
                // --- END LOGIKA ---

            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Nama tidak ditemukan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login - Aplikasi Tiket Kereta</title>
        <style>
            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }

            body {
                font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
                background: linear-gradient(135deg, #f0f7ff 0%, #d1e6ff 100%);
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }

            .login-container {
                background: #ffffff;
                padding: 40px 30px;
                border-radius: 20px;
                width: 100%;
                max-width: 400px;
                box-shadow: 0 15px 35px rgba(13, 110, 253, 0.08), 0 5px 15px rgba(0, 0, 0, 0.04);
                border: 1px solid #e1effe;
            }

            .login-header {
                text-align: center;
                margin-bottom: 30px;
            }

            .login-header h2 {
                color: #1e293b;
                font-size: 26px;
                font-weight: 700;
                margin-top: 10px;
            }

            .login-header p {
                color: #64748b;
                font-size: 14px;
                margin-top: 5px;
            }

            .brand-icon {
                font-size: 40px;
                display: inline-block;
                margin-bottom: 5px;
            }

            .form-group {
                margin-bottom: 20px;
            }

            .form-group label {
                display: block;
                margin-bottom: 8px;
                color: #475569;
                font-size: 14px;
                font-weight: 600;
            }

            input {
                width: 100%;
                padding: 12px 16px;
                border-radius: 10px;
                border: 1px solid #cbd5e1;
                font-size: 15px;
                color: #334155;
                transition: all 0.3s ease;
                background-color: #f8fafc;
            }

            input:focus {
                outline: none;
                border-color: #3b82f6;
                background-color: #fff;
                box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
            }

            .alert-error {
                background-color: #fef2f2;
                border: 1px solid #fca5a5;
                color: #991b1b;
                padding: 12px;
                border-radius: 10px;
                font-size: 14px;
                margin-bottom: 20px;
                text-align: center;
                font-weight: 500;
            }

            button {
                width: 100%;
                padding: 14px;
                border: 0;
                border-radius: 10px;
                background: #0d6efd;
                color: #ffffff;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
                box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
            }

            button:hover {
                background: #0b5ed7;
                transform: translateY(-1px);
                box-shadow: 0 6px 15px rgba(13, 110, 253, 0.3);
            }

            button:active {
                transform: translateY(1px);
            }

            .login-footer {
                text-align: center;
                margin-top: 25px;
            }

            .btn-back {
                color: #0d6efd;
                text-decoration: none;
                font-size: 14px;
                font-weight: 500;
                transition: color 0.2s ease;
            }

            .btn-back:hover {
                color: #0a58ca;
                text-decoration: underline;
            }
        </style>
    </head>

    <body>

        <div class="login-container">
            <div class="login-header">
                <span class="brand-icon">🚂</span>
                <h2>Selamat Datang</h2>
                <p>Silakan masuk ke akun Anda</p>
            </div>

            <?php if(isset($error)): ?>
            <div class="alert-error">
                ⚠️ <?= $error; ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="nama">Nama Pengguna</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama Anda" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                </div>

                <button type="submit">Masuk Aplikasi</button>
            </form>

            <div class="login-footer">
                <a href="../index.php" class="btn-back">← Kembali ke Utama</a>
            </div>
        </div>

    </body>

</html>