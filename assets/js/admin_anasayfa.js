/* assets/js/admin_anasayfa.js */
/* Admin panel ana sayfasına özel JavaScript işlemleri */

document.addEventListener('DOMContentLoaded', function() {
    // DOM (Sayfa içeriği) tamamen yüklendiğinde bu blok çalışır.
    
    /* =========================================================
       1. PHP'DEN GELEN MESAJLARIN İŞLENMESİ
       Sayfa yenilendiğinde PHP tarafında oluşturulan 'window.pageData'
       değişkenini okuyarak kullanıcıya bildirim gösterir.
    ========================================================= */

    // PHP'den gelen veri var mı kontrol et, yoksa boş obje ata
    const data = window.pageData || {};

    // SweetAlert kütüphanesi sayfada mevcutsa işlemleri yap
    if (typeof Swal !== 'undefined') {

        /* ---------- HATA MESAJI GÖSTERİMİ ---------- */
        // Eğer backend'den bir hata mesajı geldiyse (errorMessage doluysa)
        if (data.errorMessage) {
            Swal.fire({ 
                icon: 'error', 
                title: 'Hata', 
                text: data.errorMessage 
            });
        }

        /* ---------- BAŞARI DURUM MESAJLARI ---------- */
        
        // Durum: Video Eklendi
        if (data.status === 'video_eklendi') {
            Swal.fire({ 
                icon: 'success', 
                title: 'Başarılı', 
                text: 'Video başarıyla yüklendi.', 
                timer: 2000, 
                showConfirmButton: false 
            }).then(() => cleanUrl()); // Mesaj kapandıktan sonra URL'yi temizle
        }

        // Durum: Video Silindi
        else if (data.status === 'video_silindi') {
            Swal.fire({ 
                icon: 'success', 
                title: 'Silindi', 
                text: 'Video başarıyla silindi.', 
                timer: 2000, 
                showConfirmButton: false 
            }).then(() => cleanUrl());
        }

        // Durum: Yeni Vitrin Bloğu Eklendi
        else if (data.status === 'eklendi') {
            Swal.fire({ 
                icon: 'success', 
                title: 'Eklendi', 
                text: 'Yeni vitrin bloğu eklendi.', 
                timer: 1500, 
                showConfirmButton: false 
            }).then(() => cleanUrl());
        }

        // Durum: Vitrin Bloğu Güncellendi
        else if (data.status === 'guncellendi') {
            Swal.fire({ 
                icon: 'success', 
                title: 'Güncellendi', 
                text: 'Kayıt başarıyla güncellendi.', 
                timer: 1500, 
                showConfirmButton: false 
            }).then(() => cleanUrl());
        }

        // Durum: Genel Kayıt Silindi
        else if (data.status === 'silindi') {
            Swal.fire({ 
                icon: 'success', 
                title: 'Silindi', 
                text: 'Kayıt başarıyla silindi.', 
                timer: 1500, 
                showConfirmButton: false 
            }).then(() => cleanUrl());
        }
    }
});

/* =========================================================
   URL TEMİZLEME FONKSİYONU
   İşlem bittikten sonra adres çubuğundaki GET parametrelerini 
   (?durum=eklendi vb.) temizler. Böylece sayfa yenilenince 
   aynı mesaj tekrar çıkmaz.
========================================================= */
function cleanUrl() {
    if (window.history.replaceState) {
        // Mevcut URL'yi parametresiz haliyle değiştirir
        window.history.replaceState(null, null, window.location.pathname);
    }
}

/* =========================================================
   2. VİDEO SİLME ONAY FONKSİYONU
   Video silme butonuna tıklandığında çalışır.
   id: Silinecek videonun veritabanı ID'si
========================================================= */
window.videoSil = function(id) {

    // Kullanıcıya onay sorusu sor
    Swal.fire({
        title: 'Videoyu Sil?',
        text: "Bu video kalıcı olarak silinecek!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33', // Silme butonu kırmızı olsun
        cancelButtonColor: '#3085d6', // İptal butonu mavi olsun
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'İptal'
    }).then((result) => {

        // Eğer kullanıcı "Evet, Sil" derse
        if (result.isConfirmed) {
            // İlgili ID ile silme işlemini tetiklemek için sayfayı yönlendir
            window.location.href = '?video_sil_id=' + id;
        }
    });
};

/* =========================================================
   3. GENEL SİLME ONAY FONKSİYONU
   Vitrin blokları veya diğer öğeleri silmek için kullanılır.
   id: Silinecek kaydın ID'si
========================================================= */
window.silmeOnayi = function(id) {

    // Kullanıcıya onay sorusu sor
    Swal.fire({
        title: 'Emin misiniz?',
        text: "Bu vitrin bloğu kalıcı olarak silinecek!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'İptal'
    }).then((result) => {

        // Onay verilirse silme parametresiyle sayfayı yönlendir
        if (result.isConfirmed) {
            window.location.href = '?sil_id=' + id;
        }
    });
};