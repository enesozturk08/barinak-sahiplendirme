CREATE DATABASE IF NOT EXISTS barinak_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;

USE barinak_db;

CREATE TABLE IF NOT EXISTS hayvanlar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ad VARCHAR(100) NOT NULL,
  tur ENUM('Kedi', 'Köpek') NOT NULL,
  cinsiyet ENUM('Dişi', 'Erkek') NOT NULL,
  irk VARCHAR(100) NOT NULL,
  boyut VARCHAR(40) DEFAULT NULL,
  yas VARCHAR(40) NOT NULL,
  saglik_durumu VARCHAR(150) NOT NULL,
  aciklama TEXT NOT NULL,
  durum ENUM('Müsait', 'Sahiplendirildi') NOT NULL DEFAULT 'Müsait',
  olusturma_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS basvurular (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hayvan_id INT NOT NULL,
  takip_kodu VARCHAR(20) NOT NULL UNIQUE,
  ad_soyad VARCHAR(120) NOT NULL,
  telefon VARCHAR(30) NOT NULL,
  eposta VARCHAR(150) NOT NULL,
  ilce VARCHAR(100) NOT NULL,
  ev_tipi ENUM('Apartman', 'Müstakil') NOT NULL,
  bahceli_mi TINYINT(1) NOT NULL DEFAULT 0,
  cocuk_var_mi VARCHAR(100) NOT NULL,
  hayvan_var_mi VARCHAR(100) NOT NULL,
  deneyim_var_mi ENUM('Evet', 'Hayır') NOT NULL,
  gerekce TEXT NOT NULL,
  aydinlatma_okundu TINYINT(1) NOT NULL DEFAULT 1,
  durum ENUM('Bekliyor', 'Onaylandı', 'Reddedildi', 'Kapandı') NOT NULL DEFAULT 'Bekliyor',
  basvuru_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  islem_tarihi DATETIME DEFAULT NULL,
  INDEX idx_hayvan_durum (hayvan_id, durum),
  CONSTRAINT fk_basvuru_hayvan
    FOREIGN KEY (hayvan_id) REFERENCES hayvanlar(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS yoneticiler (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
  sifre_hash VARCHAR(255) NOT NULL,
  olusturma_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

INSERT INTO hayvanlar (id, ad, tur, cinsiyet, irk, boyut, yas, saglik_durumu, aciklama, durum) VALUES
(1, 'Boncuk', 'Kedi', 'Dişi', 'Melez (tekir)', NULL, '1 yaş', 'Kısırlaştırılmış', 'Meraklı ve oyuncu Boncuk, pencere kenarında uyuyabileceği sıcak bir yuva arıyor.', 'Müsait'),
(2, 'Şans', 'Köpek', 'Erkek', 'Melez', 'Orta boy', '3 yaş', 'Aşıları tam', 'Enerjik ve insan canlısı Şans, uzun yürüyüşlerde ona eşlik edecek bir aile bekliyor.', 'Müsait'),
(3, 'Duman', 'Kedi', 'Erkek', 'Melez (gri)', NULL, '2 yaş', 'Aşıları tam', 'Sakin ve uysal Duman, huzurlu bir evin yeni üyesi olmaya hazır.', 'Müsait'),
(4, 'Fındık', 'Köpek', 'Dişi', 'Melez', 'Küçük boy', '5 aylık', 'Aşıları devam ediyor', 'Minik Fındık, sabırla eğitilip sevgiyle büyütüleceği bir yuva arıyor.', 'Müsait'),
(5, 'Pamuk', 'Kedi', 'Dişi', 'Melez (beyaz)', NULL, '3 yaş', 'Kısırlaştırılmış', 'Kucağı seven, uysal Pamuk, akşamları yanına kıvrılacağı bir aile arıyor.', 'Müsait'),
(6, 'Karamel', 'Köpek', 'Erkek', 'Golden retriever melezi', 'Büyük boy', '2 yaş', 'Aşıları tam', 'Neşeli Karamel top peşinde koşmaya bayılıyor. Hareketli aileler için harika bir arkadaş.', 'Müsait'),
(7, 'Zeytin', 'Kedi', 'Dişi', 'Melez (siyah)', NULL, '6 aylık', 'Aşıları devam ediyor', 'Minik kâşif Zeytin her kutuya girmeden rahat edemiyor. Oyun dolu bir ev arıyor.', 'Müsait'),
(8, 'Paşa', 'Köpek', 'Erkek', 'Kangal melezi', 'Büyük boy', '7 yaş', 'Aşıları tam, kısırlaştırılmış', 'Olgun ve sakin Paşa, huzurlu yürüyüşleri ve yumuşak bir minderi seviyor.', 'Müsait'),
(9, 'Limon', 'Kedi', 'Erkek', 'Melez (sarman)', NULL, '1 yaş', 'Aşıları tam', 'Konuşkan Limon sizi kapıda karşılamaya ve gününüzü dinlemeye hazır.', 'Müsait'),
(10, 'Bulut', 'Köpek', 'Dişi', 'Terrier melezi', 'Küçük boy', '4 yaş', 'Kısırlaştırılmış', 'Biraz çekingen Bulut, sabırlı ve sevgi dolu bir ailede açılmayı bekliyor.', 'Müsait')
ON DUPLICATE KEY UPDATE ad = VALUES(ad);

-- Hemen test edebilmen için 3 sahte demo başvuru
INSERT INTO basvurular
  (hayvan_id, takip_kodu, ad_soyad, telefon, eposta, ilce, ev_tipi, bahceli_mi, cocuk_var_mi, hayvan_var_mi, deneyim_var_mi, gerekce, aydinlatma_okundu, durum)
VALUES
  (1, 'BRN-DEMO1001', 'Ayşe Yılmaz', '0500 000 00 01', 'ayse.demo@example.com', 'Nilüfer', 'Apartman', 0, 'Hayır', 'Hayır', 'Evet', 'Evden çalışıyorum, Boncuk ile gün boyu ilgilenebilirim.', 1, 'Bekliyor'),
  (1, 'BRN-DEMO1002', 'Mehmet Demir', '0500 000 00 02', 'mehmet.demo@example.com', 'Osmangazi', 'Apartman', 0, 'Evet, 9 yaşında', 'Hayır', 'Hayır', 'Ailecek ilk kez bir kedi dost sahiplenmek istiyoruz.', 1, 'Bekliyor'),
  (2, 'BRN-DEMO1003', 'Zeynep Kaya', '0500 000 00 03', 'zeynep.demo@example.com', 'Yıldırım', 'Müstakil', 1, 'Hayır', 'Hayır', 'Evet', 'Her gün yürüyüş yapıyorum, bahçeli evimiz Şans için çok uygun.', 1, 'Bekliyor')
ON DUPLICATE KEY UPDATE takip_kodu = VALUES(takip_kodu);