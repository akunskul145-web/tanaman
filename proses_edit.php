<?php
session_start();
require_once 'koneksi.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: edit.php?id=$id");
    exit;
}

// Ambil & bersihkan input
$nama      = trim($_POST['nama']      ?? '');
$jenis     = trim($_POST['jenis']     ?? '');
$harga_raw = trim($_POST['harga']     ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$emoji     = trim($_POST['emoji']     ?? '🌿');
$gambar    = null;

$errors = [];
$jenis_valid = ['Daun', 'Bunga', 'Sukulen', 'Pakis', 'Anggrek'];

// Validasi nama
if ($nama === '') {
    $errors[] = 'Nama tanaman wajib diisi.';
} elseif (strlen($nama) < 3) {
    $errors[] = 'Nama tanaman minimal 3 karakter.';
} elseif (strlen($nama) > 100) {
    $errors[] = 'Nama tanaman maksimal 100 karakter.';
}

// Validasi jenis
if ($jenis === '') {
    $errors[] = 'Jenis tanaman wajib dipilih.';
} elseif (!in_array($jenis, $jenis_valid)) {
    $errors[] = 'Jenis tanaman tidak valid.';
}

// Validasi harga
if ($harga_raw === '') {
    $errors[] = 'Harga wajib diisi.';
} elseif (!is_numeric($harga_raw) || (int)$harga_raw <= 0) {
    $errors[] = 'Harga harus berupa angka lebih dari 0.';
} elseif ((int)$harga_raw > 99999999) {
    $errors[] = 'Harga terlalu besar (maks Rp 99.999.999).';
}

// Unggah gambar jika ada
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah gambar tanaman.';
    } else {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];
        $filename   = basename($_FILES['gambar']['name']);
        $ext        = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $filesize   = $_FILES['gambar']['size'];

        if (!in_array($ext, $allowedExt, true)) {
            $errors[] = 'Format gambar tidak didukung. Gunakan JPG, PNG, atau GIF.';
        } elseif ($filesize > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran gambar maksimal 2MB.';
        } else {
            $newName = uniqid('plant_', true) . '.' . $ext;
            $target  = $uploadDir . $newName;
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target)) {
                $gambar = $target;
            } else {
                $errors[] = 'Gagal menyimpan gambar tanaman.';
            }
        }
    }
}

if (!empty($errors)) {
    if ($gambar !== null && file_exists($gambar)) {
        @unlink($gambar);
    }
    $_SESSION['errors']    = $errors;
    $_SESSION['old_input'] = [
        'nama'      => $nama,
        'jenis'     => $jenis,
        'harga'     => $harga_raw,
        'deskripsi' => $deskripsi,
        'emoji'     => $emoji,
    ];
    header("Location: edit.php?id=$id");
    exit;
}

// Escape untuk query
$nama_db      = mysqli_real_escape_string($conn, $nama);
$jenis_db     = mysqli_real_escape_string($conn, $jenis);
$harga_db     = (int)$harga_raw;
$deskripsi_db = mysqli_real_escape_string($conn, $deskripsi);
$emoji_db     = mysqli_real_escape_string($conn, $emoji);
$gambar_db    = $gambar !== null ? mysqli_real_escape_string($conn, $gambar) : null;

$oldResult = mysqli_query($conn, "SELECT gambar FROM tanaman WHERE id = $id LIMIT 1");
$oldImage  = null;
if ($oldResult) {
    $oldRow = mysqli_fetch_assoc($oldResult);
    $oldImage = $oldRow['gambar'] ?? null;
    mysqli_free_result($oldResult);
}

if ($gambar_db !== null) {
    $sql = "UPDATE tanaman SET nama = '$nama_db', jenis = '$jenis_db', harga = $harga_db, deskripsi = '$deskripsi_db', emoji = '$emoji_db', gambar = '$gambar_db' WHERE id = $id LIMIT 1";
} else {
    $sql = "UPDATE tanaman SET nama = '$nama_db', jenis = '$jenis_db', harga = $harga_db, deskripsi = '$deskripsi_db', emoji = '$emoji_db' WHERE id = $id LIMIT 1";
}

if (mysqli_query($conn, $sql)) {
    if ($gambar_db !== null && !empty($oldImage) && file_exists($oldImage)) {
        @unlink($oldImage);
    }
    header("Location: edit.php?id=$id");
    exit;
} else {
    if ($gambar !== null && file_exists($gambar)) {
        @unlink($gambar);
    }
    $_SESSION['errors']    = ['Gagal memperbarui data: ' . mysqli_error($conn)];
    $_SESSION['old_input'] = [
        'nama'      => $nama,
        'jenis'     => $jenis,
        'harga'     => $harga_raw,
        'deskripsi' => $deskripsi,
        'emoji'     => $emoji,
    ];
    header("Location: edit.php?id=$id");
    exit;
}
?>