<?php
require_once __DIR__ . '/config/baglan.php';

$sonuc = null;
$hata = '';
$kod = '';
$eposta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kod = strtoupper(trim($_POST['takip_kodu'] ?? ''));
    $eposta = trim($_POST['eposta'] ?? '');

    if ($kod === '' || !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Lütfen geçerli bir takip kodu ve e-posta adresi girin.';
    } else {
        $stmt = $pdo->prepare("
            SELECT b.takip_kodu, b.durum, b.basvuru_tarihi, h.ad AS hayvan_adi
            FROM basvurular b
            JOIN hayvanlar h ON h.id = b.hayvan_id
            WHERE b.takip_kodu = ? AND LOWER(b.eposta) = LOWER(?)
        ");
        $stmt->execute([$kod, $eposta]);
        $sonuc = $stmt->fetch();

        if (!$sonuc) {
            $hata = 'Bu bilgilerle eşleşen bir başvuru bulunamadı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Başvuru Durumu Sorgula</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header>
    <div class="container topbar">
      <a class="brand" href="index.php">🐾 Barınak Sahiplendirme</a>
      <nav>
        <a href="index.php">İlanlar</a>
        <a href="durum_sorgula.php">Başvuru Sorgula</a>
        <a href="aydinlatma.php">Aydınlatma Metni</a>
      </nav>
    </div>
  </header>

  <main class="narrow">
    <div class="card">
      <h1>Başvuru Durumu Sorgula</h1>
      <form method="POST">
        <div class="row-2">
          <div>
            <label for="takip_kodu">Takip Kodu</label>
            <input type="text" id="takip_kodu" name="takip_kodu" placeholder="BRN-XXXXXXXX" value="<?= e($kod) ?>" required>
          </div>
          <div>
            <label for="eposta">E-posta Adresi</label>
            <input type="email" id="eposta" name="eposta" value="<?= e($eposta) ?>" required>
          </div>
        </div>
        <p><button class="btn btn-primary" type="submit">Durumu Gör</button></p>
      </form>

      <?php if ($hata): ?>
        <div class="alert alert-err"><?= e($hata) ?></div>
      <?php endif; ?>

      <?php if ($sonuc): ?>
        <div class="card" style="background: #f8fafc;">
          <p>
            <strong><?= e($sonuc['hayvan_adi']) ?></strong> · <?= e($sonuc['takip_kodu']) ?>
            <span class="badge <?= e($sonuc['durum']) ?>" style="margin-left: 8px;"><?= e($sonuc['durum']) ?></span>
          </p>
          <p style="font-size: 16px; font-weight: bold;">
            <?= e(durum_mesaji($sonuc['durum'], $sonuc['hayvan_adi'])) ?>
          </p>
          <?php if (in_array($sonuc['durum'], ['Kapandı', 'Reddedildi'], true)): ?>
            <a class="btn btn-primary" href="index.php">Diğer Dostlarımıza Göz At</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>