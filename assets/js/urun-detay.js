/* assets/js/urun-detay.js */

// --- 1. SEPETE EKLEME VE GALERİ İŞLEMLERİ ---

// Sepete Ekleme Fonksiyonu
// AJAX (Fetch API) kullanarak ürünü sepete ekler ve SweetAlert ile bildirim gösterir.
function sepeteEkle(id) {
    const formData = new FormData();
    formData.append('islem', 'ekle');
    formData.append('urun_id', id);

    fetch('ajax_sepet.php', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        if(data.status === 'success') {
            // Header'daki sepet sayacını güncelle
            const badge = document.getElementById('sepet-sayisi');
            if(badge) badge.innerText = data.count;

            // Başarılı işlem sonrası onay penceresi
            Swal.fire({
                title: 'Sepete Eklendi!',
                text: 'Ürün teklif listenize başarıyla eklendi.',
                icon: 'success',
                showCancelButton: true,
                confirmButtonColor: '#d90429',
                cancelButtonColor: '#8d99ae',
                confirmButtonText: '<i class="fas fa-shopping-cart"></i> Sepete Git',
                cancelButtonText: 'Alışverişe Devam Et',
                reverseButtons: true,
                backdrop: `rgba(0,0,0,0.4)`
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'sepet.php';
                }
            });
        }
    });
}

// Galeri Değişkenleri (PHP'den gelen veriyi window.productImages ile alacağız)
let currentIndex = 0;
const mainImg = document.getElementById('mainImage');
const swipeContainer = document.getElementById('swipe-container');

// Galeri Görünümünü Güncelleme
// Ana resmi değiştirir ve ilgili thumbnail'i aktif yapar.
function updateGallery() {
    if (!mainImg || !window.productImages) return;
    
    // Geçiş efekti için opaklık ayarı
    mainImg.style.opacity = '0.4';
    setTimeout(() => {
        mainImg.src = window.productImages[currentIndex];
        mainImg.style.opacity = '1';
    }, 300);
    
    // Küçük resimlerin (thumbnail) aktiflik durumunu güncelle
    const thumbs = document.querySelectorAll('.thumb-item');
    if(thumbs.length > 0) {
        thumbs.forEach(t => t.classList.remove('active'));
        if(thumbs[currentIndex]) {
            thumbs[currentIndex].classList.add('active');
            // Aktif olan küçük resmi görünür alana kaydır
            thumbs[currentIndex].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }
    }
}

// İleri/Geri Slayt Değişimi
function changeSlide(direction) {
    if (!window.productImages) return;
    
    currentIndex += direction;
    // Döngüsel geçiş (Son resimden başa, baştan sona)
    if (currentIndex >= window.productImages.length) currentIndex = 0;
    else if (currentIndex < 0) currentIndex = window.productImages.length - 1;
    updateGallery();
}

// Belirli bir indekse git (Thumbnail tıklaması)
function setImageByIndex(index) {
    if(currentIndex !== index) {
        currentIndex = index;
        updateGallery();
    }
}

// Swipe (Dokunmatik Kaydırma) Özelliği
// Mobil cihazlar için sağa/sola kaydırma algılaması
let touchStartX = 0; 
let touchEndX = 0;

if (swipeContainer) {
    swipeContainer.addEventListener('touchstart', e => { touchStartX = e.changedTouches[0].screenX; });
    swipeContainer.addEventListener('touchend', e => { touchEndX = e.changedTouches[0].screenX; handleSwipe(); });
}

function handleSwipe() {
    // 50px'den fazla kaydırma yapılırsa slaytı değiştir
    if (touchEndX < touchStartX - 50) changeSlide(1); // Sola kaydır (İleri)
    if (touchEndX > touchStartX + 50) changeSlide(-1); // Sağa kaydır (Geri)
}


// --- 2. 3D MODEL GÖRÜNTÜLEYİCİ (THREE.JS) ---

document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('canvas-container');
    const loadingText = document.getElementById('loading-text');
    
    // Eğer 3D container yoksa (örn: model yüklenmeyecekse) çalışmayı durdur
    if (!container) return;

    // Sahne ve Kamera Kurulumu
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, container.clientWidth / container.clientHeight, 0.1, 1000);
    camera.position.set(8, 5, 8); // Kamera başlangıç pozisyonu

    // Render Ayarları (Gölge, Antialias, Renk Yönetimi)
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setSize(container.clientWidth, container.clientHeight);
    renderer.shadowMap.enabled = true; // Gölgeleri aç
    renderer.shadowMap.type = THREE.PCFSoftShadowMap; // Yumuşak gölge
    renderer.outputEncoding = THREE.sRGBEncoding; 
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    container.appendChild(renderer.domElement);

    // Orbit Kontrolleri (Mouse ile döndürme/yakınlaştırma)
    const controls = new THREE.OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true; // Yumuşak duruş efekti
    controls.dampingFactor = 0.05; 
    controls.maxPolarAngle = Math.PI / 2 - 0.05; // Yerin altına geçmeyi engelle

    // Işıklandırma
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.6); // Genel ortam ışığı
    scene.add(ambientLight);
    
    const dirLight = new THREE.DirectionalLight(0xffffff, 1.2); // Ana ışık kaynağı (Güneş gibi)
    dirLight.position.set(5, 10, 5); 
    dirLight.castShadow = true; // Gölge oluştur
    dirLight.shadow.mapSize.width = 2048; 
    dirLight.shadow.mapSize.height = 2048; 
    scene.add(dirLight);
    
    const fillLight = new THREE.DirectionalLight(0xffffff, 0.5); // Dolgu ışığı (Karanlık yüzeyler için)
    fillLight.position.set(-5, 0, -5); 
    scene.add(fillLight);

    let romorkModel = null;
    const loader = new THREE.GLTFLoader();

    // 1. DIŞ MEKAN (Zemin/Çevre) YÜKLEME
    loader.load('dismekan.glb', (gltf) => {
        const env = gltf.scene; 
        env.scale.set(3, 3, 3);
        env.traverse((node) => { 
            if (node.isMesh) node.receiveShadow = true; // Zemin gölge kabul etsin
            if(node.material) node.material.roughness = 0.8; 
        });
        // Modeli zemine tam oturtma
        const box = new THREE.Box3().setFromObject(env); 
        env.position.y -= box.min.y; 
        scene.add(env);
    }, undefined, (error) => { console.error('Dış mekan hatası:', error); });

    // 2. RÖMORK (Ana Ürün) YÜKLEME
    loader.load("romork.glb", (gltf) => {
        romorkModel = gltf.scene; 
        romorkModel.scale.set(0.06, 0.06, 0.06); // Model boyutlandırma
        romorkModel.position.set(0, 0, 0);
        
        // Gölgelendirme ayarları
        romorkModel.traverse((node) => { 
            if (node.isMesh) { 
                node.castShadow = true; // Gölge düşür
                node.receiveShadow = true; // Gölge al
            } 
        });
        scene.add(romorkModel); 
        
        controls.target.set(0, 1, 0); // Kamera odak noktası
        controls.update();
        if(loadingText) loadingText.style.display = 'none'; // Yükleniyor yazısını gizle
    }, undefined, (error) => { 
        console.error('Römork hatası:', error); 
        if(loadingText) {
            loadingText.innerText = "Model Yüklenemedi"; 
            loadingText.style.color = "red"; 
        }
    });

    // Slider ile Modeli Döndürme
    const slider = document.getElementById('rotationSlider');
    const degreeDisplay = document.getElementById('degreeDisplay');
    
    if (slider && degreeDisplay) {
        slider.addEventListener('input', (e) => {
            const degrees = e.target.value; 
            degreeDisplay.innerText = degrees + '°';
            // Dereceyi Radyan'a çevirip modele uygula
            if (romorkModel) { romorkModel.rotation.y = degrees * (Math.PI / 180); }
        });
    }

    // Kamera ve Modeli Sıfırlama Fonksiyonu (Global)
    window.resetCamera = function() { 
        controls.reset(); 
        if(romorkModel) { 
            romorkModel.rotation.y = 0; 
            if(slider) slider.value = 0; 
            if(degreeDisplay) degreeDisplay.innerText = "0°"; 
        } 
    };

    // Animasyon Döngüsü (Sürekli Render)
    function animate() { 
        requestAnimationFrame(animate); 
        controls.update(); 
        renderer.render(scene, camera); 
    }
    animate();

    // Pencere Boyutu Değişince (Resize)
    window.addEventListener('resize', () => {
        const width = container.clientWidth; 
        const height = container.clientHeight;
        camera.aspect = width / height; 
        camera.updateProjectionMatrix(); 
        renderer.setSize(width, height);
    });
});