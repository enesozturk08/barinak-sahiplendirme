<?php
$host = '127.0.0.1';
$db   = 'barinak_db';
$user = 'root';
$pass = ''; // XAMPP varsayılanında boş

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Veritabanına bağlanılamadı. XAMPP MySQL açık mı ve sql/veritabani.sql içe aktarıldı mı kontrol edin.');
}

function e($metin): string
{
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

function durum_mesaji(string $durum, string $hayvanAdi): string
{
    switch ($durum) {
        case 'Bekliyor':
            return 'Başvurunuz bize ulaştı, barınak ekibi inceliyor.';
        case 'Onaylandı':
            return 'Tebrikler! Teslim için sizinle iletişime geçeceğiz.';
        case 'Reddedildi':
            return 'Başvurunuz bu kez onaylanmadı. Diğer dostlarımıza göz atabilirsiniz.';
        case 'Kapandı':
            return $hayvanAdi . ' yuvasını buldu 🐾 İlginiz için teşekkür ederiz. Yuva bekleyen başka canlar da var, tanışmak ister misiniz?';
        default:
            return '';
    }
}