<?php
// ═══════════════════════════════
// FLORA NUSANTARA — index.php
// Halaman Utama: Tampil + Tambah
// Dikembangkan & Disempurnakan
// ═══════════════════════════════
require_once 'koneksi.php';

$pesan = "";
$error = [];

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'hapus_ok') {
        $pesan = "✅ Tanaman <strong>" . htmlspecialchars($_GET['nama'] ?? '') . "</strong> berhasil dihapus.";
    } elseif ($_GET['pesan'] === 'hapus_err') {
        $pesan = "❌ Gagal menghapus tanaman. Silakan coba lagi.";
    } elseif ($_GET['pesan'] === 'notfound') {
        $pesan = "⚠️ Data tanaman tidak ditemukan.";
    }
}

// Helper fungsi warna latar (pengganti gambar kosong)
function jenisWarna($jenis) {
    $map = [
        'Daun'    => '#e8f4e8',
        'Bunga'   => '#fce8f4',
        'Sukulen' => '#f4ede8',
        'Pakis'   => '#e8f0e8',
        'Anggrek' => '#f0e8fc',
    ];
    return $map[$jenis] ?? '#f0f0e8';
}

function emojiFallback($emoji) {
    $emoji = trim((string)$emoji);
    if ($emoji === '' || $emoji === '?' || $emoji === '�') {
        return '🌿';
    }
    return $emoji;
}

// ── PROSES TAMBAH DATA (CREATE) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    
    // Ambil input tanpa escape string dulu karena kita akan pakai Prepared Statement
    $nama      = trim($_POST['nama'] ?? '');
    $jenis     = trim($_POST['jenis'] ?? '');
    $harga_raw = trim($_POST['harga'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $emoji     = trim($_POST['emoji'] ?? '🌿');
    $gambar    = null;

    // Proses unggah gambar jika ada
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $error[] = "Gagal mengunggah gambar tanaman.";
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
                $error[] = 'Format gambar tidak didukung. Gunakan JPG, PNG, atau GIF.';
            } elseif ($filesize > 2 * 1024 * 1024) {
                $error[] = 'Ukuran gambar maksimal 2MB.';
            } else {
                $newName = uniqid('plant_', true) . '.' . $ext;
                $target  = $uploadDir . $newName;
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target)) {
                    $gambar = $target;
                } else {
                    $error[] = 'Gagal menyimpan gambar tanaman.';
                }
            }
        }
    }

    // Validasi Input
    if (empty($nama)) {
        $error[] = "Nama tanaman wajib diisi.";
    }
    if (empty($jenis)) {
        $error[] = "Jenis tanaman wajib dipilih.";
    }
    if (!is_numeric($harga_raw) || (int)$harga_raw <= 0) {
        $error[] = "Harga harus berupa angka lebih dari 0.";
    }

    if (!empty($error) && $gambar !== null && file_exists($gambar)) {
        @unlink($gambar);
    }

    // Jika tidak ada error, masukkan ke Database
    if (empty($error)) {
        $harga = (int)$harga_raw;
        
        // Menggunakan Prepared Statement (Lebih aman dari SQL Injection)
        if ($gambar === null) {
            $sql = "INSERT INTO tanaman (nama, jenis, harga, deskripsi, emoji) VALUES (?, ?, ?, ?, ?)";
        } else {
            $sql = "INSERT INTO tanaman (nama, jenis, harga, deskripsi, emoji, gambar) VALUES (?, ?, ?, ?, ?, ?)";
        }

        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            if ($gambar === null) {
                mysqli_stmt_bind_param($stmt, "ssiss", $nama, $jenis, $harga, $deskripsi, $emoji);
            } else {
                mysqli_stmt_bind_param($stmt, "ssisss", $nama, $jenis, $harga, $deskripsi, $emoji, $gambar);
            }

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "✅ Tanaman <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan!";
            } else {
                if ($gambar !== null && file_exists($gambar)) {
                    unlink($gambar);
                }
                $pesan = "❌ Gagal menyimpan: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        } else {
            if ($gambar !== null && file_exists($gambar)) {
                unlink($gambar);
            }
            $pesan = "❌ Gagal menyiapkan query: " . mysqli_error($conn);
        }
    }
}

// ── READ DATA (FILTER & PENCARIAN) ──
$filter_jenis = trim($_GET['jenis'] ?? '');
$search       = trim($_GET['q'] ?? '');
$sort         = $_GET['sort'] ?? 'id';
$order        = in_array($sort, ['nama', 'harga', 'jenis', 'id']) ? $sort : 'id';

$where = "WHERE 1=1";
if (!empty($filter_jenis)) {
    $where .= " AND jenis = '" . mysqli_real_escape_string($conn, $filter_jenis) . "'";
}
if (!empty($search)) {
    $search_esc = mysqli_real_escape_string($conn, $search);
    $where .= " AND (nama LIKE '%$search_esc%' OR jenis LIKE '%$search_esc%')";
}

$query = "SELECT * FROM tanaman $where ORDER BY $order ASC";
$result = mysqli_query($conn, $query) or die(mysqli_error($conn));

$tanaman = [];
if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $tanaman[] = $row; 
    }
}
$total = count($tanaman);

// Data statis untuk Form
$jenis_list = ['Daun', 'Bunga', 'Sukulen', 'Pakis', 'Anggrek'];
$emoji_list = ['🌿', '🌸', '🌵', '🪴', '🍃', '🌱', '🍀', '🌹', '💜', '🌻', '🌺', '🌼', '🦌'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Flora Nusantara — Tanaman Hias</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>
</head>
<body>

<header class="hero">
  <div class="orb orb--l"></div>
  <div class="orb orb--r"></div>
  <div class="leaf-bg">🌿</div>
  <div class="hero-inner">
    <span class="hero-tag">🌱 Katalog Tanaman Hias</span>
    <h1>Flora <em>Nusantara</em></h1>
    <p class="hero-sub">Kelola koleksi tanaman hias Anda dengan mudah</p>
    <div class="hero-stats">
      <div class="stat"><strong><?= $total ?></strong><span>Tanaman</span></div>
      <div class="stat-sep"></div>
      <div class="stat"><strong><?= count($jenis_list) ?></strong><span>Kategori</span></div>
      <div class="stat-sep"></div>
      <div class="stat"><strong>CRUD</strong><span>Fitur</span></div>
    </div>
  </div>
</header>

<?php if (!empty($pesan)): ?>
<div class="notif <?= str_contains($pesan, '✅') ? 'notif--ok' : 'notif--err' ?>">
  <?= $pesan ?>
  <button class="notif-close" onclick="this.parentElement.remove()">✕</button>
</div>
<?php endif; ?>

<?php if (!empty($error)): ?>
<div class="notif notif--err">
  <strong>Periksa form berikut:</strong><br>
  <?php foreach($error as $e): ?>
    <span>• <?= htmlspecialchars($e) ?></span><br>
  <?php endforeach; ?>
  <button class="notif-close" onclick="this.parentElement.remove()">✕</button>
</div>
<?php endif; ?>

<section class="form-section">
  <div class="form-card">
    <h2 class="form-title">➕ Tambah Tanaman Baru</h2>
    <form method="POST" action="index.php" id="formTambah" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="aksi" value="tambah"/>
      <div class="form-grid">

        <div class="form-group">
          <label for="nama">Nama Tanaman <span class="req">*</span></label>
          <input type="text" id="nama" name="nama" placeholder="cth. Monstera Deliciosa" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" maxlength="100"/>
        </div>

        <div class="form-group">
          <label for="jenis">Jenis / Kategori <span class="req">*</span></label>
          <select id="jenis" name="jenis">
            <option value="">-- Pilih Jenis --</option>
            <?php foreach($jenis_list as $j): ?>
            <option value="<?= $j ?>" <?= ($_POST['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= $j ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="harga">Harga (Rp) <span class="req">*</span></label>
          <input type="number" id="harga" name="harga" placeholder="cth. 75000" min="1" value="<?= htmlspecialchars($_POST['harga'] ?? '') ?>"/>
        </div>

        <div class="form-group">
          <label for="emoji">Visual (Emoji)</label>
          <select id="emoji" name="emoji">
            <?php foreach($emoji_list as $em): ?>
            <option value="<?= $em ?>" <?= ($_POST['emoji'] ?? '🌿') === $em ? 'selected' : '' ?>><?= $em ?> <?= $em ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="gambar">Gambar Tanaman</label>
          <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/gif"/>
          <small>Opsional. JPG, PNG, atau GIF, maksimal 2MB.</small>
        </div>

        <div class="form-group form-group--full">
          <label for="deskripsi">Deskripsi</label>
          <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi singkat tentang tanaman ini…"><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
        </div>

      </div>
      <button type="submit" class="btn-submit" id="btnSubmit">🌱 Simpan Tanaman</button>
    </form>
  </div>
</section>

<div class="controls" id="controls">
  <form method="GET" action="index.php" class="search-wrap" id="formSearch">
    <span class="ico-search">🔍</span>
    <input type="text" name="q" class="search-input" id="searchInput" placeholder="Cari nama atau jenis…" value="<?= htmlspecialchars($search) ?>" autocomplete="off"/>
    
    <?php if(!empty($filter_jenis)): ?>
      <input type="hidden" name="jenis" value="<?= htmlspecialchars($filter_jenis) ?>"/>
    <?php endif; ?>
    <?php if(!empty($sort)): ?>
      <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"/>
    <?php endif; ?>
    
    <?php if(!empty($search)): ?>
      <a href="index.php?jenis=<?= urlencode($filter_jenis) ?>&sort=<?= $sort ?>" class="btn-clear">✕</a>
    <?php endif; ?>
  </form>

  <div class="filters">
    <a href="index.php?sort=<?= $sort ?>" class="fbtn <?= empty($filter_jenis) ? 'active' : '' ?>">Semua</a>
    <?php foreach($jenis_list as $j): ?>
      <a href="index.php?jenis=<?= urlencode($j) ?>&q=<?= urlencode($search) ?>&sort=<?= $sort ?>" class="fbtn <?= $filter_jenis === $j ? 'active' : '' ?>"><?= $j ?></a>
    <?php endforeach; ?>
  </div>

  <div class="sort-wrap">
    <label>Urutkan:</label>
    <select onchange="window.location='index.php?jenis=<?= urlencode($filter_jenis) ?>&q=<?= urlencode($search) ?>&sort='+this.value">
      <option value="id"    <?= $sort==='id'    ? 'selected':'' ?>>Terbaru</option>
      <option value="nama"  <?= $sort==='nama'  ? 'selected':'' ?>>Nama A–Z</option>
      <option value="harga" <?= $sort==='harga' ? 'selected':'' ?>>Harga ↑</option>
      <option value="jenis" <?= $sort==='jenis' ? 'selected':'' ?>>Jenis</option>
    </select>
  </div>
</div>

<div class="result-bar">
  <span>Menampilkan <strong><?= $total ?></strong> tanaman</span>
  <span class="dot">•</span>
  <span><?= !empty($filter_jenis) ? "Kategori: <strong>" . htmlspecialchars($filter_jenis) . "</strong>" : "Semua Kategori" ?></span>
</div>

<main>
  <div class="section-title">
    <span class="line"></span>
    <h2>Daftar Tanaman Hias</h2>
    <span class="line"></span>
  </div>

  <?php if ($total === 0): ?>
  <div class="empty">
    <span class="empty-ico">🔍</span>
    <h3>Tanaman Tidak Ditemukan</h3>
    <p>Coba ubah kata kunci atau hapus filter kategori saat ini.</p>
  </div>
  <?php else: ?>
  <div class="grid">
    <?php foreach ($tanaman as $i => $t): ?>
    <div class="card" style="animation-delay:<?= $i * 0.06 ?>s">
      
      <div class="card-img" style="background-color: <?= jenisWarna($t['jenis']) ?>; position: relative;">
        <span class="badge-jenis" style="position: absolute; top: 10px; left: 10px;"><?= htmlspecialchars($t['jenis']) ?></span>
        <?php if (!empty($t['gambar']) && file_exists($t['gambar'])): ?>
          <img src="<?= htmlspecialchars($t['gambar']) ?>" alt="<?= htmlspecialchars($t['nama']) ?>" />
        <?php else: ?>
          <span class="card-emoji" style="font-size: 4rem;"><?= htmlspecialchars(emojiFallback($t['emoji'])) ?></span>
        <?php endif; ?>
      </div>

      <div class="card-body">
        <div class="card-name"><?= htmlspecialchars($t['nama']) ?></div>
        <div class="card-latin"><?= htmlspecialchars($t['jenis']) ?> · ID #<?= $t['id'] ?></div>
        
        <?php if(!empty($t['deskripsi'])): ?>
          <p class="card-desc"><?= htmlspecialchars(mb_substr($t['deskripsi'], 0, 80)) ?>…</p>
        <?php endif; ?>
        
        <div class="card-footer">
          <div class="price">
            <small>Harga</small>
            Rp <?= number_format($t['harga'], 0, ',', '.') ?>
          </div>
          <div class="card-actions">
            <a href="edit.php?id=<?= $t['id'] ?>" class="btn-edit" title="Edit">✏️</a>
            <button class="btn-hapus" title="Hapus" onclick="konfirmasiHapus(<?= $t['id'] ?>, '<?= addslashes(htmlspecialchars($t['nama'])) ?>')">🗑️</button>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>

<div class="modal-overlay" id="modalHapus" style="display:none;">
  <div class="modal-box">
    <div class="modal-icon">⚠️</div>
    <h3 class="modal-title">Hapus Tanaman?</h3>
    <p class="modal-msg" id="modalMsg">Apakah Anda yakin ingin menghapus tanaman ini?</p>
    <p class="modal-warn">Tindakan ini <strong>tidak dapat dibatalkan.</strong></p>
    <div class="modal-actions">
      <button class="btn-batal" onclick="tutupModal()">Batal</button>
      <a href="#" class="btn-hapus-ok" id="btnHapusOk">Ya, Hapus</a>
    </div>
  </div>
</div>

<footer>
  <div class="footer-logo">🌿 Flora Nusantara</div>
  <p>Sistem Manajemen Tanaman Hias · PHP & MySQL</p>
  <p class="copy">© <?= date('Y') ?> Flora Nusantara</p>
</footer>

<script src="js/script.js"></script>
</body>
</html>