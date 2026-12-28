<?php
require_once __DIR__ . '/config/baglan.php';

$tur = $_GET['tur'] ?? 'Tümü';
if (!in_array($tur, ['Tümü', 'Kedi', 'Köpek'], true)) {
    $tur = 'Tümü';
}

if ($tur === 'Tümü') {
    $stmt = $pdo->query("SELECT * FROM hayvanlar WHERE durum = 'Müsait' ORDER BY id ASC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM hayvanlar WHERE durum = 'Müsait' AND tur = ? ORDER BY id ASC");
    $stmt->execute([$tur]);
}
$hayvanlar = $stmt->fetchAll();

$sayilar = $pdo->query("
    SELECT
      SUM(durum = 'Müsait') AS musait,
      SUM(durum = 'Sahiplendirildi') AS sahiplendirildi
    FROM hayvanlar
")->fetch();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Barınak Sahiplendirme Sitesi</title>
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
        <a href="admin/giris.php">Yönetici Girişi</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <h1>Yuva Bekleyen Dostlarımız</h1>
      <p>
        Şu anda <strong><?= (int)($sayilar['musait'] ?? 0) ?></strong> dostumuz yuva bekliyor,
        <strong><?= (int)($sayilar['sahiplendirildi'] ?? 0) ?></strong> dostumuz yuvasını buldu.
      </p>
    </section>

    <div class="filters">
      <?php foreach (['Tümü', 'Kedi', 'Köpek'] as $t): ?>
        <a class="<?= $tur === $t ? 'active' : '' ?>" href="?tur=<?= urlencode($t) ?>"><?= e($t) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (empty($hayvanlar)): ?>
      <div class="card">Şu anda bu kategoride yuva bekleyen ilan bulunmuyor.</div>
    <?php else: ?>
      <section class="grid">
        <?php foreach ($hayvanlar as $h): ?>
          <article class="card pet-card">
            <h2><?= e($h['ad']) ?></h2>
            <div class="chips">
              <span class="chip"><?= e($h['cinsiyet'] . ' ' . mb_strtolower($h['tur'], 'UTF-8')) ?></span>
              <span class="chip"><?= e($h['irk']) ?></span>
              <?php if (!empty($h['boyut'])): ?>
                <span class="chip"><?= e($h['boyut']) ?></span>
              <?php endif; ?>
              <span class="chip"><?= e($h['yas']) ?></span>
              <span class="chip"><?= e($h['saglik_durumu']) ?></span>
            </div>
            <p><?= e($h['aciklama']) ?></p>
            <a class="btn btn-primary" href="basvuru_formu.php?hayvan_id=<?= (int)$h['id'] ?>">Sahiplenmek İçin Başvur</a>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </main>

  <footer>
    <div class="container topbar">
      <span>İletişim: 222503036@ogr.uludag.edu.tr</span>
      <a href="aydinlatma.php">Sahiplendirme Başvurusu Aydınlatma Metni</a>
    </div>
  </footer>
</body>
</html>