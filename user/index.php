<?php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/functions.php";

// Proteksi login
if (!is_logged()) redirect("../auth/login.php");

// Lempar langsung ke halaman cari jadwal ungu violet
header("Location: cari_jadwal.php");
exit;
?>