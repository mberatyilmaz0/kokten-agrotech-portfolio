<?php 
// includes/header.php

// --- 1. OTURUM VE VERİTABANI BAĞLANTISI ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db_baglanti.php';

// --- 2. BAKIM MODU KONTROLÜ ---
try {
    $bakim_sorgu = $pdo->query("SELECT bakim_modu FROM ayarlar WHERE id = 1");
    $bakim_ayar = $bakim_sorgu->fetch(PDO::FETCH_ASSOC);
    $su_anki_sayfa = basename($_SERVER['SCRIPT_NAME']);
    
    // Bakım modu 1 ise ve şu anki sayfa bakım sayfası değilse yönlendir
    if (isset($bakim_ayar['bakim_modu']) && (int)$bakim_ayar['bakim_modu'] === 1) {
        if ($su_anki_sayfa != 'bakim.php') {
            header("Location: bakim.php");
            exit;
        }
    }
} catch (Exception $e) { }

// Mevcut sayfa adını al (Menüde aktif class'ı eklemek için)
$currentPage = basename($_SERVER['SCRIPT_NAME']); 
?>

<style>
    /* --- 3. AÇILIR MENÜ STİLLERİ --- */
    /* Kapsayıcı */
    .ozel-menu-kapsayici {
        position: relative;
        display: inline-block;
        height: 100%;
    }
    
    /* Açılır Menü Kutusu - BAŞLANGIÇTA KESİNLİKLE GİZLİ */
    .ozel-acilir-menu {
        display: none !important; 
        position: absolute;
        right: 0;
        top: 100%;
        background-color: #fff;
        min-width: 180px;
        box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        border-radius: 8px;
        z-index: 99999;
        padding: 8px 0;
        border: 1px solid #e2e8f0;
        list-style: none !important;
        margin: 0 !important;
    }

    /* SADECE Mouse üzerine gelince GÖSTER (Hover Efekti) */
    .ozel-menu-kapsayici:hover .ozel-acilir-menu {
        display: block !important;
    }

    /* Link Tasarımları */
    .ozel-acilir-menu li {
        display: block;
        margin: 0;
        padding: 0;
    }

    .ozel-acilir-menu li a {
        color: #333 !important;
        padding: 10px 15px;
        text-decoration: none;
        display: flex !important;
        align-items: center;
        gap: 8px;
        font-size: 0.9rem;
        transition: all 0.2s;
        background: transparent;
        width: 100%;
        box-sizing: border-box;
    }

    .ozel-acilir-menu li a:hover {
        background-color: #f8f9fa;
        color: #d90429 !important;
        padding-left: 20px; 
    }

    /* Hesabım Butonu */
    .ozel-hesap-butonu {
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
        cursor: default; 
        height: 100%;
    }
</style>

<div id="page-loader">
    <div class="loader-content">
        <img src="assets/img/ciftlogo.png" alt="Yükleniyor..." class="loader-logo">
    </div>
</div>

<header class="main-header">
    <div class="container">
        <a href="anasayfa.php" class="logo-container">
            <img src="assets/img/logo.png" alt="Kökten Agrotech Logo" class="logo">
        </a>
        
        <nav class="main-nav">
            <ul>
                <li><a href="anasayfa.php" class="transition-link <?php echo ($currentPage == 'anasayfa.php') ? 'active' : ''; ?>">Anasayfa</a></li>
                <li><a href="hakkimizda.php" class="transition-link <?php echo ($currentPage == 'hakkimizda.php') ? 'active' : ''; ?>">Hakkımızda</a></li>
                <li><a href="urunler.php" class="transition-link <?php echo ($currentPage == 'urunler.php') ? 'active' : ''; ?>">Ürünler</a></li>
                <li><a href="iletisim.php" class="transition-link <?php echo ($currentPage == 'iletisim.php') ? 'active' : ''; ?>">İletişim</a></li>
                
                <li>
                    <a href="sepet.php" class="transition-link" style="position: relative;">
                        <i class="fas fa-shopping-cart"></i> Sepetim
                        <span id="sepet-sayisi" style="
                            position: absolute;
                            top: -8px;
                            right: -10px;
                            background: #d90429;
                            color: white;
                            border-radius: 50%;
                            padding: 2px 6px;
                            font-size: 10px;
                            font-weight: bold;
                            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
                        ">
                            <?php echo isset($_SESSION['sepet']) ? array_sum($_SESSION['sepet']) : 0; ?>
                        </span>
                    </a>
                </li>

                <?php if (isset($_SESSION['uye_id'])): ?>
                    <li class="ozel-menu-kapsayici">
                        <a href="javascript:void(0);" class="ozel-hesap-butonu">
                            <i class="fas fa-user-circle"></i> 
                            <?php echo htmlspecialchars($_SESSION['uye_ad'] ?? 'Hesabım'); ?> 
                            <i class="fas fa-caret-down" style="font-size: 0.8em;"></i>
                        </a>
                        
                        <ul class="ozel-acilir-menu">
                            <li>
                                <a href="hesabim.php" class="transition-link">
                                    <i class="fas fa-user-edit" style="color: #4a5568;"></i> Hesabım
                                </a>
                            </li>
                            <li style="border-top: 1px solid #eee; margin-top: 5px; padding-top: 5px;">
                                <a href="cikis.php" style="color: #e53e3e !important;">
                                    <i class="fas fa-sign-out-alt"></i> Çıkış Yap
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li><a href="giris.php" class="transition-link <?php echo ($currentPage == 'giris.php') ? 'active' : ''; ?>">Giriş Yap</a></li>
                <?php endif; ?>

            </ul>
        </nav>
    </div>
</header>

<script>
    // --- 7. SAYFA GEÇİŞ EFEKTLERİ (LOADER) ---
    document.addEventListener('DOMContentLoaded', function() {
        const loader = document.getElementById('page-loader');
        const links = document.querySelectorAll('.transition-link');
        
        // Sayfa tamamen yüklendiğinde loader'ı gizle
        window.addEventListener('load', function() {
            setTimeout(() => { loader.classList.add('gizli'); }, 300);
        });
        
        // Geri butonuyla gelindiğinde loader'ın takılmasını önle
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) { loader.classList.add('gizli'); }
        });

        // Linklere tıklandığında loader'ı göster ve geçiş yap
        links.forEach(link => {
            link.addEventListener('click', function(e) {
                const targetUrl = this.getAttribute('href');
                // Boş linkler veya JS fonksiyonları için çalışma
                if (!targetUrl || targetUrl === '#' || targetUrl === '' || targetUrl.startsWith('javascript')) {
                    return; 
                }
                // Yeni sekmede açılan linkler için çalışma
                if (e.ctrlKey || e.metaKey || this.target === '_blank') return;
                
                e.preventDefault();
                loader.classList.remove('gizli'); // Loader'ı göster
                setTimeout(function() {
                    window.location.assign(targetUrl); // Sayfaya git
                }, 400); 
            });
        });
    });
</script>