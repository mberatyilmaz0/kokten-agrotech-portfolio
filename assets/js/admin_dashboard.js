/* assets/js/admin_dashboard.js */
/* Admin panel dashboard sayfasına ait grafiklerin yönetildiği JS dosyası */

document.addEventListener('DOMContentLoaded', function() {
    // Sayfa tamamen yüklendikten sonra çalışır
    
    // PHP tarafından window nesnesine aktarılan dashboard verileri
    const data = window.dashboardData;

    // Eğer veri yoksa hata mesajı basılır ve script durdurulur
    if (!data) {
        console.error("Grafik verileri bulunamadı!");
        return;
    }

    /* =========================================================
       1. ZİYARETÇİ ANALİZİ GRAFİĞİ (LINE CHART)
       Günlük / aylık ziyaretçi tıklama sayılarını gösterir
    ========================================================= */

    // Ziyaretçi grafiğinin çizileceği canvas elementi
    const visitorCtx = document.getElementById('visitorAnalysisChart');

    // Canvas mevcutsa grafik oluşturulur
    if (visitorCtx) {
        new Chart(visitorCtx, {
            type: 'line', // Çizgi grafik türü
            data: {
                // X ekseni etiketleri (tarihler)
                labels: data.visitor.labels,

                // Grafik veri seti
                datasets: [{
                    label: 'Site Tıklama Sayısı', // Grafik etiketi
                    data: data.visitor.data,      // Y ekseni verileri
                    borderColor: '#d90429',       // Çizgi rengi
                    backgroundColor: 'rgba(217, 4, 41, 0.1)', // Alan dolgusu
                    fill: true,                   // Alt alanı doldur
                    tension: 0.4,                 // Çizgi yumuşatma
                    borderWidth: 3,               // Çizgi kalınlığı
                    pointBackgroundColor: '#d90429', // Nokta rengi
                    pointRadius: 4                // Nokta boyutu
                }]
            },
            options: {
                responsive: true,                 // Responsive yapı
                maintainAspectRatio: false,       // Sabit oranı kaldır
                plugins: {
                    legend: {
                        display: false            // Grafik üstü başlık gizli
                    }
                },
                scales: {
                    // Y ekseni ayarları
                    y: {
                        beginAtZero: true,        // Sıfırdan başla
                        grid: {
                            color: 'rgba(0,0,0,0.05)' // Hafif grid çizgileri
                        }
                    },
                    // X ekseni ayarları
                    x: {
                        grid: {
                            display: false        // Dikey grid çizgileri kapalı
                        }
                    }
                }
            }
        });
    }

    /* =========================================================
       2. KATEGORİ DAĞILIMI GRAFİĞİ (DOUGHNUT / PASTA)
       Ürünlerin kategori bazlı dağılımını gösterir
    ========================================================= */

    // Kategori grafiğinin canvas elementi
    const catCtx = document.getElementById('categoryChart');

    // Canvas varsa grafik oluşturulur
    if (catCtx) {
        new Chart(catCtx, {
            type: 'doughnut', // Halka (pasta) grafik
            data: {
                // Kategori isimleri
                labels: data.category.labels,

                // Kategori adetleri
                datasets: [{
                    data: data.category.data,
                    // Her kategori için farklı renkler
                    backgroundColor: [
                        '#d90429',
                        '#2b2d42',
                        '#8d99ae',
                        '#ef233c',
                        '#007bff'
                    ]
                }]
            },
            options: {
                plugins: {
                    legend: {
                        position: 'bottom' // Açıklamalar altta gösterilir
                    }
                }
            }
        });
    }

    /* =========================================================
       3. MESAJ TRAFİĞİ GRAFİĞİ (LINE CHART)
       Günlük gelen mesaj sayısını gösterir
    ========================================================= */

    // Mesaj grafiğinin canvas elementi
    const msgCtx = document.getElementById('messageChart');

    // Canvas mevcutsa grafik çizilir
    if (msgCtx) {
        new Chart(msgCtx, {
            type: 'line', // Çizgi grafik
            data: {
                // Tarih etiketleri
                labels: data.message.labels,

                // Mesaj sayıları
                datasets: [{
                    label: 'Gelen Mesaj',          // Grafik etiketi
                    data: data.message.data,       // Mesaj adetleri
                    borderColor: '#d90429',        // Çizgi rengi
                    backgroundColor: 'rgba(217,4,41,0.1)', // Alan dolgusu
                    fill: true,                    // Alt alan doldur
                    tension: 0.4                  // Yumuşak çizgi
                }]
            },
            options: {
                scales: {
                    // Y ekseni ayarları
                    y: {
                        beginAtZero: true,         // Sıfırdan başla
                        ticks: {
                            stepSize: 1            // Artış miktarı (1'er 1'er)
                        }
                    }
                }
            }
        });
    }
});
