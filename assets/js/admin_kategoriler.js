/* assets/js/admin_kategoriler.js */

document.addEventListener('DOMContentLoaded', function() {
    
    // PHP'den gelen verileri al
    const data = window.pageData || {};

    // --- BİLDİRİM MESAJLARI (Toast) ---
    if (typeof Swal !== 'undefined') {
        
        // Başarılı işlem mesajı (POST veya GET ile gelen)
        if (data.mesaj) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.mesaj,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            // URL'i temizle (tekrar yenileyince mesaj çıkmasın)
            window.history.replaceState(null, null, window.location.pathname);
        }

        // Hata mesajı
        if (data.hata) {
            Swal.fire({
                icon: 'error',
                title: 'İşlem Başarısız',
                text: data.hata,
                confirmButtonColor: '#d90429'
            });
        }
    }
});

// --- SİLME ONAYI FONKSİYONU (Global Scope) ---
function silmeOnayi(id) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Emin misiniz?',
            text: "Bu kategori silinecek! (İçinde ürün varsa silinemez)",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d90429',
            cancelButtonColor: '#2b2d42',
            confirmButtonText: 'Evet, Sil!',
            cancelButtonText: 'İptal'
        }).then((result) => {
            if (result.isConfirmed) {
                // Onay verilirse silme linkine yönlendir
                window.location.href = '?sil=' + id;
            }
        });
    } else {
        // Fallback (Swal yüklenmezse)
        if(confirm("Bu kategori silinecek! Emin misiniz?")) {
            window.location.href = '?sil=' + id;
        }
    }
}