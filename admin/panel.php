<?php
session_start();
require_once __DIR__ . '/../config/baglan.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: giris.php');
    exit;
}

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['admin_csrf'], $_POST['csrf_token'])) {
        $_SESSION['flash'] = ['err', 'Güvenlik doğrulaması başarısız.'];
        header('Location: panel.php');
        exit;
    }

    $islem = $_POST['islem'] ?? '';

    try {
        if ($islem === 'reddet') {
            $id = (int)($_POST['basvuru_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE basvurular SET durum = 'Reddedildi', islem_tarihi = NOW() WHERE id = ? AND durum = 'Bekliyor'");
            $stmt->execute([$id]);
            $_SESSION['flash'] = $stmt->rowCount()
                ? ['info', 'Başvuru reddedildi.']
                : ['err', 'Bu başvuru zaten işlenmiş.'];
        } elseif ($islem === 'onayla') {
            $id = (int)($_POST['basvuru_id'] ?? 0);
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT b.id, b.hayvan_id, b.ad_soyad, b.durum AS b_durum, h.ad AS h_ad, h.durum AS h_durum
                FROM basvurular b
                JOIN hayvanlar h ON h.id = b.hayvan_id
                WHERE b.id = ?
                FOR UPDATE
            ");
            $stmt->execute([$id]);
            $kayit = $stmt->fetch();

            if (!$kayit || $kayit['b_durum'] !== 'Bekliyor' || $kayit['h_durum'] !== 'Müsait') {
                $pdo->rollBack();
                $_SESSION['flash'] = ['err', 'Bu başvuru işlenemedi (hayvan zaten sahiplendirilmiş olabilir).'];
            } else {
                $pdo->prepare("UPDATE basvurular SET durum = 'Onaylandı', islem_tarihi = NOW() WHERE id = ?")
                    ->execute([$id]);

                $pdo->prepare("UPDATE hayvanlar SET durum = 'Sahiplendirildi' WHERE id = ?")
                    ->execute([$kayit['hayvan_id']]);

                $kapat = $pdo->prepare("
                    UPDATE basvurular
                    SET durum = 'Kapandı', islem_tarihi = NOW()
                    WHERE hayvan_id = ? AND id != ? AND durum = 'Bekliyor'
                ");
                $kapat->execute([$kayit['hayvan_id'], $id]);

                $pdo->commit();
                $_SESSION['flash'] = [
                    'ok',
                    $kayit['h_ad'] . ' için ' . $kayit['ad_soyad'] . ' başvurusu onaylandı. Hayvan Sahiplendirildi durumuna geçti ve diğer ' . $kapat->rowCount() . ' bekleyen başvuru otomatik Kapandı oldu.'
                ];
            }
        } elseif ($islem === 'ilan_ekle') {
            $ad       = trim($_POST['ad'] ?? '');
            $tur      = $_POST['tur'] ?? '';
            $cinsiyet = $_POST['cinsiyet'] ?? '';
            $irk      = trim($_POST['irk'] ?? '');
            $boyut    = trim($_POST['boyut'] ?? '');
            $yas      = trim($_POST['yas'] ?? '');
            $saglik   = trim($_POST['saglik_durumu'] ?? '');
            $aciklama = trim($_POST['aciklama'] ?? '');

            if ($ad === '' || !in_array($tur, ['Kedi', 'Köpek'], true) || !in_array($cinsiyet, ['Dişi', 'Erkek'], true) || $irk === '' || $yas === '' || $saglik === '' || $aciklama === '') {
                $_SESSION['flash'] = ['err', 'Lütfen tüm zorunlu ilan bilgilerini doldurun.'];
            } else {
                $pdo->prepare("
                    INSERT INTO hayvanlar (ad, tur, cinsiyet, irk, boyut, yas, saglik_durumu, aciklama, durum)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Müsait')
                ")->execute([$ad, $tur, $cinsiyet, $irk, $boyut !== '' ? $boyut : null, $yas, $saglik, $aciklama]);
                $_SESSION['flash'] = ['ok', $ad . ' ilanı eklendi.'];
            }
        } elseif ($islem === 'ilan_sil') {
            $id = (int)($_POST['hayvan_id'] ?? 0);
            $pdo->prepare("DELETE FROM hayvanlar WHERE id = ?")->execute([$id]);
            $_SESSION['flash'] = ['info', 'İlan silindi.'];
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash'] = ['err', 'İşlem sırasında veritabanı hatası oluştu.'];
    }

    header('Location: panel.php');
    exit;
}

$izinli = ['Tümü', 'Bekliyor', 'Onaylandı', 'Reddedildi', 'Kapandı'];
$filtre = $_GET['durum'] ?? 'Tümü';
if (!in_array($filtre, $izinli, true)) {
    $filtre = 'Tümü';
}

$sayaclar = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM basvurular WHERE durum = 'Bekliyor') AS bekleyen,
      (SELECT COUNT(*) FROM basvurular WHERE durum = 'Onaylandı') AS onaylanan,
      (SELECT COUNT(*) FROM hayvanlar WHERE durum = 'Müsait') AS musait,
      (SELECT COUNT(*) FROM hayvanlar WHERE durum = 'Sahiplendirildi') AS sahiplendirildi
")->fetch();

if ($filtre === 'Tümü') {
    $basvurular = $pdo->query("
        SELECT b.*, h.ad AS hayvan_adi, h.durum AS hayvan_durum
        FROM basvurular b
        JOIN hayvanlar h ON h.id = b.hayvan_id
        ORDER BY FIELD(b.durum, 'Bekliyor', 'Onaylandı', 'Reddedildi', 'Kapandı'), b.basvuru_tarihi DESC
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT b.*, h.ad AS hayvan_adi, h.durum AS hayvan_durum
        FROM basvurular b
        JOIN hayvanlar h ON h.id = b.hayvan_id
        WHERE b.durum = ?
        ORDER BY b.basvuru_tarihi DESC
    ");
    $stmt->execute([$filtre]);
    $basvurular = $stmt->fetchAll();
}

$hayvanlar = $pdo->query("SELECT * FROM hayvanlar ORDER BY durum ASC, id DESC")->fetchAll();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Barınak Yönetici Paneli</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <header>
    <div class="container topbar">
      <a class="brand" href="panel.php">🐾 Barınak Yönetici Paneli</a>
      <nav>
        <a href="../index.php" target="_blank" rel="noopener">Siteyi Gör</a>
        <a href="cikis.php">Çıkış (<?= e($_SESSION['admin_kullanici']) ?>)</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></div>
    <?php endif; ?>

    <section class="stats">
      <div class="stat"><span>Bekleyen Başvuru</span><strong><?= (int)$sayaclar['bekleyen'] ?></strong></div>
      <div class="stat"><span>Onaylanan</span><strong><?= (int)$sayaclar['onaylanan'] ?></strong></div>
      <div class="stat"><span>Yuva Bekleyen Hayvan</span><strong><?= (int)$sayaclar['musait'] ?></strong></div>
      <div class="stat"><span>Sahiplendirilen</span><strong><?= (int)$sayaclar['sahiplendirildi'] ?></strong></div>
    </section>

    <h2>Başvurular</h2>
    <div class="filters">
      <?php foreach ($izinli as $f): ?>
        <a class="<?= $filtre === $f ? 'active' : '' ?>" href="?durum=<?= urlencode($f) ?>"><?= e($f) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="table-wrap" style="margin-top: 10px;">
      <table>
        <thead>
          <tr>
            <th>Takip Kodu</th>
            <th>Hayvan</th>
            <th>Başvuran</th>
            <th>Ev & Deneyim</th>
            <th>Gerekçe</th>
            <th>Durum</th>
            <th>İşlem</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($basvurular)): ?>
            <tr><td colspan="7">Bu filtrede başvuru yok.</td></tr>
          <?php else: ?>
            <?php foreach ($basvurular as $b): ?>
              <tr>
                <td><strong><?= e($b['takip_kodu']) ?></strong></td>
                <td><?= e($b['hayvan_adi']) ?></td>
                <td>
                  <strong><?= e($b['ad_soyad']) ?></strong><br>
                  <?= e($b['telefon']) ?><br>
                  <?= e($b['eposta']) ?><br>
                  İlçe: <?= e($b['ilce']) ?>
                </td>
                <td>
                  <?= e($b['ev_tipi']) ?> (<?= $b['bahceli_mi'] ? 'Bahçeli' : 'Bahçesiz' ?>)<br>
                  Çocuk: <?= e($b['cocuk_var_mi']) ?><br>
                  Başka hayvan: <?= e($b['hayvan_var_mi']) ?><br>
                  Deneyim: <?= e($b['deneyim_var_mi']) ?>
                </td>
                <td><?= nl2br(e($b['gerekce'])) ?></td>
                <td><span class="badge <?= e($b['durum']) ?>"><?= e($b['durum']) ?></span></td>
                <td>
                  <?php if ($b['durum'] === 'Bekliyor' && $b['hayvan_durum'] === 'Müsait'): ?>
                    <form method="POST" style="margin-bottom: 6px;" onsubmit="return confirm('Bu başvuruyu onaylayınca hayvan Sahiplendirildi olur ve diğer bekleyen başvurular otomatik kapanır. Emin misiniz?');">
                      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['admin_csrf']) ?>">
                      <input type="hidden" name="islem" value="onayla">
                      <input type="hidden" name="basvuru_id" value="<?= (int)$b['id'] ?>">
                      <button class="btn btn-success btn-sm" type="submit">Onayla</button>
                    </form>
                    <form method="POST" onsubmit="return confirm('Reddetmek istediğinize emin misiniz?');">
                      <input type="hidden" name="csrf_token" value="<?= e($_SESSION['admin_csrf']) ?>">
                      <input type="hidden" name="islem" value="reddet">
                      <input type="hidden" name="basvuru_id" value="<?= (int)$b['id'] ?>">
                      <button class="btn btn-danger btn-sm" type="submit">Reddet</button>
                    </form>
                  <?php else: ?>
                    <span>Tamamlandı</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="card" style="margin-top: 28px;">
      <h2 style="margin-top: 0;">Yeni İlan Ekle</h2>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['admin_csrf']) ?>">
        <input type="hidden" name="islem" value="ilan_ekle">
        <div class="row-2">
          <div>
            <label>Hayvanın Adı</label>
            <input type="text" name="ad" required maxlength="100">
          </div>
          <div>
            <label>Tür</label>
            <select name="tur" required>
              <option value="Kedi">Kedi</option>
              <option value="Köpek">Köpek</option>
            </select>
          </div>
          <div>
            <label>Cinsiyet</label>
            <select name="cinsiyet" required>
              <option value="Dişi">Dişi</option>
              <option value="Erkek">Erkek</option>
            </select>
          </div>
          <div>
            <label>Irk / Renk</label>
            <input type="text" name="irk" required placeholder="Örn: Melez (tekir)">
          </div>
          <div>
            <label>Boyut (opsiyonel)</label>
            <input type="text" name="boyut" placeholder="Küçük boy / Orta boy / Büyük boy">
          </div>
          <div>
            <label>Yaş</label>
            <input type="text" name="yas" required placeholder="Örn: 1 yaş">
          </div>
        </div>
        <label>Aşı / Kısırlaştırma</label>
        <input type="text" name="saglik_durumu" required placeholder="Örn: Aşıları tam, kısırlaştırılmış">
        <label>Tanıtım Yazısı</label>
        <textarea name="aciklama" rows="2" required></textarea>
        <p><button class="btn btn-primary" type="submit">İlanı Yayınla</button></p>
      </form>
    </div>

    <h2>Mevcut İlanlar (<?= count($hayvanlar) ?>)</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Ad</th><th>Bilgi</th><th>Sağlık</th><th>Durum</th><th>İşlem</th></tr>
        </thead>
        <tbody>
          <?php foreach ($hayvanlar as $h): ?>
            <tr>
              <td><strong><?= e($h['ad']) ?></strong></td>
              <td><?= e($h['cinsiyet'] . ' ' . mb_strtolower($h['tur'], 'UTF-8') . ' · ' . $h['irk'] . ($h['boyut'] ? ' · ' . $h['boyut'] : '') . ' · ' . $h['yas']) ?></td>
              <td><?= e($h['saglik_durumu']) ?></td>
              <td><span class="badge <?= e($h['durum']) ?>"><?= e($h['durum']) ?></span></td>
              <td>
                <form method="POST" onsubmit="return confirm('İlanı ve bağlı başvuruları silmek istediğinize emin misiniz?');">
                  <input type="hidden" name="csrf_token" value="<?= e($_SESSION['admin_csrf']) ?>">
                  <input type="hidden" name="islem" value="ilan_sil">
                  <input type="hidden" name="hayvan_id" value="<?= (int)$h['id'] ?>">
                  <button class="btn btn-danger btn-sm" type="submit">Sil</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>