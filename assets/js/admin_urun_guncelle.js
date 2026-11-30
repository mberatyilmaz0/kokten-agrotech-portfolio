/* assets/js/admin_urun_guncelle.js */

// --- 1. MEVCUT RESİMLERİ SİLME İŞLEMİ (Global) ---
// HTML'den onclick ile çağrıldığı için window nesnesine ekliyoruz
window.resmiListedenKaldir = function(btn, id) {
    const kutu = document.getElementById('resim-kutu-' + id);
    if (!kutu) return;

    // Eğer zaten işaretliyse (kırmızıysa), silme işlemini geri al
    if (kutu.classList.contains('silinecek')) {
        kutu.classList.remove('silinecek');
        // Oluşturulan gizli inputu kaldır (Artık silinmeyecek)
        const input = document.getElementById('input-sil-' + id);
        if (input) input.remove();
    } else {
        // Silinmek üzere işaretle (Görseli soluklaştır/kızart)
        kutu.classList.add('silinecek');
        
        // Form gönderildiğinde PHP'nin hangi resmin silineceğini anlaması için
        // gizli bir input (hidden input) oluşturup forma ekliyoruz.
        const container = document.getElementById('silinecekler-container');
        if (container) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.id = 'input-sil-' + id;
            input.name = 'silinecek_resimler[]'; // PHP'de dizi olarak alınacak
            input.value = id;
            container.appendChild(input);
        }
    }
};

document.addEventListener('DOMContentLoaded', function() {
    
    // --- 2. ANA RESİM ÖNİZLEME (Tekli) ---
    const mainInput = document.getElementById('ana_resim_input');
    const mainContainer = document.getElementById('ana-resim-container');
    
    if (mainInput && mainContainer) {
        mainInput.addEventListener('change', function() {
            const file = this.files[0]; // Seçilen ilk dosyayı al
            if (file) {
                // Dosyayı sunucuya yüklemeden tarayıcıda okumak için FileReader kullanıyoruz
                const reader = new FileReader();
                reader.onload = function(e) {
                    let img = document.getElementById('mevcut_ana_resim');
                    // Eğer önceden resim yoksa yeni bir img etiketi oluştur
                    if (!img) {
                        img = document.createElement('img');
                        img.id = 'mevcut_ana_resim';
                        img.style.height = '100px';
                        img.style.borderRadius = '6px';
                        img.style.border = '1px solid #ddd';
                        img.style.objectFit = 'cover';
                        mainContainer.appendChild(img);
                    }
                    // Resmin kaynağını (src) okunan dosya verisi yap
                    img.src = e.target.result; 
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // --- 3. YENİ EK RESİMLER ÖNİZLEME (Çoklu) ---
    const galleryInput = document.getElementById('ek_resimler_input');
    const galleryPreview = document.getElementById('yeni-eklenenler-onizleme');

    if (galleryInput && galleryPreview) {
        galleryInput.addEventListener('change', function() {
            galleryPreview.innerHTML = ''; // Önceki önizlemeleri temizle
            
            // Seçilen tüm dosyaları döngüye al
            Array.from(this.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Her resim için yeni bir img elementi oluştur ve ekle
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'preview-thumb'; // CSS sınıfı
                    galleryPreview.appendChild(img);
                }
                reader.readAsDataURL(file);
            });
        });
    }
});