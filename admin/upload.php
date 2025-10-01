<?php
include 'config.php';
check_admin_auth(); // Memastikan admin sudah login

$message = "";
$page_title = "Unggah Berita Baru";
$edit_id = null;
$judul = '';
$isi = '';
$tanggal = date('Y-m-d'); // Default tanggal hari ini
$gambar_lama = '';

// ----------------------------------------------------
// 1. Logika READ/PREFILL (Ketika diakses via GET dari index.php)
// ----------------------------------------------------
if (isset($_GET['edit_id'])) {
    $edit_id = clean_input($_GET['edit_id']);
    $page_title = "Edit Berita ID: " . $edit_id;

    $sql = "SELECT judul, isi, gambar, tanggal FROM berita WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $data = $result->fetch_assoc();
        $judul = htmlspecialchars($data['judul']);
        $isi = htmlspecialchars($data['isi']);
        $tanggal = $data['tanggal'];
        $gambar_lama = $data['gambar'];
    } else {
        $message = "Error: Berita tidak ditemukan.";
        $edit_id = null;
    }
    $stmt->close();
}


// ----------------------------------------------------
// 2. Logika INSERT atau UPDATE (Ketika form disubmit via POST)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dari form
    $judul = clean_input($_POST['judul']);
    $isi = clean_input($_POST['isi']);
    $tanggal = clean_input($_POST['tanggal']);
    $news_id = clean_input($_POST['news_id'] ?? null); // Untuk mendeteksi mode EDIT

    $current_image = clean_input($_POST['gambar_lama'] ?? null);
    $is_editing = !empty($news_id);
    $new_file_uploaded = !empty($_FILES["gambar"]["name"]);
    
    // Inisialisasi variabel untuk query SQL
    $gambar_filename = $current_image; // Default: gunakan gambar lama

    $uploadOk = 1;
    $upload_message = "";

    // Logika penanganan upload file BARU
    if ($new_file_uploaded) {
        $target_dir = "../images/"; 
        $file_extension = strtolower(pathinfo(basename($_FILES["gambar"]["name"]), PATHINFO_EXTENSION));
        // Buat nama file unik untuk menghindari konflik
        $gambar_filename = uniqid('news_') . time() . '.' . $file_extension;
        $target_file = $target_dir . $gambar_filename;

        // Validasi File
        if (getimagesize($_FILES["gambar"]["tmp_name"]) === false) {
            $upload_message .= "File bukan gambar. ";
            $uploadOk = 0;
        }
        if($file_extension != "jpg" && $file_extension != "png" && $file_extension != "jpeg") {
            $upload_message .= "Hanya format JPG, JPEG, & PNG yang diizinkan. ";
            $uploadOk = 0;
        }

        if ($uploadOk == 1) {
            if (!move_uploaded_file($_FILES["gambar"]["tmp_name"], $target_file)) {
                $upload_message = "Maaf, terjadi kesalahan saat mengunggah file gambar Anda.";
                $uploadOk = 0;
            } else {
                // Jika berhasil upload, hapus gambar lama saat mode EDIT
                if ($is_editing && $current_image && file_exists($target_dir . $current_image)) {
                    unlink($target_dir . $current_image);
                }
            }
        }
    }

    if ($uploadOk == 1) {
        if ($is_editing) {
            // --- UPDATE LOGIC ---
            if ($new_file_uploaded) {
                 // Update data dan gambar baru
                $sql = "UPDATE berita SET judul=?, isi=?, gambar=?, tanggal=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssi", $judul, $isi, $gambar_filename, $tanggal, $news_id);
            } else {
                // Update data tanpa mengubah gambar
                $sql = "UPDATE berita SET judul=?, isi=?, tanggal=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $judul, $isi, $tanggal, $news_id);
            }
            
            if ($stmt->execute()) {
                header("Location: index.php?message=" . urlencode("Berita ID $news_id berhasil diperbarui!"));
                exit();
            } else {
                $message = "Error database UPDATE: " . $stmt->error;
            }

        } else {
            // --- INSERT LOGIC (CREATE) ---
            if (!$new_file_uploaded || empty($gambar_filename)) {
                $message = "Gagal: Gambar wajib diunggah untuk berita baru.";
            } else {
                $sql = "INSERT INTO berita (judul, isi, gambar, tanggal) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $judul, $isi, $gambar_filename, $tanggal);
                
                if ($stmt->execute()) {
                    header("Location: index.php?message=" . urlencode("Berita baru berhasil diunggah dan disimpan!"));
                    exit();
                } else {
                    $message = "Error database INSERT: " . $stmt->error;
                }
            }
        }
        $stmt->close();
    } else {
        $message = "Operasi gagal. " . $upload_message;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f0f4f8; }
        .form-container { max-width: 600px; margin: 50px auto; padding: 30px; background-color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); }
        .input-style { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; margin-bottom: 20px; }
        .btn-submit { background-color: #1e3a8a; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; transition: background-color 0.3s; }
        .btn-submit:hover { background-color: #172b6b; }
    </style>
</head>
<body>

    <div class="form-container">
        <h2 class="text-3xl font-bold text-blue-900 mb-6 border-b pb-3"><?php echo $page_title; ?></h2>
        
        <?php if ($message): ?>
            <div class="p-4 mb-4 rounded-md text-sm <?php echo strpos($message, 'berhasil') !== false ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            
            <!-- Hidden field untuk ID Berita (Penting untuk mode UPDATE) -->
            <input type="hidden" name="news_id" value="<?php echo $edit_id; ?>">
            <input type="hidden" name="gambar_lama" value="<?php echo $gambar_lama; ?>">

            <label for="judul" class="block text-gray-700 font-semibold mb-2">Judul Berita:</label>
            <!-- Mengisi value dengan data lama ($judul) -->
            <input type="text" id="judul" name="judul" value="<?php echo $judul; ?>" required class="input-style">
            
            <label for="tanggal" class="block text-gray-700 font-semibold mb-2">Tanggal Berita:</label>
            <!-- Mengisi value dengan data lama ($tanggal) -->
            <input type="date" id="tanggal" name="tanggal" value="<?php echo $tanggal; ?>" required class="input-style">

            <label for="isi" class="block text-gray-700 font-semibold mb-2">Isi Berita:</label>
            <!-- Mengisi textarea dengan data lama ($isi) -->
            <textarea id="isi" name="isi" rows="6" required class="input-style"><?php echo $isi; ?></textarea>
            
            <label for="gambar" class="block text-gray-700 font-semibold mb-2">
                Unggah Gambar (JPG/PNG) 
                <?php if ($gambar_lama): ?>
                    <span class="text-xs text-gray-500">(Kosongkan jika tidak ingin mengubah gambar)</span>
                <?php endif; ?>
            :</label>
            <input type="file" id="gambar" name="gambar" accept="image/jpeg, image/png" <?php echo $edit_id ? '' : 'required'; ?> class="mb-4">
            
            <?php if ($gambar_lama): ?>
                <div class="mb-4 text-sm text-gray-600">
                    Gambar saat ini: <span class="font-medium"><?php echo $gambar_lama; ?></span>
                    <img src="../images/<?php echo $gambar_lama; ?>" alt="Gambar Lama" class="mt-2 w-32 h-auto rounded shadow">
                </div>
            <?php endif; ?>

            <button type="submit" class="btn-submit">
                <?php echo $edit_id ? 'Perbarui Berita' : 'Unggah Berita'; ?>
            </button>
            <br>
            <br>
            <br>
            <a href="index.php" class="ml-4 text-gray-600 hover:text-gray-800 text-sm">Kembali ke Panel Admin</a>
        </form>
    </div>
</body>
</html>
