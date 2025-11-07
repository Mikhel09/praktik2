<?php
include 'db.php'; // include koneksi database

// Ambil filter tahun dari parameter GET jika ada
$tahun_filter = isset($_GET['tahun']) ? $_GET['tahun'] : '';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Menampilkan 10 baris per halaman
$offset = ($page - 1) * $limit; // Menghitung offset untuk query

// Query untuk mengambil tahun-tahun yang ada di database
$tahun_query = "SELECT DISTINCT YEAR(waktu_pelaksana_awal) AS tahun FROM waktu_pelaksana ORDER BY tahun DESC";
$tahun_result = $conn->query($tahun_query);
$tahun_options = [];

if ($tahun_result->num_rows > 0) {
    while ($row = $tahun_result->fetch_assoc()) {
        $tahun_options[] = $row['tahun']; // Menyimpan tahun ke dalam array
}
}

// Query SQL dengan filter berdasarkan tahun
$sql = "SELECT 
            pk.id AS program_id,
            pk.program_kegiatan,
            pk.lokasi,
            pk.latitude,
            pk.longitude,
            pk.keterangan,
            pk.foto,

            k.nilai_pagu,
            k.nilai_pagu_pergeseran,
            k.nilai_kontrak,
            k.nomor_tanggal_kontrak,
            k.nomor_tanggal_spmk,

            wp.waktu_pelaksana_hari,
            wp.waktu_pelaksana_awal,
            wp.waktu_pelaksana_akhir,

            ki.kemajuan_rencana,
            ki.kemajuan_realisasi,
            ki.kemajuan_deviasi,
            ki.realisasi_keuangan_persentase,
            ki.realisasi_keuangan_rp,
            ki.output_rencana,
            ki.output_realisasi,
            ki.nomor_dan_tanggal_pho,

            p.pelaksana,
            p.pimpinan_direktur,
            p.ppk

        FROM program_kegiatan pk
        LEFT JOIN kontrak k ON pk.id = k.program_kegiatan_id
        LEFT JOIN waktu_pelaksana wp ON pk.id = wp.program_kegiatan_id
        LEFT JOIN kinerja ki ON pk.id = ki.program_kegiatan_id
        LEFT JOIN pelaksana p ON pk.id = p.program_kegiatan_id";

if ($tahun_filter) {
    // Jika ada filter tahun, tambahkan kondisi WHERE untuk memilih berdasarkan tahun
    $sql .= " WHERE YEAR(waktu_pelaksana_awal) = '$tahun_filter'";
}

$sql .= " LIMIT $limit OFFSET $offset";


$result = $conn->query($sql);

$locations = [];
if ($result->num_rows > 0) {
    // Ambil data lokasi
    while ($row = $result->fetch_assoc()) {
        $locations[] = $row;
    }
} else {
    echo "0 hasil";
}

$total_query = "SELECT COUNT(*) AS total FROM program_kegiatan pk 
                LEFT JOIN waktu_pelaksana wp ON pk.id = wp.program_kegiatan_id";
if ($tahun_filter) {
    $total_query .= " WHERE YEAR(wp.waktu_pelaksana_awal) = '$tahun_filter'";
}

$total_result = $conn->query($total_query);
$total_row = $total_result->fetch_assoc();
$total_rows = $total_row['total'];
$total_pages = ceil($total_rows / $limit); // Menghitung jumlah total halaman

?>



<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LAPORAN MONITORING DAN EVALUASI KEGIATAN</title>
    <!-- Link ke Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />
    <!-- Link ke file CSS yang terpisah -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <!-- Menambahkan logo -->
    <img src="https://png.pngtree.com/png-vector/20221126/ourmid/pngtree-logo-pupr-ministry-of-public-works-and-public-housing-png-image_6480882.png" alt="Logo PUPR">
</header>
<h1>DINAS PEKERJAAN UMUM DAN PENATAAN RUANG BANGKA SELATAN</h1><br>

<form method="GET" action="" class="filter-form">
    <label for="tahun">Pilih Tahun:</label>
    <select name="tahun" id="tahun">
        <option value="">Semua Tahun</option>
        <?php foreach ($tahun_options as $tahun): ?>
            <option value="<?php echo $tahun; ?>" <?php if ($tahun_filter == $tahun) echo 'selected'; ?>><?php echo $tahun; ?></option>
        <?php endforeach; ?>
    </select>
    <input type="submit" value="Filter">
</form>
<!-- Tabel data program/kegiatan -->
<table>
    <thead>
        <tr>
            
            <th>Program/Kegiatan</th>
            <th>Nilai Pagu</th>
            <th>Nilai Pagu Setelah Pergeseran</th>
            <th>Nilai Kontrak</th>
            <th>Nomor dan Tanggal Kontrak</th>
            <th>Nomor dan Tanggal SPMK</th>
            <th colspan="3">Waktu Pelaksana</th>
            <th colspan="3">Kemajuan Pekerjaan</th>
            <th colspan="2">Realisasi Keuangan</th>
            <th>Pelaksana</th>
            <th>Pimpinan/Direktur</th>
            <th>PPK</th>
            <th colspan="2">Output</th>
            <th>Nomor dan Tanggal PHO</th>
            <th>Lokasi</th>
            <th>Keterangan</th>
            <th>Lihat Foto</th>
            <th>Lihat Peta</th>
            <th>Edit Data</th>
            <th>Hapus Data</th>
        </tr>
        <tr>
            
            
            <th></th> <!-- Untuk Program/Kegiatan -->
            <th></th> <!-- Untuk Nilai Pagu -->
            <th></th> <!-- Untuk Nilai Pagu Setelah Pergeseran -->
            <th></th> <!-- Untuk Nilai Kontrak -->
            <th></th> <!-- Untuk Nomor dan Tanggal Kontrak -->
            <th></th> <!-- Untuk Nomor dan Tanggal SPMK -->
            <th>Hari</th> <!-- Label untuk Waktu Pelaksana Hari -->
            <th>Awal</th> <!-- Label untuk Waktu Pelaksana Awal -->
            <th>Akhir</th> <!-- Label untuk Waktu Pelaksana Akhir -->
            <th>Rencana</th> <!-- Label untuk Kemajuan Pekerjaan Rencana -->
            <th>Realisasi</th> <!-- Label untuk Kemajuan Pekerjaan Realisasi -->
            <th>Deviasi</th> <!-- Label untuk Kemajuan Pekerjaan Deviasi -->
            <th>%</th> <!-- Label untuk Realisasi Keuangan Persentase -->
            <th>Rp</th> <!-- Label untuk Realisasi Keuangan dalam Rupiah -->
            <th></th> <!-- Untuk Pelaksana -->
            <th></th> <!-- Untuk Pimpinan/Direktur -->
            <th></th> <!-- Untuk PPK -->
            <th>Rencana</th> <!-- Label untuk Output Rencana -->
            <th>Realisasi</th> <!-- Label untuk Output Realisasi -->
            <th></th> <!-- Untuk Nomor dan Tanggal PHO -->
            <th></th> <!-- Untuk Lokasi -->
            <th></th>
            <th></th>
            <th></th> <!-- Untuk Lihat Peta -->
            <th></th> <!-- Untuk Edit Data -->
            <th></th> <!-- Untuk Hapus Data -->
        </tr>
    </thead>
    <tbody>
        <?php foreach ($locations as $location): ?>
        <tr>
            
            <td><?php echo $location['program_kegiatan']; ?></td>
            <td><?php echo "Rp " . number_format($location['nilai_pagu'], 0, ',', '.'); ?></td>
            <td><?php echo "Rp " . number_format($location['nilai_pagu_pergeseran'], 0, ',', '.'); ?></td>
            <td><?php echo "Rp " . number_format($location['nilai_kontrak'], 0, ',', '.'); ?></td>
            <td><?php echo $location['nomor_tanggal_kontrak']; ?></td>
            <td><?php echo $location['nomor_tanggal_spmk']; ?></td>
            <td><?php echo $location['waktu_pelaksana_hari']; ?></td>
            <td><?php echo $location['waktu_pelaksana_awal']; ?></td>
            <td><?php echo $location['waktu_pelaksana_akhir']; ?></td>
            <td><?php echo $location['kemajuan_rencana'] . '%'; ?></td>
            <td><?php echo $location['kemajuan_realisasi'] . '%'; ?></td>
            <td><?php echo $location['kemajuan_deviasi'] . '%'; ?></td>
            <td><?php echo $location['realisasi_keuangan_persentase'] . '%'; ?></td>
            <td><?php echo "Rp " . number_format($location['realisasi_keuangan_rp'], 0, ',', '.'); ?></td>
            <td><?php echo $location['pelaksana']; ?></td>
            <td><?php echo $location['pimpinan_direktur']; ?></td>
            <td><?php echo $location['ppk']; ?></td>
            <td><?php echo "Rp " . number_format($location['output_rencana'], 0, ',', '.'); ?></td>
            <td><?php echo "Rp " . number_format($location['output_realisasi'], 0, ',', '.'); ?></td>
            <td><?php echo $location['nomor_dan_tanggal_pho']; ?></td>
            <td><?php echo $location['lokasi']; ?></td>
            <td><?php echo $location['keterangan']; ?></td>
            <td>
                <?php if (!empty($location['foto'])): ?>
                    <a href="<?php echo $location['foto']; ?>" target="_blank">Lihat Foto</a>
                <?php else: ?>
                    Tidak Ada Foto
                <?php endif; ?>
            </td>
            <td>
                <button onclick="showPopup(<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>)">
                    Lihat Peta
                </button>
            </td>
            <td>
                <a href="edit_data.php?id=<?php echo $location['program_id']; ?>" class="edit-btn">Edit Data</a>
            </td>
            <td>
                <a href="hapus_data.php?id=<?php echo $location['program_id']; ?>" class="hapus-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">Hapus Data</a>

            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<div class="pagination">
    <?php if ($page > 1): ?>
        <a href="?page=1&tahun=<?php echo $tahun_filter; ?>">First</a>
        <a href="?page=<?php echo $page - 1; ?>&tahun=<?php echo $tahun_filter; ?>">Prev</a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>&tahun=<?php echo $tahun_filter; ?>" <?php if ($i == $page) echo 'class="active"'; ?>><?php echo $i; ?></a>
    <?php endfor; ?>

    <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>&tahun=<?php echo $tahun_filter; ?>">Next</a>
        <a href="?page=<?php echo $total_pages; ?>&tahun=<?php echo $tahun_filter; ?>">Last</a>
    <?php endif; ?>
</div>
<a href="tambah_data.php" class="tambah-data-btn">Tambah Data</a>




<!-- Popup untuk peta -->
<div class="popup-overlay" id="popup-overlay" onclick="closePopup()"></div>
<div id="map" style="width: 100%; height: 400px;"></div>
<div class="popup-container" id="popup-container">
    <div id="popup-map"></div>
    <button onclick="closePopup()">Tutup</button>
</div>

<!-- Link ke Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>

<script>

var popupMap = null; // Variabel global untuk peta

// Fungsi untuk menampilkan popup dengan peta
function showPopup(lat, lng) {
    // Tampilkan overlay dan popup
    document.getElementById('popup-overlay').classList.add('active');
    document.getElementById('popup-container').classList.add('active');

    // Hapus peta sebelumnya (jika ada)
    if (popupMap) {
        popupMap.remove(); // Hapus peta sebelumnya
    }

    // Inisialisasi peta dalam popup
    popupMap = L.map('popup-map').setView([lat, lng], 15);

    // Tambahkan layer peta (tile layer)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(popupMap);

    // Tambahkan marker pada peta popup
    L.marker([lat, lng]).addTo(popupMap).bindPopup("Koordinat: " + lat + ", " + lng).openPopup();
}

// Fungsi untuk menutup popup
function closePopup() {
    document.getElementById('popup-overlay').classList.remove('active');
    document.getElementById('popup-container').classList.remove('active');
    
    // Hapus elemen peta sebelumnya
    if (popupMap) {
        popupMap.remove(); // Menghapus peta yang ada untuk membebaskan memori
        popupMap = null;   // Mengatur variabel peta menjadi null
    }
}

function formatRupiah($nilai) {
    return 'Rp. ' . number_format($nilai, 0, ',', '.');
}

</script>

</body>
</html>
