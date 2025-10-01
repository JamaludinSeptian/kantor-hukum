<?php
// Wajib: Mulai sesi PHP untuk menyimpan status login
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Ganti nilai-nilai berikut sesuai dengan konfigurasi database MySQL Anda
$servername = "localhost";
$username = "root"; 
$password = "";     // Biasanya kosong jika menggunakan XAMPP/WAMP default
$dbname = "kantorhukumdb"; 

// Membuat koneksi
$conn = new mysqli($servername, $username, $password, $dbname);

// Memeriksa koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal. Mohon periksa konfigurasi admin/config.php. Error: " . $conn->connect_error);
}

// Fungsi sanitasi dasar
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = $conn->real_escape_string($data);
    return $data;
}

// Fungsi cek autentikasi: Wajib dipanggil di setiap halaman admin (selain login.php)
function check_admin_auth() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        // Jika belum login, redirect ke halaman login
        header("Location: login.php");
        exit();
    }
}
?>
