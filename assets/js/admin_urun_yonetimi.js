/* assets/js/admin_urun_yonetimi.js */

// --- 1. SİLME ONAYI FONKSİYONU (Global) ---
// HTML tarafında onclick="silmeOnayi(5)" şeklinde çağrılabilmesi için window nesnesine tanımlıyoruz.
window.silmeOnayi = function(id) {
    // SweetAlert kütüphanesi yüklü mü kontrol et
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Emin misiniz?',
            text: "Bu ürünü silmek istediğinize emin misiniz? Bu işlem geri alınamaz!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d90429',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Evet, Sil!',
            cancelButtonText: 'Vazgeç'
        }).then((result) => {
            if (result.isConfirmed) {
                // Kullanıcı onay verirse, sayfayı PHP silme parametresiyle yenile (?sil_id=5 gibi)
                window.location.href = "?sil_id=" + id;
            }
        });
    } else {
        // Fallback: Eğer SweetAlert yüklenemezse standart tarayıcı onayı kullan
        if(confirm("Bu ürünü silmek istediğinize emin misiniz?")) {
            window.location.href = "?sil_id=" + id;
        }
    }
};

document.addEventListener('DOMContentLoaded', function() {
    
    // --- 2. ANA RESİM ÖNİZLEME (Tekil Dosya) ---
    const mainInput = document.getElementById('resim');
    const mainPreview = document.getElementById('main-preview-area');
    
    if (mainInput && mainPreview) {
        mainInput.addEventListener('change', function() {
            // Yeni bir dosya seçildiğinde önceki önizlemeyi temizle
            mainPreview.innerHTML = ''; 
            
            if (this.files[0]) {
                // Dosyayı sunucuya yüklemeden tarayıcıda okumak için FileReader kullanıyoruz
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    // Okuma tamamlandığında img etiketini oluştur ve ekle
                    const img = document.createElement('img');
                    img.src = e.target.result; // Base64 formatında resim verisi
                    mainPreview.appendChild(img);
                }
                
                // Dosyayı okumayı başlat
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    // --- 3. EK RESİMLER ÖNİZLEME (Çoklu Dosya / Galeri) ---
    const galleryInput = document.getElementById('ek_resimler');
    const galleryPreview = document.getElementById('gallery-preview-area');
    
    if (galleryInput && galleryPreview) {
        galleryInput.addEventListener('change', function() {
            galleryPreview.innerHTML = ''; // Önceki galeriyi temizle
            
            // Seçilen tüm dosyaları döngüye al (Array.from ile dosya listesini diziye çeviriyoruz)
            Array.from(this.files).forEach(file => {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    // Her bir resim için kapsayıcı div ve img etiketi oluştur
                    const thumb = document.createElement('div');
                    thumb.className = 'preview-thumb-container';
                    
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'preview-thumb';
                    
                    thumb.appendChild(img);
                    galleryPreview.appendChild(thumb);
                }
                
                reader.readAsDataURL(file);
            });
        });
    }
});