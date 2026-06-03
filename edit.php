<?php
session_start();
require_once 'koneksi.php';

function emojiFallback($emoji) {
    $emoji = trim((string)$emoji);
    if ($emoji === '' || $emoji === '?' || $emoji === '�') {
        return '🌿';
    }
    return $emoji;
}

$id = (int)($_GET['id'] ?? 0);

// Validasi ID
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil data dari database
$result = mysqli_query($conn, "SELECT * FROM tanaman WHERE id = $id LIMIT 1");
$row    = mysqli_fetch_assoc($result);

if (!$row) {
    header("Location: index.php?pesan=notfound");
    exit;
}

// Ambil error/old input dari session jika ada
$err = $_SESSION['errors']    ?? [];
$old = $_SESSION['old_input'] ?? $row; // default pakai data DB
unset($_SESSION['errors'], $_SESSION['old_input']);

$jenis_list = ['Daun', 'Bunga', 'Sukulen', 'Pakis', 'Anggrek'];
$emoji_list = ['🌿','🌸','🌵','🪴','🍃','🌱','🍀','🌹','💜','🌻','🌺','🌼','🦌'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Edit — <?= htmlspecialchars($row['nama']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>
</head>
<body>

<header class="hero hero--sm">
  <div class="orb orb--l"></div>
  <div class="orb orb--r"></div>
  <div class="hero-inner">
    <a href="index.php" class="back-btn">← Kembali ke Daftar</a>
    <span class="hero-tag">✏️ Mode Edit</span>
    <h1>Edit <em>Tanaman</em></h1>
    <p class="hero-sub">ID #<?= $id ?> · <?= htmlspecialchars($row['nama']) ?></p>
  </div>
</header>

<?php if (!empty($err)): ?>
<div class="notif notif--err">
  <div>
    <strong>⚠️ Periksa kembali form Anda:</strong><br>
    <?php foreach ($err as $e): ?>
      <span>• <?= htmlspecialchars($e) ?></span><br>
    <?php endforeach; ?>
  </div>
  <button class="notif-close" onclick="this.parentElement.remove()">✕</button>
</div>
<?php endif; ?>

<section class="form-section">
  <div class="form-card form-card--edit">

    <!-- Preview data lama -->
    <div class="edit-preview">
      <span class="edit-emoji"><?= htmlspecialchars($row['emoji']) ?></span>
      <div>
        <div class="edit-nama"><?= htmlspecialchars($row['nama']) ?></div>
        <div class="edit-sub">
          <?= htmlspecialchars($row['jenis']) ?> ·
          Rp <?= number_format($row['harga'], 0, ',', '.') ?>
        </div>
      </div>
      <span class="edit-id-badge">ID #<?= $id ?></span>
    </div>

    <h2 class="form-title">📝 Ubah Data Tanaman</h2>

    <form method="POST" action="proses_edit.php?id=<?= $id ?>" id="formEdit" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="id" value="<?= $id ?>"/>

      <div class="form-grid">

        <div class="form-group">
          <label for="nama">Nama Tanaman <span class="req">*</span></label>
          <input type="text" id="nama" name="nama"
            value="<?= htmlspecialchars($old['nama'] ?? '') ?>"
            maxlength="100" autocomplete="off"/>
          <span class="form-err" id="err-nama"></span>
        </div>

        <div class="form-group">
          <label for="jenis">Jenis / Kategori <span class="req">*</span></label>
          <select id="jenis" name="jenis">
            <option value="">-- Pilih Jenis --</option>
            <?php foreach ($jenis_list as $j): ?>
            <option value="<?= $j ?>" <?= ($old['jenis'] ?? '') === $j ? 'selected' : '' ?>>
              <?= $j ?>
            </option>
            <?php endforeach; ?>
          </select>
          <span class="form-err" id="err-jenis"></span>
        </div>

        <div class="form-group">
          <label for="harga">Harga (Rp) <span class="req">*</span></label>
          <input type="number" id="harga" name="harga"
            value="<?= htmlspecialchars($old['harga'] ?? '') ?>"
            min="1"/>
          <span class="form-err" id="err-harga"></span>
          <small class="harga-preview" id="hargaPreview"></small>
        </div>

        <div class="form-group">
          <label for="emoji">Ikon Emoji</label>
          <select id="emoji" name="emoji">
            <?php foreach ($emoji_list as $em): ?>
            <option value="<?= $em ?>" <?= ($old['emoji'] ?? '🌿') === $em ? 'selected' : '' ?>>
              <?= $em ?> <?= $em ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="gambar">Gambar Tanaman</label>
          <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/gif" />
          <small>Biarkan kosong untuk mempertahankan gambar saat ini.</small>
        </div>

        <div class="form-group form-group--full">
          <label for="deskripsi">Deskripsi Tanaman</label>
          <textarea id="deskripsi" name="deskripsi" rows="4"><?= htmlspecialchars($old['deskripsi'] ?? '') ?></textarea>
        </div>

      </div>

      <!-- Preview realtime -->
      <div class="preview-box">
        <div class="preview-label">👁️ Preview Perubahan</div>
        <div class="preview-card">
          <div class="preview-img" id="prevImg">
            <?php if (!empty($old['gambar']) && file_exists($old['gambar'])): ?>
              <img src="<?= htmlspecialchars($old['gambar']) ?>" alt="<?= htmlspecialchars($old['nama'] ?? '') ?>" />
            <?php else: ?>
              <?= htmlspecialchars(emojiFallback($old['emoji'] ?? '🌿')) ?>
            <?php endif; ?>
          </div>
          <div class="preview-body">
            <div class="preview-nama"  id="prevNama"><?= htmlspecialchars($old['nama'] ?? '') ?></div>
            <div class="preview-jenis" id="prevJenis"><?= htmlspecialchars($old['jenis'] ?? '') ?></div>
            <div class="preview-harga" id="prevHarga">Rp <?= number_format((int)($old['harga'] ?? 0), 0, ',', '.') ?></div>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <a href="index.php" class="btn-batal-form">✕ Batal</a>
        <button type="submit" class="btn-submit">💾 Simpan Perubahan</button>
      </div>

    </form>
  </div>
</section>

<footer>
  <div class="footer-logo">🌿 Flora Nusantara</div>
  <p>Sistem Manajemen Tanaman Hias · PHP & MySQL</p>
  <p class="copy">© 2026 Flora Nusantara</p>
</footer>

<script src="js/script.js"></script>
</body>
</html>