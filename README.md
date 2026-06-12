# Uluslararası Film Araştırmaları Sempozyumu - turkishfilmstudies.com

Statik, multi-page, full responsive ve full SEO altyapılı HTML/CSS sempozyum sitesi. cPanel üzerinde yayınlanmak üzere hazırlanmıştır.

## Teknoloji

- **HTML5** semantik yapı
- **CSS3** mobile-first (özel değişkenler, grid, flexbox)
- **Vanilla JavaScript** (framework/CDN yok)
- **Tema:** Koyu lacivert (#0a1628) + altın (#c9a961)
- **Tipografi:** Playfair Display (başlıklar) + Inter (metin)
- **Hiçbir dış bağımlılık yok**

## Dizin Yapısı

```
turkishfilmstudies.com/
├── index.html                    Ana sayfa
├── hakkimizda.html               Hakkımızda
├── amac-kapsam.html              Amaç / Kapsam
├── duzenleme-kurulu.html         Düzenleme Kurulu
├── bilim-kurulu.html             Bilim Kurulu
├── basvuru-sartlari.html         Başvuru Şartları
├── onemli-tarihler.html          Önemli Tarihler
├── kayit.html                    Kayıt
├── degerlendirme-sureci.html     Değerlendirme Süreci
├── hakem-kilavuzu.html           Hakem Kılavuzu
├── sunum-metin-yayini.html       Sunum ve Metin Yayını
├── gizlilik-bildirimi.html       Gizlilik Bildirimi (KVKK)
├── iletisim.html                 İletişim
├── 404.html                      404 sayfası
├── sitemap.xml                   SEO sitemap
├── robots.txt                    Arama motoru yönergeleri
├── humans.txt                    Ekip bilgisi
├── site.webmanifest              PWA manifest
├── .htaccess                     Apache SEO + güvenlik + performans
├── assets/
│   ├── css/
│   │   ├── style.css             Ana stil
│   │   └── responsive.css        Media query'ler
│   ├── js/
│   │   └── main.js               Hamburger, sayaç, animasyonlar
│   └── img/
│       ├── favicon.svg           Site simgesi
│       └── og-image.jpg          Sosyal medya paylaşım görseli
└── README.md                     Bu dosya
```

## cPanel Yükleme Adımları

### 1. Dosyaları Yükle

**Yöntem A: Zip + Extract (önerilen)**
1. Bu klasörü `turkishfilmstudies.com.zip` adıyla sıkıştırın
2. cPanel → File Manager → `public_html/` dizinine gidin
3. "Upload" ile zip dosyasını yükleyin
4. Zip üzerine sağ tıklayıp "Extract" seçin
5. Tüm dosyaları `public_html/` kök dizinine taşıyın

**Yöntem B: FTP (FileZilla)**
1. FTP bilgileriyle bağlanın
2. `public_html/` dizinine tüm dosyaları yükleyin
3. Dosya izinleri: HTML/CSS/JS = 644, klasörler = 755

### 2. SSL Sertifikası

1. cPanel → SSL/TLS Status
2. `turkishfilmstudies.com` için AutoSSL ile ücretsiz Let's Encrypt sertifikası etkinleştirin
3. .htaccess dosyasındaki HTTPS yönlendirmesi otomatik çalışacaktır

### 3. DNS Kontrolü

Domain `turkishfilmstudies.com` A kaydı cPanel sunucu IP'sine yönlendirilmiş olmalı.

### 4. Test

- https://turkishfilmstudies.com/ adresini ziyaret edin
- Tüm sayfaları gezin (özellikle mobilde)
- https://turkishfilmstudies.com/sitemap.xml → erişilebilir olmalı
- https://turkishfilmstudies.com/robots.txt → erişilebilir olmalı
- Google Search Console'a sitemap gönderin

## SEO Kontrol Listesi

Tüm sayfalar aşağıdaki SEO öğelerini içerir:

- Title tag (sayfa adı + site adı)
- Meta description (160 karakter)
- Meta keywords
- Canonical URL
- Open Graph (Facebook/LinkedIn)
- Twitter Card
- JSON-LD Structured Data (Schema.org)
- Breadcrumb navigasyon
- Semantik HTML5
- Mobile viewport
- Hreflang (yalnızca Türkçe)

## Erişilebilirlik (WCAG 2.1 AA)

- Skip-to-content linki
- ARIA labels ve roles
- Klavye ile gezinilebilir
- `prefers-reduced-motion` desteği
- Yeterli kontrast oranı
- Semantik landmark'lar

## Performans Optimizasyonları

- Gzip sıkıştırma (.htaccess)
- Browser cache (.htaccess)
- Preconnect/DNS-prefetch (Google Fonts)
- `font-display: swap`
- `loading="lazy"` ve `decoding="async"` (görseller)
- Minimal JavaScript (vanilla)

## Bakım

- Her sayfadaki `<head>` bloğu ve `<footer>` aynıdır
- Güncelleme/değişiklik için `sed` veya editör ile toplu değişiklik yapılabilir
- Sitemap.xml güncellemesi: tarih değişikliklerini `lastmod` alanında güncelleyin
- Site haritası güncellemesi: yeni sayfa eklenirse `sitemap.xml` ve `.htaccess` ErrorDocument kısmını güncelleyin

## Sayfa Ekleme

Yeni bir sayfa eklemek için:
1. Mevcut bir sayfayı şablon olarak kopyalayın
2. `<head>` içindeki title, description, canonical, og:url değiştirin
3. İçeriği güncelleyin
4. `sitemap.xml` içine yeni URL'yi ekleyin
5. Header nav menüsüne bağlantıyı ekleyin (tüm sayfalarda)

## Desteklenen Tarayıcılar

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobil tarayıcılar (iOS Safari, Chrome Android)

## Lisans

Tüm hakları Film Araştırmaları Derneği'ne aittir. © 2026
