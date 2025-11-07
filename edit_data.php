<?php
include 'db.php'; // Koneksi ke database

// Cek apakah ada ID yang dikirim untuk diedit
if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Ambil data dari tabel program_kegiatan
    $sql_program = "SELECT * FROM program_kegiatan WHERE id = $id";
    $result_program = $conn->query($sql_program);
    
    if ($result_program->num_rows == 0) {
        echo "Program kegiatan tidak ditemukan!";
        exit;
    }
    
    $program = $result_program->fetch_assoc();
    
    // Ambil data dari tabel kontrak
    $sql_kontrak = "SELECT * FROM kontrak WHERE program_kegiatan_id = $id";
    $result_kontrak = $conn->query($sql_kontrak);
    $kontrak = ($result_kontrak->num_rows > 0) ? $result_kontrak->fetch_assoc() : null;
    
    // Ambil data dari tabel waktu_pelaksana
    $sql_waktu = "SELECT * FROM waktu_pelaksana WHERE program_kegiatan_id = $id";
    $result_waktu = $conn->query($sql_waktu);
    $waktu = ($result_waktu->num_rows > 0) ? $result_waktu->fetch_assoc() : null;
    
    // Ambil data dari tabel kinerja
    $sql_kinerja = "SELECT * FROM kinerja WHERE program_kegiatan_id = $id";
    $result_kinerja = $conn->query($sql_kinerja);
    $kinerja = ($result_kinerja->num_rows > 0) ? $result_kinerja->fetch_assoc() : null;
    
    // Ambil data dari tabel pelaksana
    $sql_pelaksana = "SELECT * FROM pelaksana WHERE program_kegiatan_id = $id";
    $result_pelaksana = $conn->query($sql_pelaksana);
    $pelaksana = ($result_pelaksana->num_rows > 0) ? $result_pelaksana->fetch_assoc() : null;

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Menangkap data dari form dan membersihkan format
        
        // Data untuk tabel program_kegiatan
        $program_kegiatan = $_POST['program_kegiatan'];
        $lokasi = $_POST['lokasi'];
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        $keterangan = $_POST['keterangan'];
        $foto = $program['foto']; // Default ke gambar lama jika tidak diubah
        
        // Handle foto upload
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $target_dir = "uploads/"; // Folder untuk menyimpan gambar
            $file_name = basename($_FILES['foto']['name']);
            $target_file = $target_dir . time() . "_" . $file_name;
            $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            // Validasi file gambar
            $valid_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($file_type, $valid_types)) {
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                    $foto = $target_file; // Simpan nama file baru
                } else {
                    echo "Error: Gagal mengunggah file.";
                }
            } else {
                echo "Error: Hanya file gambar (JPG, JPEG, PNG, GIF) yang diperbolehkan.";
            }
        }
        
        // Data untuk tabel kontrak
        $nilai_pagu = str_replace(['Rp.', '.'], '', $_POST['nilai_pagu']);
        $nilai_pagu_pergeseran = str_replace(['Rp.', '.'], '', $_POST['nilai_pagu_pergeseran']);
        $nilai_kontrak = str_replace(['Rp.', '.'], '', $_POST['nilai_kontrak']);
        $nomor_tanggal_kontrak = $_POST['nomor_tanggal_kontrak'];
        $nomor_tanggal_spmk = $_POST['nomor_tanggal_spmk'];
        
        // Data untuk tabel waktu_pelaksana
        $waktu_pelaksana_hari = $_POST['waktu_pelaksana_hari'];
        $waktu_pelaksana_awal = $_POST['waktu_pelaksana_awal'];
        $waktu_pelaksana_akhir = $_POST['waktu_pelaksana_akhir'];
        
        // Data untuk tabel kinerja
        $kemajuan_rencana = str_replace('%', '', $_POST['kemajuan_rencana']);
        $kemajuan_realisasi = str_replace('%', '', $_POST['kemajuan_realisasi']);
        $kemajuan_deviasi = str_replace('%', '', $_POST['kemajuan_deviasi']);
        $realisasi_keuangan_persentase = str_replace('%', '', $_POST['realisasi_keuangan_persentase']);
        $realisasi_keuangan_rp = str_replace(['Rp.', '.'], '', $_POST['realisasi_keuangan_rp']);
        $output_rencana = str_replace(['Rp.', '.'], '', $_POST['output_rencana']);
        $output_realisasi = str_replace(['Rp.', '.'], '', $_POST['output_realisasi']);
        $nomor_dan_tanggal_pho = $_POST['nomor_dan_tanggal_pho'];
        
        // Data untuk tabel pelaksana
        $pelaksana_nama = $_POST['pelaksana'];
        $pimpinan_direktur = $_POST['pimpinan_direktur'];
        $ppk = $_POST['ppk'];

        // Mulai transaction
        $conn->begin_transaction();
        
        try {
            // Update tabel program_kegiatan
            $update_program = "UPDATE program_kegiatan SET 
                            program_kegiatan = ?,
                            lokasi = ?,
                            latitude = ?,
                            longitude = ?,
                            keterangan = ?,
                            foto = ?
                            WHERE id = ?";
            
            $stmt_program = $conn->prepare($update_program);
            $stmt_program->bind_param("ssssssi", $program_kegiatan, $lokasi, $latitude, $longitude, $keterangan, $foto, $id);
            $stmt_program->execute();
            
            // Update atau insert tabel kontrak
            if ($kontrak) {
                $update_kontrak = "UPDATE kontrak SET 
                                nilai_pagu = ?,
                                nilai_pagu_pergeseran = ?,
                                nilai_kontrak = ?,
                                nomor_tanggal_kontrak = ?,
                                nomor_tanggal_spmk = ?
                                WHERE program_kegiatan_id = ?";
                
                $stmt_kontrak = $conn->prepare($update_kontrak);
                $stmt_kontrak->bind_param("dddssi", $nilai_pagu, $nilai_pagu_pergeseran, $nilai_kontrak, $nomor_tanggal_kontrak, $nomor_tanggal_spmk, $id);
                $stmt_kontrak->execute();
            } else {
                $insert_kontrak = "INSERT INTO kontrak (program_kegiatan_id, nilai_pagu, nilai_pagu_pergeseran, nilai_kontrak, nomor_tanggal_kontrak, nomor_tanggal_spmk) 
                                VALUES (?, ?, ?, ?, ?, ?)";
                
                $stmt_kontrak = $conn->prepare($insert_kontrak);
                $stmt_kontrak->bind_param("idddss", $id, $nilai_pagu, $nilai_pagu_pergeseran, $nilai_kontrak, $nomor_tanggal_kontrak, $nomor_tanggal_spmk);
                $stmt_kontrak->execute();
            }
            
            // Update atau insert tabel waktu_pelaksana
            if ($waktu) {
                $update_waktu = "UPDATE waktu_pelaksana SET 
                               waktu_pelaksana_hari = ?,
                               waktu_pelaksana_awal = ?,
                               waktu_pelaksana_akhir = ?
                               WHERE program_kegiatan_id = ?";
                
                $stmt_waktu = $conn->prepare($update_waktu);
                $stmt_waktu->bind_param("sssi", $waktu_pelaksana_hari, $waktu_pelaksana_awal, $waktu_pelaksana_akhir, $id);
                $stmt_waktu->execute();
            } else {
                $insert_waktu = "INSERT INTO waktu_pelaksana (program_kegiatan_id, waktu_pelaksana_hari, waktu_pelaksana_awal, waktu_pelaksana_akhir) 
                               VALUES (?, ?, ?, ?)";
                
                $stmt_waktu = $conn->prepare($insert_waktu);
                $stmt_waktu->bind_param("isss", $id, $waktu_pelaksana_hari, $waktu_pelaksana_awal, $waktu_pelaksana_akhir);
                $stmt_waktu->execute();
            }
            
            // Update atau insert tabel kinerja
            if ($kinerja) {
                $update_kinerja = "UPDATE kinerja SET 
                                 kemajuan_rencana = ?,
                                 kemajuan_realisasi = ?,
                                 kemajuan_deviasi = ?,
                                 realisasi_keuangan_persentase = ?,
                                 realisasi_keuangan_rp = ?,
                                 output_rencana = ?,
                                 output_realisasi = ?,
                                 nomor_dan_tanggal_pho = ?
                                 WHERE program_kegiatan_id = ?";
                
                $stmt_kinerja = $conn->prepare($update_kinerja);
                $stmt_kinerja->bind_param("iiiiiddsi", $kemajuan_rencana, $kemajuan_realisasi, $kemajuan_deviasi, $realisasi_keuangan_persentase, $realisasi_keuangan_rp, $output_rencana, $output_realisasi, $nomor_dan_tanggal_pho, $id);
                $stmt_kinerja->execute();
            } else {
                $insert_kinerja = "INSERT INTO kinerja (program_kegiatan_id, kemajuan_rencana, kemajuan_realisasi, kemajuan_deviasi, realisasi_keuangan_persentase, realisasi_keuangan_rp, output_rencana, output_realisasi, nomor_dan_tanggal_pho) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_kinerja = $conn->prepare($insert_kinerja);
                $stmt_kinerja->bind_param("iiiiiidds", $id, $kemajuan_rencana, $kemajuan_realisasi, $kemajuan_deviasi, $realisasi_keuangan_persentase, $realisasi_keuangan_rp, $output_rencana, $output_realisasi, $nomor_dan_tanggal_pho);
                $stmt_kinerja->execute();
            }
            
            // Update atau insert tabel pelaksana
            if ($pelaksana) {
                $update_pelaksana = "UPDATE pelaksana SET 
                                  pelaksana = ?,
                                  pimpinan_direktur = ?,
                                  ppk = ?
                                  WHERE program_kegiatan_id = ?";
                
                $stmt_pelaksana = $conn->prepare($update_pelaksana);
                $stmt_pelaksana->bind_param("sssi", $pelaksana_nama, $pimpinan_direktur, $ppk, $id);
                $stmt_pelaksana->execute();
            } else {
                $insert_pelaksana = "INSERT INTO pelaksana (program_kegiatan_id, pelaksana, pimpinan_direktur, ppk) 
                                  VALUES (?, ?, ?, ?)";
                
                $stmt_pelaksana = $conn->prepare($insert_pelaksana);
                $stmt_pelaksana->bind_param("isss", $id, $pelaksana_nama, $pimpinan_direktur, $ppk);
                $stmt_pelaksana->execute();
            }
            
            // Commit transaction
            $conn->commit();
            
            echo "<script>alert('Data berhasil diperbarui!');</script>";
            echo "<script>window.location.href = 'index.php';</script>";
            exit;
            
        } catch (Exception $e) {
            // Rollback transaction jika terjadi error
            $conn->rollback();
            echo "Error: " . $e->getMessage();
        }
    }
} else {
    echo "ID tidak ditemukan!";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Program/Kegiatan</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />
    <!-- Link ke file CSS yang terpisah -->
    <link rel="stylesheet" href="style2.css">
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
</head>
<body>
    <div class="container">
        <h1>Edit Data Program/Kegiatan</h1>
        <form method="POST" enctype="multipart/form-data">
            <!-- DATA PROGRAM KEGIATAN -->
            <h2>Informasi Program</h2>
            <label for="program_kegiatan">Program/Kegiatan:</label>
            <input type="text" name="program_kegiatan" value="<?php echo $program['program_kegiatan']; ?>" required><br>

            <label for="lokasi">Lokasi:</label>
            <input type="text" name="lokasi" value="<?php echo $program['lokasi']; ?>" required><br>

            <label for="latitude">Latitude:</label>
            <input type="text" name="latitude" value="<?php echo $program['latitude']; ?>" required><br>

            <label for="longitude">Longitude:</label>
            <input type="text" name="longitude" value="<?php echo $program['longitude']; ?>" required><br>

            <label for="keterangan">Keterangan:</label>
            <textarea name="keterangan" rows="4" required><?php echo $program['keterangan']; ?></textarea><br>

            <label for="foto">Unggah Foto:</label>
            <input type="file" name="foto" accept="image/*"><br>

            <?php if (!empty($program['foto'])): ?>
            <label>Foto Saat Ini:</label><br>
            <img src="<?php echo $program['foto']; ?>" alt="Foto Program/Kegiatan" style="max-width: 200px; margin-bottom: 10px;"><br>
            <?php endif; ?>

            <!-- DATA KONTRAK -->
            <h2>Informasi Kontrak</h2>
            <label for="nilai_pagu">Nilai Pagu:</label>
            <input type="text" name="nilai_pagu" value="<?php echo $kontrak ? 'Rp. ' . number_format($kontrak['nilai_pagu'], 0, ',', '.') : ''; ?>" required oninput="formatRupiah(this)"><br>

            <label for="nilai_pagu_pergeseran">Nilai Pagu Setelah Pergeseran:</label>
            <input type="text" name="nilai_pagu_pergeseran" value="<?php echo $kontrak ? 'Rp. ' . number_format($kontrak['nilai_pagu_pergeseran'], 0, ',', '.') : ''; ?>" required oninput="formatRupiah(this)"><br>

            <label for="nilai_kontrak">Nilai Kontrak:</label>
            <input type="text" name="nilai_kontrak" value="<?php echo $kontrak ? 'Rp. ' . number_format($kontrak['nilai_kontrak'], 0, ',', '.') : ''; ?>" required oninput="formatRupiah(this)"><br>

            <label for="nomor_tanggal_kontrak">Nomor dan Tanggal Kontrak:</label>
            <input type="text" name="nomor_tanggal_kontrak" value="<?php echo $kontrak ? $kontrak['nomor_tanggal_kontrak'] : ''; ?>" required><br>

            <label for="nomor_tanggal_spmk">Nomor dan Tanggal SPMK:</label>
            <input type="text" name="nomor_tanggal_spmk" value="<?php echo $kontrak ? $kontrak['nomor_tanggal_spmk'] : ''; ?>" required><br>

            <!-- DATA WAKTU PELAKSANA -->
            <h2>Informasi Waktu Pelaksanaan</h2>
            <label for="waktu_pelaksana_hari">Waktu Pelaksana (Hari):</label>
            <input type="text" name="waktu_pelaksana_hari" value="<?php echo $waktu ? $waktu['waktu_pelaksana_hari'] : ''; ?>" required><br>

            <label for="waktu_pelaksana_awal">Tanggal Mulai:</label>
            <input type="date" name="waktu_pelaksana_awal" value="<?php echo $waktu ? $waktu['waktu_pelaksana_awal'] : ''; ?>" required><br>

            <label for="waktu_pelaksana_akhir">Tanggal Selesai:</label>
            <input type="date" name="waktu_pelaksana_akhir" value="<?php echo $waktu ? $waktu['waktu_pelaksana_akhir'] : ''; ?>" required><br>

            <!-- DATA KINERJA -->
            <h2>Informasi Kinerja</h2>
            <label for="kemajuan_rencana">Kemajuan Rencana (%):</label>
            <input type="text" name="kemajuan_rencana" value="<?php echo $kinerja ? $kinerja['kemajuan_rencana'] . '%' : '0%'; ?>" required oninput="formatPersen(this)"><br>

            <label for="kemajuan_realisasi">Kemajuan Realisasi (%):</label>
            <input type="text" name="kemajuan_realisasi" value="<?php echo $kinerja ? $kinerja['kemajuan_realisasi'] . '%' : '0%'; ?>" required oninput="formatPersen(this)"><br>

            <label for="kemajuan_deviasi">Kemajuan Deviasi (%):</label>
            <input type="text" name="kemajuan_deviasi" value="<?php echo $kinerja ? $kinerja['kemajuan_deviasi'] . '%' : '0%'; ?>" required oninput="formatPersen(this)"><br>

            <label for="realisasi_keuangan_persentase">Realisasi Keuangan (%):</label>
            <input type="text" name="realisasi_keuangan_persentase" value="<?php echo $kinerja ? $kinerja['realisasi_keuangan_persentase'] . '%' : '0%'; ?>" required oninput="formatPersen(this)"><br>

            <label for="realisasi_keuangan_rp">Realisasi Keuangan (Rp):</label>
            <input type="text" name="realisasi_keuangan_rp" value="<?php echo $kinerja ? 'Rp. ' . number_format($kinerja['realisasi_keuangan_rp'], 0, ',', '.') : 'Rp. 0'; ?>" required oninput="formatRupiah(this)"><br>

            <label for="output_rencana">Output Rencana:</label>
            <input type="text" name="output_rencana" value="<?php echo $kinerja ? 'Rp. ' . number_format($kinerja['output_rencana'], 0, ',', '.') : 'Rp. 0'; ?>" required oninput="formatRupiah(this)"><br>

            <label for="output_realisasi">Output Realisasi:</label>
            <input type="text" name="output_realisasi" value="<?php echo $kinerja ? 'Rp. ' . number_format($kinerja['output_realisasi'], 0, ',', '.') : 'Rp. 0'; ?>" required oninput="formatRupiah(this)"><br>

            <label for="nomor_dan_tanggal_pho">Nomor dan Tanggal PHO:</label>
            <input type="text" name="nomor_dan_tanggal_pho" value="<?php echo $kinerja ? $kinerja['nomor_dan_tanggal_pho'] : ''; ?>" required><br>

            <!-- DATA PELAKSANA -->
            <h2>Informasi Pelaksana</h2>
            <label for="pelaksana">Pelaksana:</label>
            <input type="text" name="pelaksana" value="<?php echo $pelaksana ? $pelaksana['pelaksana'] : ''; ?>" required><br>

            <label for="pimpinan_direktur">Pimpinan/Direktur:</label>
            <input type="text" name="pimpinan_direktur" value="<?php echo $pelaksana ? $pelaksana['pimpinan_direktur'] : ''; ?>" required><br>

            <label for="ppk">PPK:</label>
            <input type="text" name="ppk" value="<?php echo $pelaksana ? $pelaksana['ppk'] : ''; ?>" required><br>

            <div class="form-actions">
                <input type="submit" value="Perbarui Data" class="submit-btn">
                <a href="index.php" class="kembali-btn">Kembali ke Menu Utama</a>
            </div>
        </form>
    </div>
</body>
</html>