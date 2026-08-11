# SimpleRoute

SimpleRoute is a lightweight, self-hosted route planner built with PHP and JavaScript. It can run directly under XAMPP, be deployed on a normal PHP host, or be reused from another website through its JSON API and small SDK clients.

Enter two addresses, place names, coordinates, or map points and SimpleRoute draws a route, shows distance and estimated travel time, lists the main roads used, detects named bridges, tunnels and ferry crossings, and adds toll information from TollGuru when configured or OpenStreetMap when no API key is available.

## Preview

<img src="./docs/images/simpleroute-preview.png" alt="SimpleRoute route planner preview" width="100%">

## Features

- Address and place search with type-ahead suggestions
- Coordinate input in `latitude, longitude` format
- Route drawing with distance and estimated travel time
- Multiple route alternatives requested from OSRM; the shortest returned alternative is selected
- Street map and satellite view
- Main-road breakdown from route steps
- Bridge and tunnel detection
- Ferry and water-crossing detection
- Automatic toll provider selection
- TollGuru support when an API key is configured
- Automatic TollGuru polyline → origin/destination fallback in `auto` mode
- Keyless OpenStreetMap + Overpass fallback when no key is configured or TollGuru is unavailable
- Toll booth and toll gantry markers on the map
- Vehicle and payment-specific TollGuru totals when available
- Best-effort parsing of OpenStreetMap `charge=*` values in fallback mode
- Vehicle selection for vehicle-specific toll calculations
- Custom vehicle and payment dropdowns
- English interface by default with Turkish language support
- Language choice stored in `localStorage`
- Desktop map point selection with right click
- Mobile map point selection with press-and-hold
- Responsive layout for desktop, tablet and mobile
- JSON API
- PHP SDK
- JavaScript SDK
- Configurable CORS / multi-domain use
- File-based cache and simple API rate limiting
- No database required
- No paid API key required for the included default stack

## Toll data

SimpleRoute can work with or without a commercial toll API.

### Provider order

1. If `tolls.api_key` / `SIMPLEROUTE_TOLLGURU_API_KEY` is configured, SimpleRoute prefers **TollGuru**.
2. With `tollguru_mode=auto`, the exact displayed route polyline is tried first.
3. If that key is not authorized for TollTally / polyline access, SimpleRoute automatically tries TollGuru's standard origin/destination endpoint.
4. If TollGuru is unavailable, denied, or no API key is configured, SimpleRoute falls back to **OpenStreetMap + Overpass**.

The default `auto` mode is useful for TollGuru keys with different product permissions. A TollGuru failure does not prevent the route itself from loading.

### TollGuru configuration

The recommended place for a private key is `config/local.php`:

```php
<?php

return [
    'tolls' => [
        'api_key' => 'YOUR_TOLLGURU_API_KEY',
        'tollguru_mode' => 'auto',
    ],
];
```

`config/local.php` is ignored by Git. The same key can be supplied with:

```text
SIMPLEROUTE_TOLLGURU_API_KEY
```

Supported modes are:

- `auto` — try exact-route polyline first, then standard origin/destination
- `polyline` — use only the exact-route TollGuru polyline endpoint
- `origin_destination` — use only TollGuru's standard origin/destination endpoint

### OpenStreetMap fallback

The keyless fallback queries OpenStreetMap through Overpass and looks for route-near features such as:

- `toll=yes`
- `barrier=toll_booth`
- `highway=toll_gantry`
- vehicle-specific tags such as `toll:motorcar=yes` or `toll:hgv=yes`
- `charge=*` and selected vehicle-specific `charge:*` values
- `payment:*` tags when available

SimpleRoute does not invent toll prices and does not treat an unknown toll as free. A price is added to the OpenStreetMap fallback total only when a simple machine-readable value such as `25 TRY` or `4.50 EUR` is available. Unknown prices are shown as **Price not mapped** instead of `0`.

For a higher-traffic installation, set `SIMPLEROUTE_OVERPASS_URL` to your own or another suitable Overpass instance rather than relying indefinitely on a shared public server.

## Map point selection

Normal map clicks are left alone for navigation and zooming.

On desktop:

1. Right-click the desired map position.
2. Choose **Set as start** or **Set as destination**.

On phones and tablets:

1. Press and hold the desired map position.
2. Choose **Set as start** or **Set as destination**.

The application never overwrites an existing location from an ordinary click or double click.

## Requirements

- PHP 8.1 or newer
- PHP cURL extension recommended
- Apache, nginx, PHP's built-in development server, or XAMPP
- Internet access for the default external map/search/routing data providers

A database and Composer are not required for the default installation.

## XAMPP installation

Copy the `simpleroute` folder to:

```text
C:\xampp\htdocs\simpleroute
```

Start Apache and open:

```text
http://localhost/simpleroute/
```

If the project files are placed directly inside `htdocs`, it can also run from:

```text
http://localhost/
```

## Configuration

The main configuration is in:

```text
config/app.php
```

For machine-specific overrides, copy:

```text
config/local.example.php
```

to:

```text
config/local.php
```

`config/local.php` is ignored by Git.

Useful environment variables include:

```text
SIMPLEROUTE_APP_NAME
SIMPLEROUTE_LOCALE
SIMPLEROUTE_ALLOWED_ORIGINS
SIMPLEROUTE_NOMINATIM_URL
SIMPLEROUTE_AUTOCOMPLETE_URL
SIMPLEROUTE_AUTOCOMPLETE_PUBLIC_URL
SIMPLEROUTE_OSRM_URL
SIMPLEROUTE_TOLLGURU_API_KEY
SIMPLEROUTE_TOLLGURU_MODE
SIMPLEROUTE_TOLLGURU_URL
SIMPLEROUTE_OVERPASS_URL
SIMPLEROUTE_TILE_URL
SIMPLEROUTE_SATELLITE_TILE_URL
SIMPLEROUTE_USER_AGENT
```

## Multi-domain / CORS

By default the API accepts all origins. For a public deployment it is better to define explicit origins:

```text
SIMPLEROUTE_ALLOWED_ORIGINS=https://example.com,https://app.example.com
```

Wildcard subdomains are supported in the configuration layer, so one backend can be used by several frontend domains when required.

## API

### Route

```http
GET /api/route.php?from=Istanbul&to=Ankara
```

or:

```http
POST /api/route.php
Content-Type: application/json
```

```json
{
  "from": "41.0370, 28.9850",
  "to": "39.9334, 32.8597",
  "vehicle": "2AxlesAuto",
  "payment": "tag"
}
```

The response contains the resolved points, route geometry, distance, duration, road details, structures, water crossings and toll information.

### Search

```http
GET /api/search.php?q=mersin&lang=tr&limit=6
```

### Geocode

```http
GET /api/geocode.php?q=Istanbul
```

## PHP SDK

```php
<?php

require __DIR__ . '/sdk/SimpleRouteClient.php';

$client = new SimpleRoute\Sdk\SimpleRouteClient('http://localhost/simpleroute');
$route = $client->route('Istanbul', 'Ankara');

print_r($route);
```

## JavaScript SDK

```html
<script src="/simpleroute/sdk/simpleroute.js"></script>
<script>
  const client = new SimpleRouteClient('http://localhost/simpleroute');

  client.route('Istanbul', 'Ankara').then(console.log);
</script>
```

## Default services

SimpleRoute is designed so providers can be replaced from configuration.

- [Leaflet](https://leafletjs.com/) — interactive map UI
- [OpenStreetMap](https://www.openstreetmap.org/) — map and geographic data
- [Photon](https://github.com/komoot/photon) — type-ahead place search
- [Nominatim](https://nominatim.org/) — final geocoding
- [OSRM](https://project-osrm.org/) — route calculation
- [Overpass API](https://overpass-api.de/) — OSM toll feature queries
- [Font Awesome Free](https://fontawesome.com/) — interface icons
- Google Fonts — typography

Public community services have usage limits and availability constraints. They are convenient for development, portfolios and light installations. A production service with significant traffic should use appropriately provisioned/self-hosted providers or services whose terms match the expected load.

## Project structure

```text
simpleroute/
├── api/
├── assets/
├── config/
├── docs/
├── examples/
├── sdk/
├── src/
├── storage/
├── bootstrap.php
├── index.php
└── README.md
```

## License

SimpleRoute is released under the MIT License. See `LICENSE`.

## Thanks

SimpleRoute builds on open geographic data and open-source projects. Thanks to the OpenStreetMap contributors and the developers and maintainers of Leaflet, Photon, Nominatim, OSRM and Overpass API.

Contributions, fixes and improvements are welcome.

---

# SimpleRoute — Türkçe

SimpleRoute, PHP ve JavaScript ile geliştirilmiş hafif ve kendi sunucunda çalıştırılabilen bir rota planlama projesidir. XAMPP altında doğrudan çalıştırılabilir, standart bir PHP hosting'e kurulabilir veya JSON API / SDK istemcileri üzerinden başka sitelerde kullanılabilir.

İki adres, yer adı, koordinat veya harita noktası girildiğinde rota çizilir; mesafe ve tahmini süre gösterilir; kullanılan ana yollar listelenir; köprü, tünel ve feribot geçişleri incelenir. TollGuru API anahtarı tanımlıysa ücretli geçiş bilgileri TollGuru'dan, anahtar yoksa OpenStreetMap + Overpass üzerinden alınır.

## Özellikler

- Yazarken adres ve konum önerileri
- `enlem, boylam` koordinat girişi
- Harita üzerinde rota çizimi
- Mesafe ve tahmini süre
- OSRM'den gelen alternatifler arasından mesafesi en düşük rotanın seçilmesi
- Normal harita ve uydu görünümü
- Ana yol detayları
- Köprü ve tünel algılama
- Feribot / su geçişi algılama
- Otomatik ücretli geçiş sağlayıcısı seçimi
- API anahtarı varsa TollGuru kullanımı
- `auto` modunda TollGuru polyline → origin/destination otomatik geçişi
- API anahtarı yoksa veya TollGuru kullanılamazsa OpenStreetMap + Overpass yedeği
- Haritada küçük toll booth / gantry işaretleri
- TollGuru destekliyorsa araç ve ödeme türüne göre toplam ücret
- OSM yedeğinde `charge=*` bilgilerinden mümkün olduğunda ücret okuma
- Araç türüne göre ücretli geçiş değerlendirmesi
- Özel tasarlanmış araç ve ödeme dropdown'ları
- Varsayılan İngilizce arayüz
- Türkçe dil seçeneği
- Dil seçiminin tarayıcıda saklanması
- Bilgisayarda sağ tık ile harita noktası seçimi
- Telefonda basılı tutarak harita noktası seçimi
- Mobil, tablet ve masaüstü uyumu
- JSON API
- PHP SDK
- JavaScript SDK
- Multi-domain / CORS desteği
- Dosya tabanlı cache ve basit rate limit
- Veritabanı gerektirmez
- Varsayılan yapı için ücretli API anahtarı gerektirmez

## Ücretli yol ve fiyat bilgisi

SimpleRoute ücretli geçiş verisini otomatik olarak uygun kaynaktan alır.

### Sağlayıcı sırası

1. `tolls.api_key` veya `SIMPLEROUTE_TOLLGURU_API_KEY` tanımlıysa önce **TollGuru** kullanılır.
2. Varsayılan `auto` modunda önce ekranda çizilen rotanın polyline verisi TollGuru'ya gönderilir.
3. API anahtarı TollTally / polyline erişimine sahip değilse standart TollGuru origin/destination endpoint'i otomatik denenir.
4. TollGuru başarısız olursa veya hiç API anahtarı yoksa **OpenStreetMap + Overpass** yedeği devreye girer.

Bu sayede ücret servisi çalışmasa bile rota hesaplama özelliği çalışmaya devam eder.

### TollGuru API anahtarı

Özel anahtarı GitHub'a göndermemek için `config/local.example.php` dosyasını `config/local.php` olarak kopyalayıp şunu eklemek önerilir:

```php
<?php

return [
    'tolls' => [
        'api_key' => 'YOUR_TOLLGURU_API_KEY',
        'tollguru_mode' => 'auto',
    ],
];
```

`config/local.php` Git tarafından takip edilmez. İstersen anahtar `SIMPLEROUTE_TOLLGURU_API_KEY` ortam değişkeniyle de verilebilir.

Desteklenen modlar:

- `auto` — önce polyline, yetki/erişim sorunu varsa origin/destination
- `polyline` — yalnızca TollGuru polyline endpoint'i
- `origin_destination` — yalnızca standart TollGuru origin/destination endpoint'i

### Ücretsiz OpenStreetMap yedeği

API anahtarı yoksa sistem Overpass API üzerinden OpenStreetMap verisini sorgulayarak rota yakınında şu tip kayıtları arar:

- `toll=yes`
- `barrier=toll_booth`
- `highway=toll_gantry`
- `toll:motorcar=yes`, `toll:hgv=yes` gibi araç türü etiketleri
- `charge=*` ve ilgili `charge:*` alanları
- mevcutsa `payment:*` ödeme bilgileri

SimpleRoute bilinmeyen bir geçiş ücretini `0 TL` olarak göstermez. OSM üzerinde `25 TRY` gibi makine tarafından okunabilir bir fiyat varsa toplama dahil edilir; fiyat yoksa geçiş **Fiyat haritalanmamış** olarak gösterilir.

## Haritadan konum seçme

Normal tek veya çift tıklama artık başlangıç/varış değerlerini değiştirmez.

Bilgisayarda:

1. Haritadaki istediğin noktaya sağ tıkla.
2. **Başlangıç yap** veya **Varış yap** seçeneğini kullan.

Telefon ve tablette:

1. Haritadaki noktaya basılı tut.
2. Açılan menüden başlangıç veya varış olarak ata.

Bu yapı mevcut bir konumun yanlışlıkla üzerine yazılmasını önler.

## XAMPP kurulumu

`simpleroute` klasörünü şuraya kopyala:

```text
C:\xampp\htdocs\simpleroute
```

Apache'yi başlat ve şu adresi aç:

```text
http://localhost/simpleroute/
```

## Ayarlar

Ana ayar dosyası:

```text
config/app.php
```

Bilgisayara/sunucuya özel ayarlar için `config/local.example.php` dosyasını `config/local.php` olarak kopyalayabilirsin. Bu dosya Git tarafından takip edilmez.

TollGuru anahtarını ortam değişkeniyle vermek için:

```text
SIMPLEROUTE_TOLLGURU_API_KEY=YOUR_KEY
```

Overpass sunucusunu değiştirmek için örneğin:

```text
SIMPLEROUTE_OVERPASS_URL=https://your-overpass-instance.example/api/interpreter
```

kullanılabilir.

## Açık kaynak bileşenler

Proje Leaflet, OpenStreetMap, Photon, Nominatim, OSRM, Overpass API ve Font Awesome Free gibi açık kaynak/açık veri projelerinden yararlanır. Bu projelerin geliştiricilerine, sunucu sağlayıcılarına ve OpenStreetMap katkıcılarına teşekkürler.

SimpleRoute MIT lisansı ile sunulur ve geliştirmeye açıktır.
