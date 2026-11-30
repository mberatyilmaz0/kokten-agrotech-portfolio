/* assets/js/sepet.js */

// --- RENK PALETİ ---
const brandColor = '#d90429';
const cancelColor = '#8d99ae';

// --- Miktar Güncelleme ---
function miktarGuncelle(urunId, degisim) {
    // Tıklanan butonun ebeveyn div'ini bul
    // event.target güvenilir olmayabilir, bu yüzden fonksiyon çağrıldığı yerden 'this' ile geçmek daha iyi olurdu ama
    // mevcut yapıyı bozmamak için 'event.target' üzerinden yakalamaya çalışalım.
    // Ancak en doğrusu DOM hiyerarşisine güvenmektir.
    // Basit bir yöntem: o anki inputu urunId ile bulabiliriz (eğer unique ID verirsek)
    // Ama buradaki yapıya göre event.target.parentElement çalışır.
    
    let btn = event.target;
    let input = btn.parentElement.querySelector('.qty-input');
    let yeniAdet = parseInt(input.value) + degisim;
    
    if(yeniAdet < 1) {
        urunuSil(urunId); // 1'in altına düşerse silme fonksiyonunu çağır
        return;
    }

    const data = new FormData();
    data.append('islem', 'guncelle');
    data.append('urun_id', urunId);
    data.append('adet', yeniAdet);

    fetch('ajax_sepet.php', { method: 'POST', body: data })
    .then(r => r.json())
    .then(res => {
        if(res.status === 'success') {
            location.reload(); 
        }
    });
}

// --- Ürün Silme (Özelleştirilmiş Pop-up) ---
function urunuSil(id) {
    Swal.fire({
        title: 'Ürünü Siliyor musunuz?',
        text: "Bu ürün teklif listenizden kaldırılacak.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: brandColor,
        cancelButtonColor: cancelColor,
        confirmButtonText: 'Evet, Sil',
        cancelButtonText: 'Vazgeç',
        reverseButtons: true,
        focusCancel: true,
        background: '#fff',
        backdrop: `rgba(0,0,0,0.4)`
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('islem', 'sil');
            formData.append('urun_id', id);
            
            fetch('ajax_sepet.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(() => {
                Swal.fire({
                    title: 'Silindi!',
                    text: 'Ürün sepetinizden kaldırıldı.',
                    icon: 'success',
                    confirmButtonColor: brandColor,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            });
        }
    })
}

// --- Sepeti Boşaltma (Özelleştirilmiş Pop-up) ---
function sepetiBosalt() {
    Swal.fire({
        title: 'Tüm Listeyi Temizle?',
        html: "Eklediğiniz <b>tüm ürünler</b> silinecek.<br>Bu işlem geri alınamaz!",
        icon: 'warning', 
        showCancelButton: true,
        confirmButtonColor: brandColor,
        cancelButtonColor: cancelColor,
        confirmButtonText: 'Evet, Hepsini Sil',
        cancelButtonText: 'İptal Et',
        reverseButtons: true,
        focusCancel: true
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('islem', 'bosalt');
            
            fetch('ajax_sepet.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Liste Temizlendi',
                    showConfirmButton: false,
                    timer: 1200
                }).then(() => {
                    location.reload();
                });
            });
        }
    })
}