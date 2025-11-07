<?php
include 'db.php'; // Koneksi ke database

// Cek apakah ada ID yang dikirim untuk dihapus
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Hapus data di tabel terkait lebih dulu
    $conn->query("DELETE FROM kontrak WHERE program_kegiatan_id = $id");
    $conn->query("DELETE FROM waktu_pelaksana WHERE program_kegiatan_id = $id");
    $conn->query("DELETE FROM kinerja WHERE program_kegiatan_id = $id");
    $conn->query("DELETE FROM pelaksana WHERE program_kegiatan_id = $id");

    // Hapus data di tabel utama setelah data terkait terhapus
    $sql = "DELETE FROM program_kegiatan WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        echo "Data berhasil dihapus!";
        header("Location: index.php");
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    echo "ID tidak ditemukan!";
    exit;
}
?>
