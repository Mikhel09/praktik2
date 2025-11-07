<?php
include 'db.php'; // Koneksi ke database

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Menangkap data dari form dan membersihkan format
    $program_kegiatan = $_POST['program_kegiatan'];
    $lokasi = $_POST['lokasi'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];
    $keterangan = $_POST['keterangan'];

    // Upload Foto
    $target_dir = "uploads/";
    $file_name = basename($_FILES["foto"]["name"]);
    $target_file = $target_dir . time() . "_" . $file_name; // Rename file dengan timestamp
    $upload_ok = 1;
    $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Periksa apakah file adalah gambar
    $check = getimagesize($_FILES["foto"]["tmp_name"]);
    if ($check === false) {
        echo "File bukan gambar.";
        $upload_ok = 0;
    }

    // Batasi jenis file yang diizinkan
    if (!in_array($image_file_type, ["jpg", "jpeg", "png", "gif"])) {
        echo "Hanya file JPG, JPEG, PNG, dan GIF yang diizinkan.";
        $upload_ok = 0;
    }

    // Jika valid, unggah file
    if ($upload_ok === 1) {
        if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $target_file)) {
            echo "Terjadi kesalahan saat mengunggah file.";
            exit;
        }
    } else {
        exit;
    }

    // **Simpan ke tabel `program_kegiatan`**
    $sql_program = "INSERT INTO program_kegiatan (program_kegiatan, lokasi, latitude, longitude, keterangan, foto) 
                    VALUES ('$program_kegiatan', '$lokasi', '$latitude', '$longitude', '$keterangan', '$target_file')";
    $conn->query($sql_program);
    $program_kegiatan_id = $conn->insert_id; // Ambil ID terakhir yang dimasukkan

    // Menangkap data kontrak
    $nilai_pagu = str_replace(['Rp.', '.'], '', $_POST['nilai_pagu']);
    $nilai_pagu_pergeseran = str_replace(['Rp.', '.'], '', $_POST['nilai_pagu_pergeseran']);
    $nilai_kontrak = str_replace(['Rp.', '.'], '', $_POST['nilai_kontrak']);
    $nomor_tanggal_kontrak = $_POST['nomor_tanggal_kontrak'];
    $nomor_tanggal_spmk = $_POST['nomor_tanggal_spmk'];

    // **Simpan ke tabel `kontrak`**
    $sql_kontrak = "INSERT INTO kontrak (program_kegiatan_id, nilai_pagu, nilai_pagu_pergeseran, nilai_kontrak, nomor_tanggal_kontrak, nomor_tanggal_spmk) 
                    VALUES ('$program_kegiatan_id', '$nilai_pagu', '$nilai_pagu_pergeseran', '$nilai_kontrak', '$nomor_tanggal_kontrak', '$nomor_tanggal_spmk')";
    $conn->query($sql_kontrak);

    // Menangkap data waktu pelaksana
    $waktu_pelaksana_hari = $_POST['waktu_pelaksana_hari'];
    $waktu_pelaksana_awal = $_POST['waktu_pelaksana_awal'];
    $waktu_pelaksana_akhir = $_POST['waktu_pelaksana_akhir'];

    // **Simpan ke tabel `waktu_pelaksana`**
    $sql_waktu = "INSERT INTO waktu_pelaksana (program_kegiatan_id, waktu_pelaksana_hari, waktu_pelaksana_awal, waktu_pelaksana_akhir) 
                  VALUES ('$program_kegiatan_id', '$waktu_pelaksana_hari', '$waktu_pelaksana_awal', '$waktu_pelaksana_akhir')";
    $conn->query($sql_waktu);

    // Menangkap data kinerja
    $kemajuan_rencana = str_replace('%', '', $_POST['kemajuan_rencana']);
    $kemajuan_realisasi = str_replace('%', '', $_POST['kemajuan_realisasi']);
    $kemajuan_deviasi = str_replace('%', '', $_POST['kemajuan_deviasi']);
    $realisasi_keuangan_persentase = str_replace('%', '', $_POST['realisasi_keuangan_persentase']);
    $realisasi_keuangan_rp = str_replace(['Rp.', '.'], '', $_POST['realisasi_keuangan_rp']);
    $output_rencana = str_replace(['Rp.', '.'], '', $_POST['output_rencana']);
    $output_realisasi = str_replace(['Rp.', '.'], '', $_POST['output_realisasi']);
    $nomor_dan_tanggal_pho = $_POST['nomor_dan_tanggal_pho'];

    // **Simpan ke tabel `kinerja`**
    $sql_kinerja = "INSERT INTO kinerja (program_kegiatan_id, kemajuan_rencana, kemajuan_realisasi, kemajuan_deviasi, realisasi_keuangan_persentase, realisasi_keuangan_rp, output_rencana, output_realisasi, nomor_dan_tanggal_pho) 
                    VALUES ('$program_kegiatan_id', '$kemajuan_rencana', '$kemajuan_realisasi', '$kemajuan_deviasi', '$realisasi_keuangan_persentase', '$realisasi_keuangan_rp', '$output_rencana', '$output_realisasi', '$nomor_dan_tanggal_pho')";
    $conn->query($sql_kinerja);

    // Menangkap data pelaksana
    $pelaksana = $_POST['pelaksana'];
    $pimpinan_direktur = $_POST['pimpinan_direktur'];
    $ppk = $_POST['ppk'];

    // **Simpan ke tabel `pelaksana`**
    $sql_pelaksana = "INSERT INTO pelaksana (program_kegiatan_id, pelaksana, pimpinan_direktur, ppk) 
                      VALUES ('$program_kegiatan_id', '$pelaksana', '$pimpinan_direktur', '$ppk')";
    $conn->query($sql_pelaksana);

    echo "Data berhasil ditambahkan!";
    header("Location: index.php");
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data Program/Kegiatan</title>
    <link rel="stylesheet" href="style2.css">
</head>
<body>
    <div class="container">
        <h1>Tambah Data Program/Kegiatan</h1>
        <form method="POST" enctype="multipart/form-data">
            <label for="program_kegiatan">Program/Kegiatan:</label>
            <input type="text" name="program_kegiatan" required><br>

            <label for="nilai_pagu">Nilai Pagu:</label>
            <input type="text" name="nilai_pagu" id="nilai_pagu" required oninput="formatRupiah(this)"><br>

            <label for="nilai_pagu_pergeseran">Nilai Pagu Setelah Pergeseran:</label>
            <input type="text" name="nilai_pagu_pergeseran" id="nilai_pagu_pergeseran" required oninput="formatRupiah(this)"><br>

            <label for="nilai_kontrak">Nilai Kontrak:</label>
            <input type="text" name="nilai_kontrak" id="nilai_kontrak" required oninput="formatRupiah(this)"><br>

            <label for="nomor_tanggal_kontrak">Nomor dan Tanggal Kontrak:</label>
            <input type="text" name="nomor_tanggal_kontrak" required><br>

            <label for="nomor_tanggal_spmk">Nomor dan Tanggal SPMK:</label>
            <input type="text" name="nomor_tanggal_spmk" required><br>

            <label for="waktu_pelaksana_hari">Waktu Pelaksanaan - Hari:</label>
            <input type="text" name="waktu_pelaksana_hari" required><br>

            <label for="waktu_pelaksana_awal">Waktu Pelaksanaan - Awal:</label>
            <input type="date" name="waktu_pelaksana_awal" required><br>

            <label for="waktu_pelaksana_akhir">Waktu Pelaksanaan - Akhir:</label>
            <input type="date" name="waktu_pelaksana_akhir" required><br>

            <label for="kemajuan_rencana">Kemajuan Pekerjaan : Rencana (%)</label>
            <input type="text" name="kemajuan_rencana" required oninput="formatPersen(this)"><br>

            <label for="kemajuan_realisasi">Kemajuan Pekerjaan : Realisasi (%)</label>
            <input type="text" name="kemajuan_realisasi" required oninput="formatPersen(this)"><br>

            <label for="kemajuan_deviasi">Kemajuan Pekerjaan : Deviasi (+/-)</label>
            <input type="text" name="kemajuan_deviasi" required oninput="formatPersen(this)"><br>

            <label for="realisasi_keuangan_persentase">Realisasi (%)</label>
            <input type="text" name="realisasi_keuangan_persentase" required oninput="formatPersen(this)"><br>

            <label for="realisasi_keuangan_rp">Realisasi (Rp.)</label>
            <input type="text" name="realisasi_keuangan_rp" required oninput="formatRupiah(this)"><br>

            <label for="pelaksana">Pelaksana:</label>
            <input type="text" name="pelaksana" required><br>

            <label for="pimpinan_direktur">Pimpinan/Direktur:</label>
            <input type="text" name="pimpinan_direktur" required><br>

            <label for="ppk">PPK:</label>
            <input type="text" name="ppk" required><br>

            <label for="output_rencana">Output Rencana:</label>
            <input type="text" name="output_rencana" required oninput="formatRupiah(this)"><br>

            <label for="output_realisasi">Output Realisasi:</label>
            <input type="text" name="output_realisasi" required oninput="formatRupiah(this)"><br>

            <label for="nomor_dan_tanggal_pho">Nomor dan Tanggal PHO:</label>
            <input type="text" name="nomor_dan_tanggal_pho" required><br>

            <label for="lokasi">Lokasi:</label>
            <input type="text" name="lokasi" required><br>

            <label for="latitude">Latitude:</label>
            <input type="text" name="latitude" required><br>

            <label for="longitude">Longitude:</label>
            <input type="text" name="longitude" required><br>

            <label for="keterangan">Keterangan:</label>
            <input type="text" name="keterangan" required><br>

            <label for="foto">Unggah Foto:</label>
            <input type="file" name="foto" accept="image/*" required><br><br>

            <input type="submit" value="Tambah Data">
            <a href="index.php" class="kembali-btn">Kembali ke Menu Utama</a>
            

        </form>
    </div>

    <script>
        // Fungsi untuk menambahkan "Rp." dan format ribuan
        function formatRupiah(input) {
            let value = input.value.replace(/[^,\d]/g, ''); // Hanya angka dan koma
            let split = value.split(',');
            let sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

            // Menambahkan titik setiap ribuan
            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }

            // Menambahkan format desimal (jika ada)
            if (split[1] !== undefined) {
                rupiah += ',' + split[1];
            }

            // Menambahkan "Rp." di depan
            input.value = 'Rp. ' + rupiah;
        }

        // Fungsi untuk menambahkan "%" di belakang angka
        function formatPersen(input) {
            let value = input.value.replace(/[^,\d]/g, ''); // Hanya angka
            input.value = value + '%';
        }
    </script>

</body>
</html>
