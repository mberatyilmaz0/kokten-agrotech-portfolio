document.addEventListener('DOMContentLoaded', function() {
    
    // --- AOS Animasyon Başlatma ---
    if (typeof AOS !== 'undefined') {
        AOS.init({ duration: 1000, once: true });
    }

    // --- VİDEO OYNATMA MANTIĞI ---
    // PHP'den gelen video listesini window nesnesinden alıyoruz
    const videoList = window.heroVideoList || [];
    const player = document.getElementById('heroPlayer');

    // Eğer video oynatıcı varsa ve birden fazla video varsa döngü kur
    if (player && videoList.length > 1) {
        
        let currentVideoIndex = 0;

        // Her 5 saniyede bir videoyu değiştir
        setInterval(() => {
            
            // 1. Adım: Videoyu yavaşça gizle (Fade Out)
            player.classList.add('fade-out');

            // 2. Adım: CSS geçiş süresi kadar bekle (0.5sn) ve yeni videoyu yükle
            setTimeout(() => {
                currentVideoIndex++;
                
                // Liste sonuna geldiyse başa dön
                if (currentVideoIndex >= videoList.length) {
                    currentVideoIndex = 0;
                }

                // Yeni video kaynağını ata ve yükle
                player.src = videoList[currentVideoIndex];
                player.load();
                
                // Tarayıcı otomatik oynatma hatasını önlemek için Promise kontrolü
                var playPromise = player.play();
                if (playPromise !== undefined) {
                    playPromise.then(_ => {
                        // Video başarıyla başladı
                    }).catch(error => {
                        console.log("Otomatik oynatma engellendi: " + error);
                    });
                }

                // 3. Adım: Videoyu tekrar görünür yap (Fade In)
                player.classList.remove('fade-out');

            }, 500); // 500ms = CSS transition süresi

        }, 5000); // 5000ms = 5 saniye

    } else if (player) {
        // Eğer tek video varsa veya liste boşsa sadece döngüye al (loop)
        player.loop = true;
    }
});