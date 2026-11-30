<?php 
    // --- 1. OTURUM VE VERİTABANI BAĞLANTISI ---
    session_start();
    require_once 'includes/db_baglanti.php'; 

    $pageTitle = "Hakkımızda | Kökten AgroTech";
    
    // --- 2. VERİ ÇEKME FONKSİYONU ---
    // Veritabanındaki 'hakkimizda' tablosundan ilgili metinleri çeker.
    function get_hakkimizda_metinleri($pdo) {
        try {
            // Sadece metin sütunları çekiliyor: hakkimizda_paragraf, misyon, vizyon
            $sql = "SELECT hakkimizda_paragraf, misyon, vizyon
                    FROM hakkimizda WHERE id = 1"; 
            $stmt = $pdo->query($sql);
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Hakkımızda veri çekme hatası: " . $e->getMessage());
            return false;
        }
    }

    // Fonksiyonu çalıştır ve veriyi al
    $hakkimizda_metin_veri = get_hakkimizda_metinleri($pdo);

    // --- 3. VERİ KONTROLÜ VE VARSAYILAN DEĞERLER ---
    // Eğer veritabanından veri gelmezse (?? operatörü ile) varsayılan uyarı metnini göster.
    $ana_paragraf = $hakkimizda_metin_veri['hakkimizda_paragraf'] ?? 'Hakkımızda ana metni Admin panelinden bekleniyor.';
    $misyon_metni = $hakkimizda_metin_veri['misyon'] ?? 'Misyon metni Admin panelinden bekleniyor.';
    $vizyon_metni = $hakkimizda_metin_veri['vizyon'] ?? 'Vizyon metni Admin panelinden bekleniyor.';
    
    // --- 4. SAYFA BAŞLIK VE MENÜLERİN DAHİL EDİLMESİ ---
    include 'includes/head.php'; 
    include 'includes/header.php';
?>

<main id="about-page">
    <section class="page-header" style="background-image: url('assets/img/hakkımızdafoto.jpg');">
        <div class="container">
            <h1 class="page-title">Kökten AgroTech: Geleceğin Tarımı </h1>
            <p class="lead-text">Geleceği Şekillendiren Akıllı Tarım Çözümleri</p>
        </div>
    </section>

    <section class="about-us-content container section-padding">
        <div class="about-section history-section">
            <div class="about-text">
                <h2>Hakkımızda</h2>
                <p><strong>Kökten AgroTech,</strong><?php echo nl2br(htmlspecialchars($ana_paragraf)); ?></p>
            </div>
        </div>
        
        <div class="about-section reverse mission-vision-section">
            <div class="about-text">
                <h2>Misyonumuz & Vizyonumuz</h2>
                <h3>Geleceğe Yön Veren Amaçlarımız</h3>
                
                <p><strong>Misyonumuz:</strong> <?php echo nl2br(htmlspecialchars($misyon_metni)); ?></p>
                <br>
                
                <p><strong>Vizyonumuz:</strong> <?php echo nl2br(htmlspecialchars($vizyon_metni)); ?></p>
            </div>
        </div>
    </section>
    
    <section class="our-values section-padding bg-light-gray"> <div class="container">
            <h2 class="section-title text-center">Değerlerimiz</h2> <div class="values-grid">
                <div class="value-item" data-harf="K">
                    <i class="fas fa-check-circle value-icon"></i> <h3>Kalite Garantisi</h3>
                    <p>Üretimin her aşamasında en yüksek kalite standartlarını uygularız ve ürünlerimizin arkasında dururuz.</p>
                </div>
                <div class="value-item" data-harf="Ö">
                    <i class="fas fa-users value-icon"></i>
                    <h3>Kullanıcı İhtiyaçlarını Esas Alan Yaklaşım</h3>
                    <p>Sektördeki ihtiyaçları erken dönemde fark ederek sahada gerçek karşılığı olan çözümler üretiyoruz.</p>
                </div>
               <div class="value-item" data-harf="K">
                    <i class="fas fa-lightbulb value-icon"></i>
                    <h3>İnovasyon ve Ar-Ge</h3>
                    <p>Alışılmışın dışında düşünerek dinamik ve verimli yaklaşımlarla en iyi çözümlerle üretiyoruz.</p>
                </div>
               <div class="value-item" data-harf="T">
                    <i class="fas fa-leaf value-icon"></i>
                    <h3>Sürdürülebilirlik</h3>
                    <p>Çevreye duyarlı üretim teknikleri kullanır, gelecek nesillere daha yaşanabilir bir dünya bırakmayı hedefleriz.</p>
                </div>
                 <div class="value-item" data-harf="E">
                    <i class="fas fa-tools value-icon"></i>
                    <h3>Güvenilir Servis</h3>
                    <p>Satış sonrası servis ve destek hizmetlerine değer veren bir markayız.</p>
                </div>
                 <div class="value-item" data-harf="N">
                    <i class="fas fa-tractor value-icon"></i>
                    <h3>Tarımın İçinden!</h3>
                    <p>Firmamızın temelleri tarıma dayanmaktadır ve hala aktif olarak tarım yapıyoruz. Bu sayede üretimimiz sahadaki gerçek ihityaçlara uygun çözümler sunuyoruz.</p>
                </div>
            </div>
        </div>
    </section>
</main>
<?php include 'includes/footer.php'; ?>