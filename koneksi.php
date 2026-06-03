<?php
// ═══════════════════════════════
// FLORA NUSANTARA — koneksi.php
// ═══════════════════════════════

$host   = "localhost";
$user   = "root";       // sesuaikan
$pass   = "";           // sesuaikan
$dbname = "flora_db";

$conn = mysqli_connect($host, $user, $pass, $dbname);
if (!$conn) {
    die("
    <div style='font-family:sans-serif;padding:30px;background:#fdecea;
                color:#c0392b;border-radius:12px;margin:30px;border:1px solid #e74c3c'>
        <h2>❌ Koneksi Database Gagal</h2>
        <p>" . mysqli_connect_error() . "</p>
        <small>Pastikan MySQL aktif dan database <b>flora_db</b> sudah diimport.</small>
    </div>");
}

mysqli_set_charset($conn, "utf8mb4");
mysqli_query($conn, "SET NAMES 'utf8mb4'");
mysqli_autocommit($conn, true);
?>