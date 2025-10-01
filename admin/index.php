<?php
include 'config.php'; 
check_admin_auth(); // Memastikan admin sudah login

$message = '';

// Cek jika ada pesan dari redirect (setelah CREATE/UPDATE)
if (isset($_GET['message'])) {
    $message = clean_input(urldecode($_GET['message']));
}

$news_data = [];

// ----------------------------------------------------
// Logika Hapus (DELETE)
// ----------------------------------------------------
if (isset($_GET['delete_id'])) {
    $delete_id = clean_input($_GET['delete_id']);
    
    // 1. Ambil nama file gambar untuk dihapus dari server
    $sql_select = "SELECT gambar FROM berita WHERE id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $delete_id);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();
    $row = $result_select->fetch_assoc();
    $image_to_delete = $row['gambar'] ?? null;
    $stmt_select->close();

    // 2. Hapus data dari database
    $sql_delete = "DELETE FROM berita WHERE id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $delete_id);

    if ($stmt_delete->execute()) {
        // 3. Hapus file gambar dari folder
        if ($image_to_delete && file_exists("../images/" . $image_to_delete)) {
            unlink("../images/" . $image_to_delete);
        }
        $message = "Berita berhasil dihapus.";
    } else {
        $message = "Error saat menghapus berita: " . $stmt_delete->error;
    }
    $stmt_delete->close();
}

// ----------------------------------------------------
// Logika Tampilkan Semua Berita (READ)
// ----------------------------------------------------
$sql = "SELECT id, judul, tanggal FROM berita ORDER BY tanggal DESC, id DESC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $news_data[] = $row;
    }
}
$conn->close();

// ----------------------------------------------------
// Logika Logout
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Kelola Berita</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="max-w-6xl mx-auto p-8">
        <header class="flex justify-between items-center bg-blue-800 text-white p-6 rounded-xl shadow-lg mb-8">
            <h1 class="text-3xl font-bold">Kelola Berita Kantor Hukum</h1>
            <nav class="flex space-x-4 items-center">
                <span class="text-sm font-medium">Hai, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="index.php?action=logout" class="bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-lg text-sm font-medium transition duration-150">
                    Logout
                </a>
            </nav>
        </header>

        <div class="mb-6 flex justify-between items-center">
            <h2 class="text-2xl font-semibold text-gray-800">Daftar Berita</h2>
            <a href="upload.php" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg font-medium transition duration-150 flex items-center">
                <i data-lucide="plus-circle" class="w-5 h-5 mr-2"></i> Tambah Berita Baru
            </a>
        </div>

        <?php if ($message): ?>
            <div class="p-4 mb-6 rounded-lg <?php echo strpos($message, 'berhasil') !== false ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-xl overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Judul</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (!empty($news_data)): ?>
                        <?php foreach ($news_data as $news): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $news['id']; ?></td>
                                <td class="px-6 py-4 text-sm text-gray-900"><?php echo htmlspecialchars($news['judul']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date("d M Y", strtotime($news['tanggal'])); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex justify-center space-x-3">
                                    <a href="upload.php?edit_id=<?php echo $news['id']; ?>" class="text-blue-600 hover:text-blue-900 flex items-center">
                                        <i data-lucide="pencil" class="w-4 h-4 mr-1"></i> Edit
                                    </a>
                                    <a href="index.php?delete_id=<?php echo $news['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus berita ini? Aksi ini tidak dapat dibatalkan.');" class="text-red-600 hover:text-red-900 flex items-center">
                                        <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-gray-500">Belum ada berita yang diunggah.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
