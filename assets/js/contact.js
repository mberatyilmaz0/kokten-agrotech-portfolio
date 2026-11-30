/* assets/js/contact.js */

document.addEventListener('DOMContentLoaded', function() {
    // Sayfa içeriği (HTML) tamamen yüklendiğinde bu blok çalışır
    
    // --- 1. AOS (Animasyon) Başlatma ---
    if (typeof AOS !== 'undefined') {
        // Animasyon kütüphanesini başlat (Süre: 1sn, Tekrar etme: hayır)
        AOS.init({ duration: 1000, once: true });
    }

    // --- 2. PHP'den Gelen Bildirimleri Yakala (SweetAlert) ---
    // PHP tarafında oluşturulan veri varsa al, yoksa boş obje ata
    const data = window.pageData || {};

    if (data.message && typeof Swal !== 'undefined') {
        // Eğer bir mesaj varsa ve SweetAlert kütüphanesi yüklüyse bildirimi göster
        Swal.fire({
            title: data.type === 'success' ? 'Başarılı!' : 'Hata!',
            text: data.message, // Mesaj içeriği
            icon: data.type, // İkon türü ('success' veya 'error')
            confirmButtonColor: '#d90429'
        });
        
        // Opsiyonel: Sayfa yenilendiğinde mesajın tekrar çıkmaması için URL temizleme
        // window.history.replaceState(null, null, window.location.pathname);
    }

    // --- 3. Sıkça Sorulan Sorular (Akordiyon) Mantığı ---
    const accordionHeaders = document.querySelectorAll('.accordion-header');

    accordionHeaders.forEach(button => {
        button.addEventListener('click', () => {
            const accordionItem = button.parentElement;
            
            // Diğer açık olanları kapat (Sadece bir tane açık kalsın istiyorsan)
            document.querySelectorAll('.accordion-item').forEach(item => {
                // Tıklanan öğe dışındaki diğer tüm öğelerden 'active' sınıfını kaldır
                if (item !== accordionItem) {
                    item.classList.remove('active');
                }
            });

            // Tıklananı aç/kapat (Toggle işlemi)
            accordionItem.classList.toggle('active');
        });
    });

});