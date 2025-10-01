<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Izinkan akses dari mana saja (Untuk testing. Di produksi, ganti dengan domain Anda)

include '../admin/config.php';

// Ambil 3 berita terbaru, diurutkan berdasarkan tanggal dan ID (terbaru di atas)
$sql = "SELECT judul, isi, gambar, tanggal FROM berita ORDER BY tanggal DESC, id DESC LIMIT 3";
$result = $conn->query($sql);

$news_array = array();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Format tanggal menjadi format Indonesia yang lebih mudah dibaca
        $date_formatted = date("d F Y", strtotime($row['tanggal']));
        
        // Buat objek berita
        $news_item = array(
            'judul' => $row['judul'],
            'isi_singkat' => substr(strip_tags($row['isi']), 0, 150) . '...', // Mengambil 150 karakter pertama
            'gambar_url' => '../images/' . $row['gambar'], // Sesuaikan dengan path folder images
            'tanggal' => $date_formatted
        );
        $news_array[] = $news_item;
    }
}

$conn->close();

// Keluarkan data dalam format JSON
echo json_encode($news_array);
?>
