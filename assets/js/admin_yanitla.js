/* assets/js/admin_yanitla.js */

// --- Butonu Kilitleme Fonksiyonu (Global) ---
// Form gönderilirken çift tıklamayı önlemek için butonu pasif hale getirir.
function btnKitle() {
    const btn = document.getElementById('gonderBtn');
    if (btn) {
        btn.disabled = true; // Butonu tıklanamaz yap
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...'; // Yükleniyor animasyonu ekle
    }
}

document.addEventListener('DOMContentLoaded', function() {
    
    // PHP'den gelen verileri al (Başarı/Hata durumu ve mesajları)
    const data = window.pageData || {};

    // --- Mail Gönderim Sonucu (Toast/Popup) ---
    // SweetAlert kütüphanesi yüklü ise bildirim işlemlerini başlat
    if (typeof Swal !== 'undefined') {
        
        // Durum: BAŞARILI
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success', 
                title: 'Başarılı!', 
                text: 'Mail başarıyla gönderildi.', 
                confirmButtonColor: '#d90429'
            }).then(() => { 
                // Kullanıcı "Tamam"a basınca teklifler listesine yönlendir
                window.location.href = 'teklifler.php'; 
            });
        } 
        // Durum: HATA
        else if (data.status === 'error') {
            Swal.fire({
                icon: 'error', 
                title: 'Mail Gönderilemedi!', 
                html: 'Hata Detayı: <span style="color:red;">' + data.errorMsg + '</span>', // Hata detayını göster
                confirmButtonColor: '#2b2d42'
            }).then(() => { 
                // Hata mesajı kapanınca butonu tekrar aktif et (Yeniden deneme için)
                const btn = document.getElementById('gonderBtn');
                if (btn) {
                    btn.disabled = false; 
                    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Yanıtı Gönder'; 
                }
            });
        }
    }
});