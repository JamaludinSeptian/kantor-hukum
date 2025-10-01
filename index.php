<?php
// =====================================================================
// FILE INI BERFUNGSI SEBAGAI ROUTER UNTUK MENGATUR TAMPILAN HALAMAN
// =====================================================================

// Sertakan file koneksi database. Pastikan path ini benar
// Asumsi: admin/config.php berada satu level di bawah index.php
include 'admin/config.php'; 

// ---------------------------------------------------------------------
// FUNGSI UTAMA UNTUK MENGAMBIL DATA BERITA DARI DATABASE
// ---------------------------------------------------------------------
function get_news($conn, $limit = 3, $id = null) {
    // Menghindari SQL Injection
    $news_data = [];
    $sql = "SELECT id, judul, isi, gambar, tanggal FROM berita ORDER BY tanggal DESC, id DESC";
    
    if ($id) {
        $id = $conn->real_escape_string($id);
        $sql = "SELECT id, judul, isi, gambar, tanggal FROM berita WHERE id = '$id'";
    } elseif ($limit > 0) {
        $sql .= " LIMIT $limit";
    }

    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $news_data[] = $row;
        }
    }
    return $news_data;
}

// ---------------------------------------------------------------------
// FUNGSI GENERATOR HTML UNTUK TAMPILAN BERITA TUNGGAL (DETAIL)
// ---------------------------------------------------------------------
function generate_single_news_html($news) {
    $formatted_date = date("d F Y", strtotime($news['tanggal']));
    $image_url = 'images/' . $news['gambar'];
    
    // Menggunakan heredoc untuk struktur HTML yang bersih
    return <<<HTML
    <section id="single-news" class="py-16 md:py-24 bg-gray-50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <a href="index.php?view=all" class="text-blue-600 hover:text-blue-800 font-semibold mb-6 inline-flex items-center">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                Kembali ke Semua Berita
            </a>
            <div class="bg-white p-6 md:p-10 rounded-xl shadow-2xl">
                <h1 class="text-4xl font-extrabold text-blue-900 mb-4">{$news['judul']}</h1>
                <p class="text-sm text-gray-500 mb-6 flex items-center">
                    <i data-lucide="calendar-days" class="w-4 h-4 mr-2"></i>
                    Dipublikasikan pada: {$formatted_date}
                </p>
                <img src="{$image_url}" 
                    alt="Gambar Berita: {$news['judul']}" 
                    class="w-full h-auto max-h-[400px] object-cover rounded-xl mb-8 shadow-md" 
                    onerror="this.onerror=null; this.src='https://placehold.co/900x400/cccccc/333333?text=Gambar+Berita+Tidak+Ditemukan';"
                >
                <div class="text-gray-800 leading-relaxed space-y-4">
                    <!-- Isi Berita Diletakkan di sini -->
                    {$news['isi']}
                </div>
            </div>
        </div>
    </section>
HTML;
}

// ---------------------------------------------------------------------
// FUNGSI GENERATOR HTML UNTUK TAMPILAN SEMUA BERITA (ARCHIVE)
// ---------------------------------------------------------------------
function generate_all_news_html($news_list) {
    $cards = '';
    if (empty($news_list)) {
        $cards = '<div class="text-center md:col-span-3 py-10"><p class="text-lg text-gray-500">Belum ada berita yang diarsipkan.</p></div>';
    } else {
        foreach ($news_list as $news) {
            $formatted_date = date("d F Y", strtotime($news['tanggal']));
            $short_content = substr(strip_tags($news['isi']), 0, 150) . '...';
            $image_url = 'images/' . $news['gambar'];
            $detail_link = "index.php?id={$news['id']}";

            $cards .= <<<HTML
                <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-yellow-500 transition duration-300 card-hover">
                    <img src="{$image_url}" 
                        alt="Gambar Berita: {$news['judul']}" 
                        class="w-full h-40 object-cover rounded-md mb-4" 
                        onerror="this.onerror=null; this.src='https://placehold.co/400x160/cccccc/333333?text=Gambar+Berita+Tidak+Ditemukan';"
                    >
                    <p class="text-xs text-gray-500 mb-2 flex items-center">
                        <i data-lucide="calendar-days" class="w-4 h-4 mr-1"></i>
                        {$formatted_date}
                    </p>
                    <h3 class="text-xl font-bold text-blue-900 mb-3">{$news['judul']}</h3>
                    <p class="text-gray-700 text-sm mb-4">{$short_content}</p>
                    <a href="{$detail_link}" class="text-blue-600 hover:text-blue-800 font-medium text-sm">Baca Selengkapnya &rarr;</a>
                </div>
            HTML;
        }
        $cards = "<div class='grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8'>{$cards}</div>";
    }

    return <<<HTML
    <section id="all-news" class="py-16 md:py-24 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="section-title text-3xl font-bold text-blue-900 mb-12">Semua Arsip Berita</h2>
            {$cards}
            <div class="mt-12 text-center">
                 <a href="index.php" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center justify-center">
                    <i data-lucide="home" class="w-4 h-4 mr-2"></i>
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </section>
HTML;
}

// ---------------------------------------------------------------------
// LOGIKA ROUTER
// ---------------------------------------------------------------------

$view = $_GET['view'] ?? 'home';
$news_id = $_GET['id'] ?? null;
$main_content = '';

if ($news_id) {
    $news_item = get_news($conn, 0, $news_id);
    if (!empty($news_item)) {
        $main_content = generate_single_news_html($news_item[0]);
        $view = 'single';
    } else {
        $main_content = '<div class="text-center py-20 bg-gray-50 min-h-screen"><h1 class="text-4xl font-bold text-red-600">404</h1><p class="text-lg text-gray-600">Berita tidak ditemukan.</p><p><a href="index.php" class="text-blue-600 hover:text-blue-800 mt-4 inline-block">Kembali ke Beranda</a></p></div>';
        $view = 'error';
    }
} elseif ($view === 'all') {
    $news_list = get_news($conn, 0); 
    $main_content = generate_all_news_html($news_list);
} else {
    // Tampilan Home: Ambil 3 berita terbaru
    $news_data = get_news($conn, 3);
}

// Tutup koneksi (di sini atau di akhir file, tergantung kebutuhan)
// $conn->close(); // Ditutup setelah semua pengambilan data selesai

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kantor Hukum Wandoyo, S.H., M.H. - Profesional Advokat & Konsultan Hukum</title>
    <!-- Memuat Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Memuat Lucide Icons untuk estetika -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <!-- Memuat Custom CSS -->
    <link rel="stylesheet" href="styles.css">
    <style>
        /* CSS yang harus ada di <style> jika tidak menggunakan file styles.css terpisah */
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        .hero-bg {
            background-image: url('images/background.png');
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .hero-overlay {
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(2px);
        }
        .section-title {
            position: relative;
            padding-bottom: 0.5rem;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background-color: #1e3a8a; /* Blue-900 */
            border-radius: 9999px;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="text-gray-800">

    <!-- Navbar -->
    <nav class="sticky top-0 z-50 bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex-shrink-0 flex items-center">
                    <span class="text-sm sm:text-2xl font-extrabold text-blue-900">WANDOYO LAW FIRM</span>
                </div>
                <div class="hidden sm:ml-6 sm:flex sm:space-x-8">
                    <a href="index.php#home" class="text-gray-900 hover:text-blue-900 inline-flex items-center px-1 pt-1 text-sm font-medium transition duration-150 ease-in-out">Beranda</a>
                    <a href="index.php#tentang" class="text-gray-500 hover:text-blue-900 inline-flex items-center px-1 pt-1 text-sm font-medium transition duration-150 ease-in-out">Tentang Kami</a>
                    <a href="index.php#layanan" class="text-gray-500 hover:text-blue-900 inline-flex items-center px-1 pt-1 text-sm font-medium transition duration-150 ease-in-out">Layanan</a>
                    <a href="index.php?view=all" class="text-gray-500 hover:text-blue-900 inline-flex items-center px-1 pt-1 text-sm font-medium transition duration-150 ease-in-out">Berita</a>
                    <a href="index.php#tim" class="text-gray-500 hover:text-blue-900 inline-flex items-center px-1 pt-1 text-sm font-medium transition duration-150 ease-in-out">Tim Kami</a>
                    <a href="index.php#kontak" class="text-gray-500 hover:text-blue-900 inline-flex items-center px-1 pt-1 text-sm font-medium transition duration-150 ease-in-out">Kontak</a>
                </div>
                <div class="-mr-2 flex items-center sm:hidden">
                    <button id="mobile-menu-btn" type="button" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500" aria-controls="mobile-menu" aria-expanded="false">
                        <span class="sr-only">Open main menu</span>
                        <i data-lucide="menu" class="h-6 w-6"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="sm:hidden" id="mobile-menu" style="display: none;">
            <div class="pt-2 pb-3 space-y-1">
                <a href="index.php#home" class="block pl-3 pr-4 py-2 border-l-4 border-blue-500 text-base font-medium text-blue-700 bg-blue-50">Beranda</a>
                <a href="index.php#tentang" class="block pl-3 pr-4 py-2 text-base font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-800">Tentang Kami</a>
                <a href="index.php#layanan" class="block pl-3 pr-4 py-2 text-base font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-800">Layanan</a>
                <a href="index.php?view=all" class="block pl-3 pr-4 py-2 text-base font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-800">Berita</a>
                <a href="index.php#tim" class="block pl-3 pr-4 py-2 text-base font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-800">Tim Kami</a>
                <a href="index.php#kontak" class="block pl-3 pr-4 py-2 text-base font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-800">Kontak</a>
            </div>
        </div>
    </nav>

    <!-- CONTENT SECTIONS (ROUTER OUTPUT) -->
    <?php if ($view === 'single' || $view === 'all' || $view === 'error'): ?>
        <!-- Tampilkan konten dinamis (Detail Berita atau Semua Berita) -->
        <main class="min-h-screen">
            <?php echo $main_content; ?>
        </main>
    <?php else: ?>
        <!-- Tampilkan Halaman Beranda Penuh (Home) -->
        
        <!-- Hero Section -->
        <section id="home" class="hero-bg h-screen flex items-center justify-center">
            <div class="hero-overlay absolute inset-0"></div>
            <div class="text-center p-8 max-w-4xl z-10">
                <div class="mb-4">
                    <i data-lucide="scale" class="w-16 h-16 mx-auto text-yellow-400"></i>
                </div>
                <h1 class="text-5xl md:text-7xl font-extrabold text-white mb-4 leading-tight">
                    KANTOR HUKUM <span class="text-red-500">WANDOYO, S.H., M.H.</span>
                </h1>
                <p class="text-xl md:text-2xl text-gray-200 font-light mb-8">
                    Profesional Advokat & Konsultan Hukum. Amanah dan Profesional dalam Pelayanan.
                </p>
                <div class="flex flex-col space-y-4 sm:flex-row sm:space-y-0 sm:space-x-4 justify-center items-center">
                    <a href="#layanan" class="w-full sm:w-auto bg-blue-700 hover:bg-blue-800 text-white font-bold py-3 px-8 rounded-full shadow-lg transition duration-300 ease-in-out transform hover:scale-105">
                        Lihat Layanan Kami
                    </a>
                    <a href="#kontak" class="w-full sm:w-auto text-white border border-white hover:bg-white hover:text-blue-700 font-bold py-3 px-8 rounded-full transition duration-300 ease-in-out transform hover:scale-105">
                        Hubungi Kami
                    </a>
                </div>
            </div>
        </section>

        <!-- Tentang Kami Section -->
        <section id="tentang" class="py-16 md:py-24 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="section-title text-3xl font-bold text-blue-900 mb-12">Tentang Kami</h2>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                    <div>
                        <h3 class="text-2xl font-semibold text-gray-900 mb-4">Salam Kenal</h3>
                        <p class="text-gray-700 mb-6 leading-relaxed">
                            Secara legalitas, <b>Kantor Hukum Wandoyo, S.H., M.H.</b> memiliki kewenangan penuh untuk memberikan jasa pelayanan hukum, didukung oleh Akta Nomor 44 Tanggal 23 Juli 2025 dan legalitas resmi melalui Surat Keterangan Terdaftar Nomor: AHU-0001247-AH.01.18 Tahun 2025 dari Kementerian Hukum dan HAM Republik Indonesia. Secara personal, Bapak Wandoyo telah melayani secara profesional sebagai advokat sejak <b>Maret 2016</b>.
                        </p>
                        <div class="space-y-4">
                            <div class="flex items-start space-x-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mt-1 flex-shrink-0"></i>
                                <p class="text-gray-700"><strong class="font-semibold">Inovator Hukum:</strong> Menyediakan solusi hukum dengan pendekatan profesional dan kreatif.</p>
                            </div>
                            <div class="flex items-start space-x-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mt-1 flex-shrink-0"></i>
                                <p class="text-gray-700"><strong class="font-semibold">Penyedia Keadilan:</strong> Mempermudah akses keadilan bagi setiap orang, termasuk layanan pro bono.</p>
                            </div>
                            <div class="flex items-start space-x-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-blue-600 mt-1 flex-shrink-0"></i>
                                <p class="text-gray-700"><strong class="font-semibold">Standar Profesional:</strong> Bekerja berdasarkan standar profesional yang tinggi, bukan berdasarkan standar upah.</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-center lg:justify-end">
                        <img src="images/wandoyo.png" alt="Foto Pimpinan Kantor Hukum Wandoyo" class="rounded-lg shadow-xl object-cover">
                    </div>
                </div>

                <div class="mt-16 pt-12 border-t border-gray-200">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                        <div>
                            <h3 class="text-2xl font-semibold text-blue-900 mb-6">Visi Kami</h3>
                            <ul class="space-y-4">
                                <li class="flex items-start">
                                    <span class="text-blue-600 font-bold text-lg mr-3 mt-1">01.</span>
                                    <p class="text-gray-700">Menciptakan sistem hukum yang <b>transparan</b> dan dapat diakses oleh seluruh lapisan masyarakat tanpa terkecuali.</p>
                                </li>
                                <li class="flex items-start">
                                    <span class="text-blue-600 font-bold text-lg mr-3 mt-1">02.</span>
                                    <p class="text-gray-700">Menjadi pelopor dalam pengembangan layanan hukum berbasis <b>inovasi</b> yang berkelanjutan dan berorientasi pada keadilan.</p>
                                </li>
                                <li class="flex items-start">
                                    <span class="text-blue-600 font-bold text-lg mr-3 mt-1">03.</span>
                                    <p class="text-gray-700">Mengantarkan setiap pencari keadilan menuju solusi hukum terbaik yang membawa rasa aman dan perlindungan.</p>
                                </li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="text-2xl font-semibold text-blue-900 mb-6">Misi Kami</h3>
                            <ul class="space-y-4">
                                <li class="flex items-start">
                                    <i data-lucide="handshake" class="w-5 h-5 text-yellow-600 mt-1 mr-3 flex-shrink-0"></i>
                                    <p class="text-gray-700"><strong class="font-semibold">Keadilan untuk Semua:</strong> Menyediakan layanan hukum yang adil dan setara, termasuk kerja pro bono.</p>
                                </li>
                                <li class="flex items-start">
                                    <i data-lucide="briefcase" class="w-5 h-5 text-yellow-600 mt-1 mr-3 flex-shrink-0"></i>
                                    <p class="text-gray-700"><strong class="font-semibold">Pelayanan Menyeluruh:</strong> Memberikan layanan komprehensif (konsultasi, litigasi, dan non-litigasi).</p>
                                </li>
                                <li class="flex items-start">
                                    <i data-lucide="award" class="w-5 h-5 text-yellow-600 mt-1 mr-3 flex-shrink-0"></i>
                                    <p class="text-gray-700"><strong class="font-semibold">Kualitas Unggul:</strong> Memastikan setiap layanan memenuhi standar kualitas tinggi dengan tim profesional.</p>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Update Berita (HOME: Menampilkan 3 Berita Terbaru) -->
        <section id="berita" class="py-16 md:py-24 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="section-title text-3xl font-bold text-blue-900 mb-12">Update Berita Terbaru</h2>
                
                <div id="news-container" class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <?php if (!empty($news_data)): ?>
                        <?php foreach ($news_data as $news): 
                            $formatted_date = date("d F Y", strtotime($news['tanggal']));
                            $short_content = substr(strip_tags($news['isi']), 0, 150) . '...';
                            $image_url = 'images/' . $news['gambar'];
                            $detail_link = "index.php?id={$news['id']}";
                        ?>
                            <div class="bg-white p-6 rounded-xl shadow-lg border-t-4 border-yellow-500 transition duration-300 card-hover cursor-pointer">
                                <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                    alt="Gambar Berita: <?php echo htmlspecialchars($news['judul']); ?>" 
                                    class="w-full h-40 object-cover rounded-md mb-4" 
                                    onerror="this.onerror=null; this.src='https://placehold.co/400x160/cccccc/333333?text=Gambar+Berita+Tidak+Ditemukan';"
                                >
                                <p class="text-xs text-gray-500 mb-2 flex items-center">
                                    <i data-lucide="calendar-days" class="w-4 h-4 mr-1"></i>
                                    <?php echo $formatted_date; ?>
                                </p>
                                <h3 class="text-xl font-bold text-blue-900 mb-3"><?php echo htmlspecialchars($news['judul']); ?></h3>
                                <p class="text-gray-700 text-sm mb-4"><?php echo htmlspecialchars($short_content); ?></p>
                                <a href="<?php echo $detail_link; ?>" class="text-blue-600 hover:text-blue-800 font-medium text-sm">Baca Selengkapnya &rarr;</a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center md:col-span-3 bg-red-100 p-4 rounded-lg">
                            <p class="text-red-700 font-semibold mb-2">Gagal memuat berita atau tidak ada berita ditemukan.</p>
                            <p class="text-sm text-red-600">Pastikan 1) Server PHP/MySQL sudah berjalan, 2) Konfigurasi di admin/config.php benar, dan 3) Sudah ada data di tabel 'berita'.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mt-12 text-center">
                    <a href="index.php?view=all" class="bg-blue-700 hover:bg-blue-800 text-white font-bold py-3 px-6 rounded-full shadow-md transition duration-300">
                        Baca Semua Berita
                    </a>
                </div>
            </div>
        </section>
        
        <!-- Layanan Section -->
        <section id="layanan" class="py-16 md:py-24 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="section-title text-3xl font-bold text-blue-900 mb-12">Ruang Lingkup Layanan</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    
                    <div class="bg-gray-50 p-6 rounded-xl shadow-lg border border-gray-100 card-hover transition duration-300">
                        <i data-lucide="building-2" class="w-8 h-8 text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3 text-gray-900">Hukum Perusahaan & Bisnis</h3>
                        <ul class="text-gray-600 space-y-2 text-sm">
                            <li class="flex items-start"><i data-lucide="briefcase" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Tata Kelola Perusahaan & Kepatuhan Regulasi.</span></li>
                            <li class="flex items-start"><i data-lucide="clipboard-list" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Kontrak Bisnis (Penyusunan, Peninjauan, Negosiasi).</span></li>
                            <li class="flex items-start"><i data-lucide="megaphone" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Sengketa Usaha (Mediasi, Arbitrase, Litigasi).</span></li>
                        </ul>
                    </div>
                    <div class="bg-gray-50 p-6 rounded-xl shadow-lg border border-gray-100 card-hover transition duration-300">
                        <i data-lucide="gavel" class="w-8 h-8 text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3 text-gray-900">Layanan Litigasi (Pengadilan)</h3>
                        <ul class="text-gray-600 space-y-2 text-sm">
                            <li class="flex items-start"><i data-lucide="user-check" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Representasi Hukum dalam Gugatan/Pembelaan.</span></li>
                            <li class="flex items-start"><i data-lucide="shield-check" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Perlindungan Hak (Pidana, Perdata, PTUN).</span></li>
                            <li class="flex items-start"><i data-lucide="file-text" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Penyusunan Dokumen Litigasi.</span></li>
                        </ul>
                    </div>
                    <div class="bg-gray-50 p-6 rounded-xl shadow-lg border border-gray-100 card-hover transition duration-300">
                        <i data-lucide="users" class="w-8 h-8 text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3 text-gray-900">Layanan Non-Litigasi</h3>
                        <ul class="text-gray-600 space-y-2 text-sm">
                            <li class="flex items-start"><i data-lucide="message-square-text" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Negosiasi Profesional.</span></li>
                            <li class="flex items-start"><i data-lucide="git-merge" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Mediasi dan Arbitrasi Sengketa.</span></li>
                            <li class="flex items-start"><i data-lucide="file-type" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Pendampingan & Legal Drafting (Non-Sengketa).</span></li>
                        </ul>
                    </div>
                    <div class="bg-gray-50 p-6 rounded-xl shadow-lg border border-gray-100 card-hover transition duration-300">
                        <i data-lucide="factory" class="w-8 h-8 text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3 text-gray-900">Hukum Ketenagakerjaan</h3>
                        <ul class="text-gray-600 space-y-2 text-sm">
                            <li class="flex items-start"><i data-lucide="file-badge" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Penyusunan dan Peninjauan Kontrak Kerja.</span></li>
                            <li class="flex items-start"><i data-lucide="x-circle" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Perselisihan Perburuhan (PHI, PHK).</span></li>
                            <li class="flex items-start"><i data-lucide="wallet" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Perhitungan Hak-Hak Ketenagakerjaan (Pesangon, dll).</span></li>
                        </ul>
                    </div>
                    <div class="bg-gray-50 p-6 rounded-xl shadow-lg border border-gray-100 card-hover transition duration-300">
                        <i data-lucide="book-open-check" class="w-8 h-8 text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3 text-gray-900">Opini & Ulasan Hukum</h3>
                        <ul class="text-gray-600 space-y-2 text-sm">
                            <li class="flex items-start"><i data-lucide="lightbulb" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Legal Opinion (Interpretasi Hukum).</span></li>
                            <li class="flex items-start"><i data-lucide="search" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Uji Tuntas Hukum (Legal Due Diligence).</span></li>
                            <li class="flex items-start"><i data-lucide="alert-triangle" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Analisis Risiko Hukum dan Kepatuhan Regulasi.</span></li>
                        </ul>
                    </div>
                    <div class="bg-gray-50 p-6 rounded-xl shadow-lg border border-gray-100 card-hover transition duration-300">
                        <i data-lucide="sparkles" class="w-8 h-8 text-blue-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3 text-gray-900">Hukum Kekayaan Intelektual</h3>
                        <ul class="text-gray-600 space-y-2 text-sm">
                            <li class="flex items-start"><i data-lucide="bookmark" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Perlindungan Merek Dagang.</span></li>
                            <li class="flex items-start"><i data-lucide="cpu" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Pendaftaran Paten dan Hak Cipta.</span></li>
                            <li class="flex items-start"><i data-lucide="scroll-text" class="w-4 h-4 mr-2 mt-1 flex-shrink-0 text-yellow-600"></i><span>Sengketa Pelanggaran HAKI.</span></li>
                        </ul>
                    </div>
                </div>
                
                <div class="mt-16 text-center">
                    <p class="text-lg font-medium text-blue-900 mb-4">Misi kami: "MEMBERIKAN SOLUSI TANPA MENGHAKIMI"</p>
                    <a href="#kontak" class="text-sm bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-3 px-6 rounded-full shadow-md transition duration-300">
                        Konsultasikan Masalah Hukum Anda
                    </a>
                </div>
            </div>
        </section>

        <!-- Tim Kami Section -->
        <section id="tim" class="py-16 md:py-24 bg-gray-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="section-title text-3xl font-bold text-blue-900 mb-12">Tim Profesional Kami</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10">
                    
                    <div class="text-center p-6 bg-white rounded-xl shadow-lg border-t-4 border-blue-600">
                        <img src="images/wandoyo 100x120.png" alt="Foto Wandoyo, S.H., M.H." class="w-32 h-32 rounded-full mx-auto mb-4 object-cover border-4 border-white shadow-md">
                        <h3 class="text-xl font-bold text-blue-900">Wandoyo, S.H., M.H.</h3>
                        <p class="text-yellow-600 font-semibold mb-3">Pimpinan Kantor Hukum</p>
                        <p class="text-sm text-gray-600">Advokat berpengalaman sejak Maret 2016, fokus pada hukum perusahaan, masalah sosial, dan keadilan masyarakat menengah ke bawah.</p>
                    </div>

                    <div class="text-center p-6 bg-white rounded-xl shadow-lg border-t-4 border-blue-600">
                        <img src="images/Eddy Budiyanto 100x120.png" alt="Foto Eddy Budiyanto, S.H." class="w-32 h-32 rounded-full mx-auto mb-4 object-cover border-4 border-white shadow-md">
                        <h3 class="text-xl font-bold text-blue-900">Eddy Budiyanto, S.H.</h3>
                        <p class="text-yellow-600 font-semibold mb-3">Partner / Direktur</p>
                        <p class="text-sm text-gray-600">Berpengalaman luas dalam hukum, dengan cita-cita mewujudkan keadilan sosial bagi seluruh rakyat Indonesia.</p>
                    </div>
                    
                    <div class="text-center p-6 bg-white rounded-xl shadow-lg border-t-4 border-blue-600">
                        <img src="images/Ramona Zabrina 100x120.png" alt="Foto Ramona Zabrina, S.H." class="w-32 h-32 rounded-full mx-auto mb-4 object-cover border-4 border-white shadow-md">
                        <h3 class="text-xl font-bold text-blue-900">Ramona Zabrina, S.H.</h3>
                        <p class="text-yellow-600 font-semibold mb-3">Partner</p>
                        <p class="text-sm text-gray-600">Spesialisasi di Hukum Perdata, Pidana, PHI, dan PTUN. Aktif di Perkumpulan Bantuan Hukum (PBH) Ramone.</p>
                    </div>

                    <div class="text-center p-6 bg-white rounded-xl shadow-lg border-t-4 border-blue-600">
                        <img src="images/Rambo C. Tampubolon 100x120.png" alt="Foto Rambo C. Tampubolon, S.H." class="w-32 h-32 rounded-full mx-auto mb-4 object-cover border-4 border-white shadow-md">
                        <h3 class="text-xl font-bold text-blue-900">Rambo C. Tampubolon, S.H.</h3>
                        <p class="text-yellow-600 font-semibold mb-3">Partner</p>
                        <p class="text-sm text-gray-600">Lulusan cumlaude, berpengalaman di LBH Jakarta, fokus pada isu publik dan perlindungan HAM.</p>
                    </div>
                    
                </div>
                
            </div>
        </section>

        <!-- Galeri Kegiatan Section (MENGGUNAKAN CAROUSEL AUTO-SCROLL - MEMERLUKAN JS) -->
        <section id="galeri" class="py-16 md:py-24 bg-gray-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="section-title text-3xl font-bold text-blue-900 mb-12">Galeri Kegiatan & Pendampingan</h2>
                
                <div class="carousel-container relative">
                    <div id="carouselSlide" class="carousel-slide">
                        <!-- Item 1: Rapat Bisnis -->
                        <div class="carousel-item">
                            <img src="images/Rapat dan Diskusi Klien.png" alt="Foto Kegiatan Rapat" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Rapat dan Diskusi Klien</p>
                        </div>
                        <!-- Item 2: Pendampingan Klien -->
                        <div class="carousel-item">
                            <img src="images/pendampingan.png" alt="Foto Pendampingan Klien" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Pendampingan Hukum Keluarga</p>
                        </div>
                        <!-- Item 3: Di Persidangan -->
                        <div class="carousel-item">
                            <img src="images/Representasi di Pengadilan.png" alt="Foto di Persidangan" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Representasi di Pengadilan</p>
                        </div>
                        <!-- Item 4: Diskusi Hukum -->
                        <div class="carousel-item">
                            <img src="images/Konsultasi Hukum Mendalam.png" alt="Foto Diskusi Hukum" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Konsultasi Hukum Mendalam</p>
                        </div>
                        <!-- Item 5: Kerjasama PT -->
                        <div class="carousel-item">
                            <img src="images/Legal Drafting & Kontrak Bisnis.png" alt="Foto Serah Terima Dokumen PT" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Legal Drafting & Kontrak Bisnis</p>
                        </div>
                        <!-- Item 6: Advokasi Sosial -->
                        <div class="carousel-item">
                            <img src="images/Kegiatan Pro Bono & Sosial.png" alt="Foto Kegiatan Advokasi Sosial" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Kegiatan Pro Bono & Sosial</p>
                        </div>
                        <!-- Item 7: Team Building -->
                        <div class="carousel-item">
                            <img src="images/Team Building & Pelestarian Alam.png" alt="Foto Kegiatan Tim 1" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Team Building & Pelestarian Alam</p>
                        </div>
                        <!-- Item 8: Kunjungan -->
                        <div class="carousel-item">
                            <img src="images/Kunjungan ke Lembaga Hukum.png" alt="Foto Kegiatan Tim 2" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Kunjungan ke Lembaga Hukum</p>
                        </div>
                        <!-- KLONING untuk efek loop tak terbatas -->
                        <div class="carousel-item clone">
                            <img src="images/Rapat dan Diskusi Klien.png" alt="Foto Kegiatan Rapat" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Rapat dan Diskusi Klien</p>
                        </div>
                        <div class="carousel-item clone">
                            <img src="images/pendampingan.png" alt="Foto Pendampingan Klien" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Pendampingan Hukum Keluarga</p>
                        </div>
                        <div class="carousel-item clone">
                            <img src="images/Representasi di Pengadilan.png" alt="Foto di Persidangan" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Representasi di Pengadilan</p>
                        </div>
                        <div class="carousel-item clone">
                            <img src="images/Konsultasi Hukum Mendalam.png" alt="Foto Diskusi Hukum" class="w-full h-56 object-cover rounded-lg shadow-md mb-2">
                            <p class="text-center text-sm text-gray-700 font-medium">Konsultasi Hukum Mendalam</p>
                        </div>
                    </div>
                    <button id="prevBtn" class="carousel-button">
                        <i data-lucide="chevron-left" class="w-6 h-6"></i>
                    </button>
                    <button id="nextBtn" class="carousel-button">
                        <i data-lucide="chevron-right" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>
        </section>
        
        <!-- Kontak Section -->
        <section id="kontak" class="py-16 md:py-24 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="section-title text-3xl font-bold text-blue-900 mb-12">Hubungi Kami</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                    
                    <div class="p-6 bg-gray-50 rounded-xl shadow-lg">
                        <i data-lucide="map-pin" class="w-8 h-8 text-blue-600 mx-auto mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2 text-gray-900">Kantor Operasional</h3>
                        <p class="text-gray-700">KPI Building Lantai 2 Ruang Talenta,</p>
                        <p class="text-gray-700">Jalan Tegal Parang Utara No. 03 Mampang Prapatan.</p>
                        <p class="text-gray-700">Jakarta Selatan 12790</p>
                    </div>
                    
                    <div class="p-6 bg-gray-50 rounded-xl shadow-lg">
                        <i data-lucide="phone" class="w-8 h-8 text-blue-600 mx-auto mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2 text-gray-900">Nomor Telepon</h3>
                        <p class="text-gray-700 font-medium">Office: +6221 – 2696 - 6520</p>
                        <p class="text-gray-700 font-medium">Mobile: +62813 – 9887 - 6938</p>
                    </div>
                    
                    <div class="p-6 bg-gray-50 rounded-xl shadow-lg">
                        <i data-lucide="mail" class="w-8 h-8 text-blue-600 mx-auto mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2 text-gray-900">Alamat Email</h3>
                        <p class="text-gray-700 font-medium">kantorhukum.wandoyoshmh@gmail.com</p>
                        <p class="text-gray-500 text-sm mt-2">Atau melalui website: www.Wandoyo.com</p>
                    </div>
                </div>

            </div>
        </section>
    <?php endif; ?>
    <!-- END CONTENT SECTIONS (ROUTER OUTPUT) -->

    <!-- Footer -->
    <footer class="bg-blue-900 text-white py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="mb-4">
                <i data-lucide="scale" class="w-8 h-8 mx-auto text-yellow-400"></i>
                <p class="text-lg font-semibold mt-2">KANTOR HUKUM WANDOYO, S.H., M.H.</p>
            </div>
            <p class="text-sm text-gray-300 mb-4">
                "Wahai orang-orang yang beriman! Jadilah kamu sebagai penegak keadilan karena Allah, (ketika) menjadi saksi dengan adil." (QS: Al Maidah 8)
            </p>
            <p class="text-sm text-gray-400">&copy; 2025 Kantor Hukum Wandoyo, S.H., M.H. Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    <!-- JavaScript untuk Mobile Menu dan Carousel -->
    <script>
        // Inisialisasi Lucide Icons
        lucide.createIcons();

        // --- JavaScript untuk Mobile Menu ---
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');

        mobileMenuBtn.addEventListener('click', () => {
            const isExpanded = mobileMenuBtn.getAttribute('aria-expanded') === 'true' || false;
            mobileMenuBtn.setAttribute('aria-expanded', !isExpanded);
            mobileMenu.style.display = isExpanded ? 'none' : 'block';
            
            const icon = mobileMenuBtn.querySelector('i');
            if (isExpanded) {
                icon.setAttribute('data-lucide', 'menu');
            } else {
                icon.setAttribute('data-lucide', 'x');
            }
            lucide.createIcons();
        });

        document.querySelectorAll('#mobile-menu a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.style.display = 'none';
                mobileMenuBtn.setAttribute('aria-expanded', 'false');
                const icon = mobileMenuBtn.querySelector('i');
                icon.setAttribute('data-lucide', 'menu');
                lucide.createIcons();
            });
        });
        
        // --- JavaScript untuk Carousel (Code ini diperlukan untuk fungsi auto-scroll dan responsif) ---
        // Karena auto-scroll dan responsif sulit dilakukan tanpa JS, kami tetap menggunakan JS hanya untuk carousel.

        const carouselSlide = document.getElementById('carouselSlide');
        const totalOriginalItems = 8; 
        let currentIndex = 0;
        let itemsPerView = 1;
        let autoScrollInterval;
        const autoScrollDelay = 2000; 

        function getItemsPerView() {
            if (window.innerWidth >= 1024) { return 4;
            } else if (window.innerWidth >= 768) { return 2;
            } else { return 1; }
        }

        function updateCarousel() {
            if (!carouselSlide) return;

            const newItemsPerView = getItemsPerView();
            if (itemsPerView !== newItemsPerView) { currentIndex = 0; }
            itemsPerView = newItemsPerView;
            
            const itemWidthPercentage = 100 / itemsPerView;
            
            if (currentIndex >= totalOriginalItems) {
                carouselSlide.style.transition = 'none';
                currentIndex = 0;
                let offset = currentIndex * itemWidthPercentage;
                carouselSlide.style.transform = `translateX(-${offset}%)`;
                carouselSlide.offsetHeight; 
                carouselSlide.style.transition = 'transform 0.5s ease-in-out';
            }
            
            const offset = currentIndex * itemWidthPercentage;
            carouselSlide.style.transform = `translateX(-${offset}%)`;
        }

        function autoScrollCarousel() {
            autoScrollInterval = setInterval(() => {
                currentIndex++;
                updateCarousel();
            }, autoScrollDelay);
        }

        function stopAutoScroll() {
            clearInterval(autoScrollInterval);
        }
        
        function startAutoScroll() {
            if (document.getElementById('carouselSlide')) {
                autoScrollCarousel(); 
            }
        }

        const carouselContainer = document.querySelector('.carousel-container');
        if (carouselContainer) {
            carouselContainer.addEventListener('mouseenter', stopAutoScroll);
            carouselContainer.addEventListener('mouseleave', startAutoScroll);
            carouselContainer.addEventListener('touchstart', stopAutoScroll);
            carouselContainer.addEventListener('touchend', startAutoScroll);
        }


        window.addEventListener('load', () => {
             if (document.getElementById('carouselSlide')) {
                 updateCarousel();
                 startAutoScroll(); 
             }
        });
        window.addEventListener('resize', updateCarousel);
        
    </script>
</body>
</html>
