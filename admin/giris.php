<?php
session_start();
require_once __DIR__ . '/../config/baglan.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: panel.php');
    exit;
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$yoneticiSayisi = (int)$pdo->query("SELECT COUNT(*) FROM yoneticiler")->fetchColumn();
$ilkKurulum = ($yoneticiSayisi === 0);
$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['login_csrf'], $_POST['csrf_token'])) {
        $hata = 'Güvenlik doğrulaması başarısız.';
    } else {
        $kullanici = trim($_POST['kullanici_adi'] ?? '');
        $sifre = $_POST['sifre'] ?? '';

        if ($ilkKurulum) {
            if ($kullanici === '' || strlen($sifre) < 6) {
                $hata = 'Kullanıcı adı girin ve en az 6 karakterli bir şifre belirleyin.';
            } else {
                $hash = password_hash($sifre, PASSWORD_DEFAULT);
                $ekle = $pdo->prepare("INSERT INTO yoneticiler (kullanici_adi, sifre_hash) VALUES (?, ?)");
                $ekle->execute([$kullanici, $hash]);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$pdo->lastInsertId();
                $_SESSION['admin_kullanici'] = $kullanici;
                $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
                header('Location: panel.php');
                exit;
            }
        } else {
            $stmt = $pdo->prepare("SELECT id, kullanici_adi, sifre_hash FROM yoneticiler WHERE kullanici_adi = ?");
            $stmt->execute([$kullanici]);
            $yonetici = $stmt->fetch();

            if ($yonetici && password_verify($sifre, $yonetici['sifre_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$yonetici['id'];
                $_SESSION['admin_kullanici'] = $yonetici['kullanici_adi'];
                $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
                header('Location: panel.php');
                exit;
            }
            $hata = 'Kullanıcı adı veya şifre hatalı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Yönetici Girişi</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <main class="narrow" style="max-width: 420px; margin-top: 60px;">
    <div class="card">
      <h1><?= $ilkKurulum ? 'İlk Yönetici Hesabını Oluştur' : 'Yönetici Girişi' ?></h1>
      <?php if ($ilkKurulum): ?>
        <div class="alert alert-info">Henüz yönetici hesabı yok. Tek seferlik olarak kendi kullanıcı adını ve şifreni belirle.</div>
      <?php endif; ?>
      <?php if ($hata): ?>
        <div class="alert alert-err"><?= e($hata) ?></div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['login_csrf']) ?>">
        <label for="kullanici_adi">Kullanıcı Adı</label>
        <input type="text" id="kullanici_adi" name="kullanici_adi" required>

        <label for="sifre">Şifre</label>
        <input type="password" id="sifre" name="sifre" required <?= $ilkKurulum ? 'minlength="6"' : '' ?>>

        <p style="margin-top: 16px;">
          <button class="btn btn-primary" style="width: 100%;" type="submit">
            <?= $ilkKurulum ? 'Hesabı Oluştur ve Panele Gir' : 'Giriş Yap' ?>
          </button>
        </p>
      </form>
      <p style="text-align: center; margin-bottom: 0;"><a href="../index.php">← Ana sayfaya dön</a></p>
    </div>
  </main>
</body>
</html>