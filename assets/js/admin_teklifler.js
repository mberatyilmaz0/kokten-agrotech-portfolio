/* assets/js/admin_teklifler.js */

document.addEventListener('DOMContentLoaded', function() {
    // Sayfa içeriği tamamen yüklendiğinde çalışır
    
    // PHP'den gelen verileri al (Eğer tanımlıysa)
    const data = window.pageData || {};

    // --- SİLME İŞLEMİ SONRASI TOAST MESAJI ---
    // SweetAlert kütüphanesi yüklü ise çalışır
    if (typeof Swal !== 'undefined') {
        // URL'deki GET parametrelerini (örn: ?mesaj=silindi) yakala
        const urlParams = new URLSearchParams(window.location.search);
        
        // Eğer silme işlemi başarılıysa kullanıcıya bildirim göster
        if (urlParams.get('mesaj') === 'silindi') {
            // Sağ üst köşede çıkan küçük bildirim (Toast) ayarları
            const Toast = Swal.mixin({ 
                toast: true, 
                position: 'top-end', 
                showConfirmButton: false, 
                timer: 3000, // 3 saniye ekranda kalır
                timerProgressBar: true
            });
            Toast.fire({ icon: 'success', title: 'Kayıt başarıyla silindi' });
            
            // Bildirimden sonra URL'yi temizle (Sayfa yenilendiğinde tekrar mesaj çıkmasın)
            window.history.replaceState(null, null, window.location.pathname);
        }
    }
});

// --- SİLME ONAYI FONKSİYONU (Global Scope) ---
// HTML'deki onclick="silmeOnayi(ID, 'kaynak')" ile tetiklenir
function silmeOnayi(id, kaynak) {
    // SweetAlert yüklü ise modern pencere aç
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Silmek istediğinize emin misiniz?', 
            text: "Bu işlem geri alınamaz!", 
            icon: 'warning',
            showCancelButton: true, 
            confirmButtonColor: '#d90429', // Kırmızı onay butonu
            cancelButtonColor: '#64748b', // Gri iptal butonu
            confirmButtonText: 'Evet, Sil', 
            cancelButtonText: 'İptal'
        }).then((result) => {
            // Kullanıcı 'Evet' butonuna basarsa silme URL'sine yönlendir
            if (result.isConfirmed) { 
                window.location.href = "?sil_id=" + id + "&kaynak_tur=" + kaynak; 
            }
        });
    } else {
        // Fallback: SweetAlert çalışmazsa standart tarayıcı onayı kullan
        if(confirm("Silmek istediğinize emin misiniz?")) {
            window.location.href = "?sil_id=" + id + "&kaynak_tur=" + kaynak; 
        }
    }
}