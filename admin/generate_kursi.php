<?php
require_once "../config/koneksi.php";

// Ambil semua gerbong
$q = $koneksi->query("SELECT * FROM gerbong");
while($g = $q->fetch_assoc()){
    $id_kereta = $g['id_kereta'];
    $id_gerbong = $g['id_gerbong'];
    $kode_gerbong = $g['kode_gerbong'];
    $jumlah_kursi = $g['jumlah_kursi'];

    // Generate kursi per gerbong
    for($i=1; $i <= $jumlah_kursi; $i++){
        $nomor_kursi = $kode_gerbong . str_pad($i, 2, "0", STR_PAD_LEFT);
        // contoh: G1-01, G1-02

        $sql = "INSERT INTO kursi (id_kereta, id_gerbong, nomor_kursi, status)
                VALUES ($id_kereta, $id_gerbong, '$nomor_kursi', 'kosong')";
        if(!$koneksi->query($sql)){
            echo "X Gagal insert $nomor_kursi: " . $koneksi->error . "<br>";
        }
    }

    echo "Kursi untuk Gerbong $kode_gerbong berhasil dibuat.<br>";
}
?>
