<?php
// ================================================
// FLORA NUSANTARA — proses_tambah.php
// Memproses form tambah tanaman dari tambah.php
// ================================================
session_start();
require_once 'koneksi.php';

// ── BLOKIR AKSES LANGSUNG (bukan dari POST) ──
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tambah.php");
    exit;
}

// ── AMBIL DATA DARI FORM ──
$nama      = trim($_POST['nama']      ?? '');
$jenis     = trim($_POST['jenis']     ?? '');
$harga_raw = trim($_POST['harga']     ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$emoji     = trim($_POST['emoji']     ?? '🌿');
$gambar    = null;

// ── DAFTAR JENIS YANG VALID ──
$jenis_valid = ['Daun', 'Bunga', 'Sukulen', 'Pakis', 'Anggrek'];

// ── VALIDASI SEMUA INPUT ──
$errors = [];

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
} elseif (!is_numeric($harga_raw)) {
    $errors[] = 'Harga harus berupa angka.';
} elseif ((int)$harga_raw <= 0) {
    $errors[] = 'Harga harus lebih dari Rp 0.';
} elseif ((int)$harga_raw > 99999999) {
    $errors[] = 'Harga terlalu besar (maksimal Rp 99.999.999).';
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

// ── JIKA ADA ERROR: simpan ke session lalu kembali ke form ──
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
    header("Location: tambah.php");
    exit;
}

// ── ESCAPE DATA SEBELUM MASUK DATABASE ──
$nama_db      = mysqli_real_escape_string($conn, $nama);
$jenis_db     = mysqli_real_escape_string($conn, $jenis);
$harga_db     = (int)$harga_raw;
$deskripsi_db = mysqli_real_escape_string($conn, $deskripsi);
$emoji_db     = mysqli_real_escape_string($conn, $emoji);
$gambar_db    = $gambar !== null ? mysqli_real_escape_string($conn, $gambar) : null;

if ($gambar_db === null) {
    $sql = "INSERT INTO tanaman (nama, jenis, harga, deskripsi, emoji)
            VALUES ('$nama_db', '$jenis_db', $harga_db, '$deskripsi_db', '$emoji_db')";
} else {
    $sql = "INSERT INTO tanaman (nama, jenis, harga, deskripsi, emoji, gambar)
            VALUES ('$nama_db', '$jenis_db', $harga_db, '$deskripsi_db', '$emoji_db', '$gambar_db')";
}

if (mysqli_query($conn, $sql)) {

    // Berhasil → redirect ke index dengan pesan sukses
    header("Location: index.php?pesan=tambah_ok&nama=" . urlencode($nama));
    exit;

} else {
    if ($gambar !== null && file_exists($gambar)) {
        @unlink($gambar);
    }

    // Gagal query → simpan error ke session lalu kembali ke form
    $_SESSION['errors']    = [
        'Gagal menyimpan data ke database.',
        'Detail: ' . mysqli_error($conn)
    ];
    $_SESSION['old_input'] = [
        'nama'      => $nama,
        'jenis'     => $jenis,
        'harga'     => $harga_raw,
        'deskripsi' => $deskripsi,
        'emoji'     => $emoji,
    ];
    header("Location: tambah.php");
    exit;
}
?>