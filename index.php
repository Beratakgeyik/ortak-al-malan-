<?php

$host = "localhost";
$db_name = "coworking_db";
$username = "root";
$password = "";

try {
    $db = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rezervasyon_yap'])) {
    $masa_id = $_POST['masa_id'];
    $kullanici_adi = htmlspecialchars($_POST['kullanici_adi']);

    if (!empty($kullanici_adi)) {
        $sorgu = $db->prepare("CALL sp_rezervasyon_baslat(?, ?)");
        $sorgu->execute([$masa_id, $kullanici_adi]);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['siparis_ver'])) {
    $rez_id = $_POST['rezervasyon_id'];
    $urun_id = $_POST['urun_id'];
    $adet = intval($_POST['adet']);

    if ($adet > 0 && !empty($rez_id)) {
        $sorgu = $db->prepare("INSERT INTO siparisler (rezervasyon_id, urun_id, adet) VALUES (?, ?, ?)");
        $sorgu->execute([$rez_id, $urun_id, $adet]);
        $mesaj = "Sipariş başarıyla odaya gönderildi!";
    }
}

if (isset($_GET['bitir'])) {
    $rez_id = $_GET['bitir'];
    $sorgu = $db->prepare("CALL sp_rezervasyon_bitir(?)");
    $sorgu->execute([$rez_id]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}


$masalar = $db->query("SELECT * FROM vw_masa_durumlari")->fetchAll(PDO::FETCH_ASSOC);
$urunler = $db->query("SELECT * FROM urunler")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ortak Çalışma Alanı ve Kantin Yönetimi</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6fa; margin: 0; padding: 20px; }
        h2 { color: #2c3e50; text-align: center; }
        .kapsayici { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; margin-top: 30px; }
        .masa-kutusu { width: 260px; padding: 20px; border-radius: 12px; color: white; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: transform 0.2s; }
        .masa-kutusu:hover { transform: translateY(-5px); }
        .yesil { background-color: #2ecc71; } 
        .kirmizi { background-color: #e74c3c; } 
        .input-alan { width: 90%; padding: 8px; margin-top: 10px; border: none; border-radius: 6px; font-size: 14px; color: #333; }
        .buton { background: #34495e; color: white; border: none; padding: 8px 12px; margin-top: 10px; cursor: pointer; border-radius: 6px; width: 100%; font-weight: bold; }
        .buton:hover { background: #2c3e50; }
        .siparis-formu { background: rgba(255,255,255,0.2); padding: 10px; border-radius: 8px; margin-top: 15px; }
        .siparis-formu select, .siparis-formu input { width: 95%; padding: 6px; margin-bottom: 5px; border: none; border-radius: 4px; }
        .link-buton { color: white; text-decoration: none; display: block; margin-top: 15px; text-align: center; font-weight: bold; background: rgba(0,0,0,0.2); padding: 8px; border-radius: 6px; }
        .link-buton:hover { background: rgba(0,0,0,0.4); }
        .bildirim { background: #2ade69; color: white; padding: 10px; text-align: center; border-radius: 6px; max-width: 400px; margin: 10px auto; }
    </style>
</head>
<body>

<h2>🖥️ Ortak Çalışma Alanı Masa ve Kantin Paneli</h2>

<?php if(isset($mesaj)): ?>
    <div class="bildirim"><?= $mesaj ?></div>
<?php endif; ?>

<div class="kapsayici">
    <?php foreach ($masalar as $masa): ?>
        
        <?php if ($masa['masa_durumu'] == 'bos'): ?>
            <div class="masa-kutusu yesil">
                <h3><?= htmlspecialchars($masa['masa_adi']) ?></h3>
                <p>💰 Saatlik Ücret: <strong><?= $masa['saatlik_ucret'] ?> TL</strong></p>
                <p>🟢 Durum: <strong>Boş</strong></p>
                <hr style="border-color: rgba(255,255,255,0.3)">
                
                <form method="POST" action="">
                    <input type="hidden" name="masa_id" value="<?= $masa['masa_id'] ?>">
                    <label style="font-size:12px;">Müşteri Adı:</label>
                    <input type="text" name="kullanici_adi" class="input-alan" placeholder="Ad Soyad giriniz" required>
                    <button type="submit" name="rezervasyon_yap" class="buton">Giriş Yap / Başlat</button>
                </form>
            </div>

        <?php else: ?>
            <div class="masa-kutusu kirmizi">
                <h3><?= htmlspecialchars($masa['masa_adi']) ?></h3>
                <p>👤 Oturan: <strong><?= htmlspecialchars($masa['oturan_kisi']) ?></strong></p>
                <p>🕒 Giriş: <strong><?= date('H:i', strtotime($masa['giris_zamani'])) ?></strong></p>
                <p>☕ Kantin Borcu: <strong><?= $masa['toplam_kantin_borcu'] ?> TL</strong></p>
                
                <div class="siparis-formu">
                    <span style="font-size: 13px; font-weight: bold; display:block; margin-bottom:5px;">☕ Hızlı Sipariş:</span>
                    <form method="POST" action="">
                        <input type="hidden" name="rezervasyon_id" value="<?= $masa['aktif_rezervasyon_id'] ?>">
                        <select name="urun_id" required>
                            <?php foreach ($urunler as $urun): ?>
                                <option value="<?= $urun['id'] ?>"><?= htmlspecialchars($urun['urun_adi']) ?> (<?= $urun['fiyat'] ?> TL)</option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="adet" value="1" min="1" required style="width: 50px;">
                        <button type="submit" name="siparis_ver" class="buton" style="background:#2980b9;">Siparişi Gönder</button>
                    </form>
                </div>

                <a href="?bitir=<?= $masa['aktif_rezervasyon_id'] ?>" class="link-buton" onclick="return confirm('Masa boşaltılacak ve hesap kesilecek. Emin misiniz?')">🛑 Hesabı Kes / Masayı Aç</a>
            </div>
        <?php endif; ?>

    <?php endforeach; ?>
</div>

</body>
</html>