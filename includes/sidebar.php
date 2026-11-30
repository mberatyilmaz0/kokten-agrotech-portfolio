<?php 
// includes/sidebar.php
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    /* TÜM SIDEBAR İÇİN KUTU MODELİ DÜZELTMESİ (Taşmaları Önler) */
    .sidebar * {
        box-sizing: border-box;
    }

    /* --- SIDEBAR SCROLLBAR (Özel Kaydırma Çubuğu Tasarımı) --- */
    .sidebar-menu::-webkit-scrollbar { width: 4px; }
    .sidebar-menu::-webkit-scrollbar-track { background: transparent; }
    .sidebar-menu::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
    .sidebar-menu::-webkit-scrollbar-thumb:hover { background: #d90429; }
    .sidebar-menu { scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, 0.1) transparent; }

    /* --- ANA YAPI (Sol Menü Konumu ve Boyutları) --- */
    .sidebar { 
        width: 280px; 
        background: linear-gradient(180deg, #0f1115 0%, #161b22 100%);
        color: #a0aec0; 
        display: flex;
        flex-direction: column; /* İçeriği dikey dizer */
        height: 100vh; /* Tam ekran yüksekliği */
        position: sticky; /* Sayfa kaydırılsa da sabit kalır */
        top: 0; 
        box-shadow: 5px 0 25px rgba(0,0,0,0.4);
        z-index: 1000;
        font-family: 'Inter', sans-serif;
        border-right: 1px solid rgba(255,255,255,0.03);
    }

    /* --- LOGO ALANI --- */
    .sidebar-header {
        padding: 30px 20px 20px 20px;
        text-align: center;
        flex-shrink: 0; /* Küçülmeyi engeller */
    }
    .sidebar-header img {
        max-height: 45px;
        filter: drop-shadow(0 0 15px rgba(217, 4, 41, 0.4));
        transition: transform 0.4s;
    }
    .sidebar-header:hover img { transform: scale(1.08); }

    /* --- PROFİL KARTI (Yönetici Bilgisi) --- */
    .admin-profile {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px 15px;
        margin: 0 15px 15px 15px;
        background: rgba(255, 255, 255, 0.03); /* Yarı saydam arka plan */
        border: 1px solid rgba(255, 255, 255, 0.05);
        border-radius: 12px;
        backdrop-filter: blur(5px);
        flex-shrink: 0;
    }
    .admin-avatar {
        width: 38px; height: 38px;
        background: linear-gradient(135deg, #d90429, #ff4d6d);
        color: white;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 1rem;
        box-shadow: 0 4px 10px rgba(217, 4, 41, 0.2);
    }
    .admin-info h4 { margin: 0; color: #fff; font-size: 0.9rem; font-weight: 600; }
    .admin-info span { font-size: 0.7rem; color: #34d399; display: flex; align-items: center; gap: 5px; }
    .status-dot { width: 6px; height: 6px; background: #34d399; border-radius: 50%; box-shadow: 0 0 5px #34d399; }

    /* --- MENÜ ALANI (Linkler) --- */
    .sidebar-menu { 
        flex: 1; /* Kalan boşluğu doldurur */
        overflow-y: auto; /* İçerik taşarsa kaydırma çubuğu çıkar */
        padding: 0 15px; 
        margin-bottom: 15px;
    }
    .sidebar-menu ul { list-style: none; padding: 0; margin: 0; }
    
    /* Menü Başlıkları (GENEL BAKIŞ vb.) */
    .menu-label {
        color: #4b5563;
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin: 20px 0 8px 12px;
    }

    .sidebar-menu li { margin-bottom: 4px; }

    .sidebar-menu a { 
        display: flex; 
        align-items: center; 
        gap: 12px; 
        padding: 12px 16px; 
        color: #9ca3af; 
        text-decoration: none; 
        border-radius: 10px; 
        font-size: 0.9rem; 
        font-weight: 500; 
        transition: all 0.2s ease;
    }
    .sidebar-menu a i { width: 20px; text-align: center; font-size: 1.1rem; color: #6b7280; transition: 0.3s; }
    .sidebar-menu a:hover { background-color: rgba(255, 255, 255, 0.05); color: #f3f4f6; }
    .sidebar-menu a:hover i { color: #d90429; transform: scale(1.1); }

    /* Aktif Sayfa Stili */
    .sidebar-menu a.active { 
        background: linear-gradient(90deg, rgba(217, 4, 41, 0.15) 0%, rgba(217, 4, 41, 0.05) 100%);
        color: #d90429; 
        border-left: 3px solid #d90429;
        border-radius: 4px 10px 10px 4px;
    }
    .sidebar-menu a.active i { color: #d90429; text-shadow: 0 0 10px rgba(217, 4, 41, 0.5); }

    /* --- ALT KISIM (Çıkış Butonu Alanı) --- */
    .sidebar-footer {
        padding: 15px; /* Padding azaltıldı */
        border-top: 1px solid rgba(255,255,255,0.05);
        background: #0f1115;
        flex-shrink: 0; /* Küçülmeyi engeller */
    }
    .logout-btn {
        display: flex; align-items: center; justify-content: center; gap: 10px;
        width: 100%;
        padding: 12px;
        background: rgba(220, 38, 38, 0.1);
        color: #ef4444;
        border: 1px solid rgba(220, 38, 38, 0.2);
        border-radius: 10px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: 0.3s;
        box-sizing: border-box; /* BU SATIR TAŞMAYI ENGELLER */
    }
    .logout-btn:hover {
        background: #dc2626;
        color: white;
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
    }
</style>

<aside class="sidebar">
    <div class="sidebar-header">
        <a href="dashboard.php" style="text-decoration:none;">
            <img src="../assets/img/logo.png" alt="Admin Panel" onerror="this.style.display='none'; document.getElementById('text-logo').style.display='block';">
            <h2 id="text-logo" style="display:none; color:white; margin:0; font-family:'Inter', sans-serif; font-weight:800; font-size:1.8rem;">
                KÖKTEN<span style="color:#d90429;">AGRO</span>
            </h2>
        </a>
    </div>

    <div class="admin-profile">
        <div class="admin-avatar">A</div>
        <div class="admin-info">
            <h4>Yönetici</h4>
            <span><div class="status-dot"></div> Çevrimiçi</span>
        </div>
    </div>

    <nav class="sidebar-menu">
        <ul>
            <div class="menu-label">GENEL BAKIŞ</div>
            <li><a href="dashboard.php" class="<?php echo ($aktif_sayfa == 'dashboard') ? 'active' : ''; ?>"><i class="fas fa-chart-pie"></i><span>Dashboard</span></a></li>
            <li class="<?= ($aktif_sayfa == 'islem_gecmisi') ? 'active' : '' ?>"><a href="islem_gecmisi.php"><i class="fas fa-history"></i><span>İşlem Geçmişi</span></a></li>

            <div class="menu-label">MAĞAZA & SATIŞ</div>
            <li><a href="urun_yonetimi.php" class="<?php echo ($aktif_sayfa == 'urunler') ? 'active' : ''; ?>"><i class="fas fa-tractor"></i><span>Ürün Yönetimi</span></a></li>
            <li><a href="kategoriler.php" class="<?php echo ($aktif_sayfa == 'kategoriler') ? 'active' : ''; ?>"><i class="fas fa-layer-group"></i><span>Kategoriler</span></a></li>
            <li><a href="teklifler.php" class="<?php echo ($aktif_sayfa == 'teklifler') ? 'active' : ''; ?>"><i class="fas fa-file-invoice-dollar"></i><span>Gelen Teklifler</span></a></li>

            <div class="menu-label">İÇERİK YÖNETİMİ</div>
            <li><a href="anasayfa_yonetimi.php" class="<?php echo ($aktif_sayfa == 'anasayfa') ? 'active' : ''; ?>"><i class="fas fa-home"></i><span>Anasayfa</span></a></li>
            <li><a href="hakkimizda_yonetimi.php" class="<?php echo ($aktif_sayfa == 'hakkimizda') ? 'active' : ''; ?>"><i class="fas fa-info-circle"></i><span>Hakkımızda</span></a></li>
            <li><a href="iletisim_mesajlari.php" class="<?php echo ($aktif_sayfa == 'mesajlar') ? 'active' : ''; ?>"><i class="fas fa-comments"></i><span>İletişim</span></a></li>

            <div class="menu-label">YÖNETİM</div>
            <li><a href="uyeler.php" class="<?php echo ($aktif_sayfa == 'uyeler') ? 'active' : ''; ?>"><i class="fas fa-users"></i><span>Üyeler</span></a></li>
            <li><a href="ayarlar.php" class="<?php echo ($aktif_sayfa == 'ayarlar') ? 'active' : ''; ?>"><i class="fas fa-sliders-h"></i><span>Site Ayarları</span></a></li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Oturumu Kapat</span>
        </a>
    </div>
</aside>