<?php
session_start();
require_once __DIR__ . '/config/baglan.php';

if (empty($_SESSION['csrf_form'])) {
    $_SESSION['csrf_form'] = bin2hex(random_bytes(32));
}

$hata = '';
$sonuc = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_form'], $_POST['csrf_token'])) {
        $hata = 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.';
    } else {
        $hayvanId   = (int)($_POST['hayvan_id'] ?? 0);
        $adSoyad    = trim($_POST['ad_soyad'] ?? '');
        $telefon    = trim($_POST['telefon'] ?? '');
        $eposta     = trim($_POST['eposta'] ?? '');
        $ilce       = trim($_POST['ilce'] ?? '');
        $evTipi     = $_POST['ev_tipi'] ?? '';
        $bahceliMi  = isset($_POST['bahceli_mi']) ? 1 : 0;
        $cocukVarMi = trim($_POST['cocuk_var_mi'] ?? '');
        $hayvanVar  = trim($_POST['hayvan_var_mi'] ?? '');
        $deneyim    = $_POST['deneyim_var_mi'] ?? '';
        $gerekce    = trim($_POST['gerekce'] ?? '');
        $aydinlatma = isset($_POST['aydinlatma_okundu']) ? 1 : 0;

        if (
            $hayvanId <= 0 || $adSoyad === '' || $telefon === '' || !filter_var($eposta, FILTER_VALIDATE_EMAIL) ||
            $ilce === '' || !in_array($evTipi, ['Apartman', 'Müstakil'], true) ||
            $cocukVarMi === '' || $hayvanVar === '' || !in_array($deneyim, ['Evet', 'Hayır'], true) ||
            $gerekce === '' || $aydinlatma !== 1
        ) {
            $hata = 'Lütfen tüm alanları eksiksiz doldurun, geçerli bir e-posta girin ve aydınlatma metnini onaylayın.';
        } else {
            $sorgu = $pdo->prepare("SELECT id, ad, durum FROM hayvanlar WHERE id = ?");
            $sorgu->execute([$hayvanId]);
            $hayvan = $sorgu->fetch();

            if (!$hayvan || $hayvan['durum'] !== 'Müsait') {
                $hata = 'Seçtiğiniz dostumuz artık sahiplendirildi. Lütfen başka bir ilana göz atın.';
            } else {
                $takipKodu = 'BRN-' . strtoupper(bin2hex(random_bytes(4)));
                $ekle = $pdo->prepare("
                    INSERT INTO basvurular
                      (hayvan_id, takip_kodu, ad_soyad, telefon, eposta, ilce, ev_tipi, bahceli_mi, cocuk_var_mi, hayvan_var_mi, deneyim_var_mi, gerekce, aydinlatma_okundu, durum)
                    VALUES
                      (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'Bekliyor')
                ");
                $ekle->execute([
                    $hayvanId, $takipKodu, $adSoyad, $telefon, $eposta, $ilce,
                    $evTipi, $bahceliMi, $cocukVarMi, $hayvanVar, $deneyim, $gerekce
                ]);

                $sonuc = [
                    'takip_kodu' => $takipKodu,
                    'hayvan_adi' => $hayvan['ad'],
                    'eposta'     => $eposta,
                ];
            }
        }
    }
}

$hayvanlar = $pdo->query("SELECT id, ad, tur, cinsiyet, yas FROM hayvanlar WHERE durum = 'Müsait' ORDER BY ad ASC")->fetchAll();
$seciliId = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int)($_POST['hayvan_id'] ?? 0) : (int)($_GET['hayvan_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sahiplendirme Başvuru Formu</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header>
    <div class="container topbar">
      <a class="brand" href="index.php">🐾 Barınak Sahiplendirme</a>
      <nav>
        <a href="index.php">İlanlar</a>
        <a href="durum_sorgula.php">Başvuru Sorgula</a>
        <a href="admin/giris.php">Yönetici Girişi</a>
      </nav>
    </div>
  </header>

  <main class="narrow">
    <div class="card">
      <?php if ($sonuc): ?>
        <span class="badge Bekliyor">Bekliyor</span>
        <h1>Başvurunuz Alındı</h1>
        <p><?= e(durum_mesaji('Bekliyor', $sonuc['hayvan_adi'])) ?></p>
        <p><strong>Başvurulan can:</strong> <?= e($sonuc['hayvan_adi']) ?></p>
        <p><strong>Takip Kodunuz:</strong><br><span class="code"><?= e($sonuc['takip_kodu']) ?></span></p>
        <p>Durumunuzu sorgulamak için bu kodu ve <strong><?= e($sonuc['eposta']) ?></strong> adresinizi saklayın.</p>
        <a class="btn btn-primary" href="durum_sorgula.php">Durum Sorgula</a>
        <a class="btn btn-outline" href="index.php">İlanlara Dön</a>
      <?php else: ?>
        <h1>Sahiplendirme Başvuru Formu</h1>
        <?php if ($hata): ?>
          <div class="alert alert-err"><?= e($hata) ?></div>
        <?php endif; ?>

        <?php if (empty($hayvanlar)): ?>
          <p>Şu anda yuva bekleyen aktif ilan bulunmuyor.</p>
        <?php else: ?>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_form']) ?>">

            <label for="hayvan_id">Sahiplenmek İstediğiniz Can</label>
            <select id="hayvan_id" name="hayvan_id" required>
              <option value="">Seçiniz...</option>
              <?php foreach ($hayvanlar as $h): ?>
                <option value="<?= (int)$h['id'] ?>" <?= $seciliId === (int)$h['id'] ? 'selected' : '' ?>>
                  <?= e($h['ad'] . ' · ' . $h['cinsiyet'] . ' ' . mb_strtolower($h['tur'], 'UTF-8') . ' · ' . $h['yas']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <div class="row-2">
              <div>
                <label for="ad_soyad">Ad Soyad</label>
                <input type="text" id="ad_soyad" name="ad_soyad" required maxlength="120">
              </div>
              <div>
                <label for="telefon">Telefon</label>
                <input type="tel" id="telefon" name="telefon" required maxlength="30" placeholder="05XX XXX XX XX">
              </div>
              <div>
                <label for="eposta">E-posta</label>
                <input type="email" id="eposta" name="eposta" required maxlength="150">
              </div>
              <div>
                <label for="ilce">İlçe</label>
                <input type="text" id="ilce" name="ilce" required maxlength="100">
              </div>
              <div>
                <label for="ev_tipi">Ev Tipi</label>
                <select id="ev_tipi" name="ev_tipi" required>
                  <option value="Apartman">Apartman</option>
                  <option value="Müstakil">Müstakil</option>
                </select>
              </div>
              <div>
                <label for="deneyim_var_mi">Daha önce hayvan baktınız mı?</label>
                <select id="deneyim_var_mi" name="deneyim_var_mi" required>
                  <option value="Evet">Evet</option>
                  <option value="Hayır">Hayır</option>
                </select>
              </div>
            </div>

            <label class="check">
              <input type="checkbox" name="bahceli_mi" value="1">
              <span>Eviniz bahçeli mi?</span>
            </label>

            <div class="row-2">
              <div>
                <label for="cocuk_var_mi">Evde çocuk var mı?</label>
                <input type="text" id="cocuk_var_mi" name="cocuk_var_mi" required maxlength="100" placeholder="Hayır / Evet, 7 yaşında">
              </div>
              <div>
                <label for="hayvan_var_mi">Evde başka hayvan var mı?</label>
                <input type="text" id="hayvan_var_mi" name="hayvan_var_mi" required maxlength="100" placeholder="Hayır / Evet, 1 kedi">
              </div>
            </div>

            <label for="gerekce">Neden onu sahiplenmek istiyorsunuz?</label>
            <textarea id="gerekce" name="gerekce" rows="4" required></textarea>

            <label class="check">
              <input type="checkbox" name="aydinlatma_okundu" value="1" required>
              <span><a href="aydinlatma.php" target="_blank" rel="noopener">Sahiplendirme Başvurusu Aydınlatma Metni</a>'ni okudum.</span>
            </label>

            <p style="margin-top: 18px;">
              <button class="btn btn-primary" type="submit">Başvuruyu Gönder</button>
              <a class="btn btn-outline" href="index.php">Vazgeç</a>
            </p>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>