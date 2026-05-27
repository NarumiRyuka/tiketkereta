<?php
session_start();

// kalau sudah login, langsung redirect sesuai role
if (isset($_SESSION['user'])) {
    if ($_SESSION['user']['role'] == 'admin') {
        header("Location: admin/kereta.php");
        exit;
    } elseif ($_SESSION['user']['role'] == 'petugas') {
        header("Location: petugas/pembayaran.php");
        exit;
    } elseif ($_SESSION['user']['role'] == 'pengguna') {
        header("Location: user/cari_jadwal.php");
        exit;
    }
}

include 'includes/header.php';
?>

<style>
    .bg-gradient-blue {
        background: linear-gradient(135deg, #f0f7ff 0%, #e1effe 100%);
    }
    .hero-section {
        padding: 80px 0;
        border-radius: 0 0 50px 50px;
    }
    .feature-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid #e1effe;
    }
    .feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 123, 255, 0.1) !important;
    }
    .icon-box {
        width: 60px;
        height: 60px;
        background-color: #e1effe;
        color: #0d6efd;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 24px;
        margin: 0 auto 20px;
    }
</style>

<div class="main-wrapper bg-white">

    <div class="hero-section bg-gradient-blue text-center shadow-sm">
        <div class="container py-4">
            <span class="badge bg-primary px-3 py-2 rounded-pill mb-3 text-uppercase tracking-wider">E-Ticketing System</span>
            <h1 class="display-4 fw-black text-dark mb-3">
                Selamat Datang di <span class="text-primary">Aplikasi Tiket Kereta</span>
            </h1>
            <p class="lead text-secondary mx-auto mb-4" style="max-width: 600px;">
                Pesan tiket perjalanan kereta api Anda dengan mudah, cepat, dan aman tanpa perlu mengantre.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="auth/login.php" class="btn btn-primary btn-lg px-5 py-3 fw-bold rounded-3 shadow-sm">
                    Masuk Akun
                </a>
                <a href="auth/register.php" class="btn btn-outline-primary btn-lg px-5 py-3 fw-bold rounded-3">
                    Daftar Sekarang
                </a>
            </div>
        </div>
    </div>

    <div class="container my-5 py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-dark">Mengapa Memilih Kami?</h2>
            <p class="text-muted">Layanan terbaik untuk kenyamanan perjalanan Anda</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 p-4 border-0 text-center feature-card bg-white shadow-sm rounded-4">
                    <div class="icon-box">
                        <i class="bi bi-lightning-charge-fill">⚡</i>
                    </div>
                    <h5 class="fw-bold text-dark">Pemesanan Cepat</h5>
                    <p class="text-muted small mb-0">Cari jadwal dan pesan tiket hanya dalam hitungan menit tanpa ribet.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 p-4 border-0 text-center feature-card bg-white shadow-sm rounded-4">
                    <div class="icon-box">
                        <i class="bi bi-shield-check">🛡️</i>
                    </div>
                    <h5 class="fw-bold text-dark">Keamanan Terjamin</h5>
                    <p class="text-muted small mb-0">Sistem pembayaran dan data pengguna terenkripsi dengan aman.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 p-4 border-0 text-center feature-card bg-white shadow-sm rounded-4">
                    <div class="icon-box">
                        <i class="bi bi-headset">🎧</i>
                    </div>
                    <h5 class="fw-bold text-dark">Layanan 24/7</h5>
                    <p class="text-muted small mb-0">Tim support kami siap membantu kendala tiket Anda kapan saja.</p>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>