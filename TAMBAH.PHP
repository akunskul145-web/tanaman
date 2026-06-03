<?php
session_start();
require_once 'koneksi.php';

$jenis_list = ['Daun', 'Bunga', 'Sukulen', 'Pakis', 'Anggrek'];
$emoji_list = ['🌿','🌸','🌵','🪴','🍃','🌱','🍀','🌹','💜','🌻','🌺','🌼','🦌'];

$old = $_SESSION['old_input'] ?? [];
$err = $_SESSION['errors']    ?? [];
unset($_SESSION['old_input'], $_SESSION['errors']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Tambah Tanaman — Flora Nusantara</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>
</head>
<body>

<header class="hero hero--sm">
  <div class="orb orb--l"></div>
  <div class="orb orb--r"></div>
  <div class="hero-inner">
    <a href="index.php" class="back-btn">← Kembali ke Daftar</a>
    <span class="hero-tag">🌱 Tambah Data Baru</span>
    <h1>Tambah <em>Tanaman</em></h1>
    <p class="hero-sub">Isi form di bawah untuk menambahkan tanaman baru ke katalog</p>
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
  <div class="form-card">
    <h2 class="form-title">📋 Data Tanaman Baru</h2>

    <form method="POST" action="proses_tambah.php" id="formTambah" enctype="multipart/form-data" novalidate>

      <div class="form-grid">

        <div class="form-group">
          <label for="nama">Nama Tanaman <span class="req">*</span></label>
          <input type="text" id="nama" name="nama"
            placeholder="cth. Monstera Deliciosa"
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
            placeholder="cth. 75000" min="1"
            value="<?= htmlspecialchars($old['harga'] ?? '') ?>"/>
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
          <small>Opsional. JPG, PNG, GIF / max 2MB.</small>
        </div>

        <div class="form-group form-group--full">
          <label for="deskripsi">Deskripsi Tanaman</label>
          <textarea id="deskripsi" name="deskripsi" rows="4"
            placeholder="Tuliskan deskripsi singkat tentang tanaman ini…"><?= htmlspecialchars($old['deskripsi'] ?? '') ?></textarea>
        </div>

      </div>

      <!-- Preview Kartu -->
      <div class="preview-box">
        <div class="preview-label">👁️ Preview Kartu</div>
        <div class="preview-card">
          <div class="preview-img" id="prevImg">🌿</div>
          <div class="preview-body">
            <div class="preview-nama"  id="prevNama">Nama Tanaman</div>
            <div class="preview-jenis" id="prevJenis">Jenis</div>
            <div class="preview-harga" id="prevHarga">Rp 0</div>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <a href="index.php" class="btn-batal-form">✕ Batal</a>
        <button type="reset" class="btn-reset" id="btnReset">🔄 Reset</button>
        <button type="submit" class="btn-submit">🌱 Simpan Tanaman</button>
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