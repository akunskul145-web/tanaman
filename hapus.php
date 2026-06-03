<?php
session_start();
require_once 'koneksi.php';

$id = (int)($_GET['id'] ?? 0);

// Validasi ID
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Cek data ada
$result = mysqli_query($conn, "SELECT id, nama, gambar FROM tanaman WHERE id = $id LIMIT 1");
if (!$result) {
    error_log("[hapus.php] Query gagal: " . mysqli_error($conn));
    header("Location: index.php?pesan=hapus_err");
    exit;
}

$row = mysqli_fetch_assoc($result);
mysqli_free_result($result);

if (!$row) {
    header("Location: index.php?pesan=notfound");
    exit;
}

$nama = $row['nama'];

// Hapus dari database dengan prepared statement
$stmt = mysqli_prepare($conn, "DELETE FROM tanaman WHERE id = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
    if (mysqli_stmt_execute($stmt)) {
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            if (!empty($row['gambar']) && file_exists($row['gambar'])) {
                @unlink($row['gambar']);
            }
            mysqli_stmt_close($stmt);
            mysqli_commit($conn);
            mysqli_close($conn);
            header("Location: index.php?pesan=hapus_ok&nama=" . urlencode($nama));
            exit;
        }
    }
    $errorMsg = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
} else {
    $errorMsg = mysqli_error($conn);
}

// Catat error untuk debugging server
error_log("[hapus.php] Gagal menghapus id=$id; query=DELETE FROM tanaman WHERE id=$id LIMIT 1; error=$errorMsg");

mysqli_close($conn);
header("Location: index.php?pesan=hapus_err");
exit;
?>