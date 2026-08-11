# SimpleRoute

SimpleRoute is a PHP route-planning project built for local XAMPP use, self-hosted deployments, and reuse from other websites through a JSON API or lightweight SDK clients.

Enter two addresses, place names, coordinates, or map points and SimpleRoute draws the route, shows distance and travel time, lists the main roads used, detects named bridges/tunnels and ferry crossings from route steps, and can add vehicle-specific toll totals and toll-facility details when a toll-data provider is configured.

The default stack uses Leaflet for the map, OpenStreetMap tiles, Photon for type-ahead place search, Nominatim for final geocoding, and OSRM for routing. Toll pricing is an optional server-side TollGuru integration so API keys never need to be exposed in browser JavaScript.

## Preview

<img src="./assets/simpleroute-preview.png" alt="SimpleRoute route planner preview" width="100%">

## Features

- Two-location route planning using addresses, place names, coordinates, or map clicks
- Responsive Leaflet map with route geometry and start/end markers
- Address autocomplete with mouse and keyboard navigation
- English-first UI with optional Turkish mode saved in `localStorage`
- Street and satellite map modes
- Distance and estimated travel time
- Main-road breakdown with approximate distance traveled on each road
- Named bridge and tunnel detection from route steps
- Ferry / water-crossing detection when routing data reports a ferry step
- Optional live toll intelligence for the exact selected route polyline
- Vehicle-specific toll requests for car/SUV, motorcycle, light commercial, 2-axle truck, and 2-axle bus
- Toll payment views for electronic tag/pass, cash, prepaid card, credit card, and plate billing when the provider supplies those rates
- Total toll cost plus individual toll-road / toll-facility details
- Toll locations displayed as markers on the map when coordinates are available
- REST API for search, geocoding, routing, route details, and toll results
- PHP SDK and browser JavaScript SDK
- Multi-domain CORS, including wildcard subdomains
- File-based cache and simple per-IP rate limiting
- Provider URLs configurable for self-hosted or production replacements
- No database required
- PHP 8.1+ / XAMPP friendly
- MIT licensed

## Important note about toll prices

Routing itself does not require an API key. Accurate toll prices are different: tolls depend on the road, vehicle class, payment method, time, and local toll rules, and OpenStreetMap/OSRM do not provide a complete live price database.

SimpleRoute therefore keeps normal routing fully usable without a paid service and makes toll pricing an optional backend provider. The included TollGuru adapter sends the complete selected OSRM route polyline to the toll service so the toll result matches the route drawn by SimpleRoute instead of calculating an unrelated route only from the origin and destination.

If no toll API key is configured, the route still works and the interface clearly marks toll prices as not configured rather than inventing a price or incorrectly showing zero.

## Requirements

- PHP 8.1 or newer
- Apache; XAMPP works well
- PHP cURL extension **or** `allow_url_fopen`
- Internet access for the default external map/geocoding/routing providers
- Optional TollGuru API key for live toll prices

## XAMPP installation

1. Copy the project folder into `C:\xampp\htdocs\`.
2. Keep the folder name as `simpleroute`, or use another name if you prefer.
3. Start Apache from XAMPP.
4. Open `http://localhost/simpleroute/`.

No database setup is required.

## Toll setup

Do not place a real API key in `config/app.php` before publishing the repository.

Copy:

```text
config/local.example.php
```

to:

```text
config/local.php
```

and set your key:

```php
<?php

return [
    'tolls' => [
        'api_key' => 'YOUR_TOLLGURU_API_KEY',
    ],
];
```

`config/local.php` is ignored by Git so local credentials do not get pushed to GitHub.

You can also use an environment variable:

```text
SIMPLEROUTE_TOLLGURU_API_KEY=your-key
```

Optional toll-provider base URL:

```text
SIMPLEROUTE_TOLLGURU_URL=https://apis.tollguru.com
```

The adapter uses TollGuru's complete-polyline endpoint so the toll lookup follows the actual route geometry returned by OSRM. The API key is used only in PHP and is never sent to the browser.

## Vehicle and payment options

The browser and SDK can request one of these included vehicle profiles:

```text
2AxlesAuto
2AxlesMotorcycle
2AxlesLCV
2AxlesTruck
2AxlesBus
```

Payment values:

```text
tag
cash
prepaidCard
creditCard
licensePlate
```

Availability depends on the toll system and provider response. For example, a route may support an electronic transponder/tag price but not a cash price.

## Configuration

The default configuration lives in `config/app.php`. Local overrides can be placed in `config/local.php`.

### Multiple domains / CORS

The API is public by default:

```php
'allowed_origins' => ['*'],
```

For selected domains:

```php
'allowed_origins' => [
    'https://example.com',
    'https://app.example.com',
    'https://*.customer.example',
],
```

Environment variable form:

```text
SIMPLEROUTE_ALLOWED_ORIGINS=https://example.com,https://*.customer.example
```

### Geocoding

```text
SIMPLEROUTE_NOMINATIM_URL=https://nominatim.openstreetmap.org
SIMPLEROUTE_CONTACT_EMAIL=you@example.com
SIMPLEROUTE_USER_AGENT=MyRouteSite/1.0 (+https://example.com; contact: you@example.com)
```

### Autocomplete

```text
SIMPLEROUTE_AUTOCOMPLETE_URL=https://photon.komoot.io
SIMPLEROUTE_AUTOCOMPLETE_PUBLIC_URL=https://photon.komoot.io
```

Turkish interface searches keep the Turkish UTF-8 query but use Photon's default result language because the public Photon API does not accept `tr` as a `lang` value. English mode requests `lang=en`.

### Routing

```text
SIMPLEROUTE_OSRM_URL=https://router.project-osrm.org
SIMPLEROUTE_OSRM_PROFILE=driving
```

### Map tiles

```text
SIMPLEROUTE_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
SIMPLEROUTE_SATELLITE_TILE_URL=https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}
```

For a public production deployment, use providers or self-hosted services appropriate for your traffic and keep the required attribution visible.

## REST API

### Search

```http
GET /api/search.php?q=Mersin&lang=tr&limit=6
```

### Geocode

```http
GET /api/geocode.php?q=Istanbul
```

### Route with toll preferences

```http
POST /api/route.php
Content-Type: application/json

{
  "from": "Istanbul",
  "to": "Ankara",
  "vehicle": "2AxlesAuto",
  "payment": "tag"
}
```

The response includes:

```text
from / to       resolved locations
route           distance, duration, geometry, route legs
details.roads   main roads and distance estimates
details.structures named bridges/tunnels detected in route steps
details.water_crossings ferry/water crossings
tolls           toll status, total, payment options and facilities
```

If toll pricing is not configured, `tolls.status` is `not_configured`. A missing provider key does not make the route endpoint fail.

## PHP SDK

```php
<?php

require __DIR__ . '/sdk/SimpleRouteClient.php';

use SimpleRoute\Sdk\SimpleRouteClient;

$client = new SimpleRouteClient('http://localhost/simpleroute');
$result = $client->route('Istanbul', 'Ankara', [
    'vehicle' => '2AxlesAuto',
    'payment' => 'tag',
]);

echo $result['route']['distance_km'] . " km\n";

if ($result['tolls']['status'] === 'ok') {
    echo $result['tolls']['total'] . ' ' . $result['tolls']['currency'];
}
```

## JavaScript SDK

```html
<script type="module">
  import { SimpleRouteClient } from './sdk/simpleroute.js';

  const client = new SimpleRouteClient('https://routes.example.com');
  const result = await client.route('Istanbul', 'Ankara', {
    vehicle: '2AxlesAuto',
    payment: 'tag'
  });

  console.log(result.route.distance_km);
  console.log(result.tolls);
</script>
```

## About route details

OSRM provides turn-by-turn route steps, road names, distance, duration and travel mode. SimpleRoute summarizes those steps into a readable road list. Ferry crossings are detected from the routing mode where possible. Bridge/tunnel labels are detected from names returned in the route steps, so this section is useful route context but is not intended to be a complete infrastructure registry.

Toll facilities and prices are separate from this heuristic route summary and come from the configured toll provider.

## About “shortest route”

SimpleRoute asks OSRM for alternatives and chooses the lowest-distance route among the alternatives returned by that routing service. This is not a mathematical guarantee of the globally shortest possible path across the entire road graph.

## Project layout

```text
api/                 JSON endpoints
assets/              Browser JavaScript and CSS
config/              Default and local configuration
examples/            SDK examples
sdk/                 PHP and JavaScript clients
src/                 Backend classes
storage/cache/       Runtime cache and rate-limit files
index.php             Browser interface
```

## License

MIT

---

# Türkçe

SimpleRoute; XAMPP üzerinde çalıştırılabilen, kendi sunucunuzda barındırılabilen ve JSON API / SDK üzerinden başka sitelere entegre edilebilen PHP tabanlı bir rota planlama projesidir.

İki adres, yer adı, koordinat veya harita noktası girildiğinde rotayı çizer; mesafe ve süreyi gösterir; kullanılan ana yolları listeler; rota adımlarından köprü, tünel ve feribot geçişlerini çıkarmaya çalışır. Bir geçiş ücreti sağlayıcısı yapılandırıldığında seçilen aracın ücretli yol ve geçiş maliyetlerini de aynı rota üzerinde gösterebilir.

Varsayılan yapıda harita için Leaflet, OpenStreetMap tile'ları, adres önerileri için Photon, son adres çözümleme için Nominatim ve rota için OSRM kullanılır. Canlı geçiş ücretleri isteğe bağlı olarak sunucu tarafındaki TollGuru entegrasyonundan alınır; API anahtarı JavaScript tarafına gönderilmez.

## Önizleme

<img src="./assets/simpleroute-preview.png" alt="SimpleRoute route planner preview" width="100%">

## Özellikler

- İki adres, yer adı, koordinat veya harita tıklaması arasında rota oluşturma
- Responsive Leaflet haritası
- Klavye ve mouse ile kullanılabilen adres autocomplete
- Varsayılan İngilizce arayüz, Türkçe seçeneği ve `localStorage` ile dil tercihini saklama
- Normal harita ve uydu görünümü
- Mesafe ve tahmini sürüş süresi
- Kullanılan ana yolların ve yaklaşık yol mesafelerinin listelenmesi
- Rota adımlarındaki isimlerden köprü/tünel bilgisi çıkarma
- OSRM ferry modu üzerinden feribot / su geçişi bilgisi
- Seçilen rota geometrisi için opsiyonel canlı geçiş ücreti hesabı
- Otomobil/SUV, motosiklet, hafif ticari, 2 akslı kamyon ve 2 akslı otobüs seçenekleri
- Sağlayıcı desteklediğinde elektronik geçiş, nakit, ön ödemeli kart, kredi kartı ve plakaya faturalama fiyatları
- Toplam geçiş ücreti
- Tek tek ücretli yol / ücret noktası detayları
- Koordinatı bulunan ücret noktalarını haritada işaretleme
- REST API
- PHP SDK ve JavaScript SDK
- Wildcard subdomain dahil multi-domain CORS desteği
- Dosya tabanlı cache ve IP bazlı rate limit
- Değiştirilebilir / self-host edilebilir sağlayıcı adresleri
- Veritabanı gerektirmez
- PHP 8.1+ ve XAMPP uyumludur
- MIT lisanslıdır

## Geçiş ücretleri hakkında önemli bilgi

Normal rota hesabı API anahtarı gerektirmez. Ancak gerçek geçiş ücretleri aracın sınıfına, ödeme yöntemine, saate ve ilgili ücret sistemine göre değişir. OSRM ve OpenStreetMap eksiksiz, canlı bir geçiş ücreti veri tabanı sağlamaz.

Bu nedenle SimpleRoute rota sistemini ücretsiz çalışan çekirdekten ayırır ve geçiş ücretlerini opsiyonel bir backend sağlayıcısından alır. Dahili TollGuru adaptörü yalnızca başlangıç ve varışı göndermek yerine OSRM'nin çizdiği **tam rota polyline'ını** gönderir. Böylece geçiş ücreti hesabının ekranda çizilen rotayla eşleşmesi amaçlanır.

API anahtarı yoksa rota yine çalışır. Sistem ücret için sahte bir `0` göstermek yerine ücret verisinin yapılandırılmadığını açıkça belirtir.

## XAMPP kurulumu

1. Proje klasörünü `C:\xampp\htdocs\` içine kopyalayın.
2. Apache'yi çalıştırın.
3. `http://localhost/simpleroute/` adresini açın.

Veritabanı kurulumu gerekmez.

## Canlı geçiş ücreti kurulumu

GitHub'a göndereceğiniz `config/app.php` içine gerçek API anahtarı yazmayın.

`config/local.example.php` dosyasını `config/local.php` adıyla kopyalayın:

```php
<?php

return [
    'tolls' => [
        'api_key' => 'YOUR_TOLLGURU_API_KEY',
    ],
];
```

`config/local.php` `.gitignore` içindedir ve repository'ye eklenmez.

İsterseniz environment variable da kullanabilirsiniz:

```text
SIMPLEROUTE_TOLLGURU_API_KEY=your-key
```

Sağlayıcı adresi:

```text
SIMPLEROUTE_TOLLGURU_URL=https://apis.tollguru.com
```

## Araç tipleri

```text
2AxlesAuto         Otomobil / SUV
2AxlesMotorcycle   Motosiklet
2AxlesLCV          Hafif ticari
2AxlesTruck        2 akslı kamyon
2AxlesBus          2 akslı otobüs
```

## Ödeme tipleri

```text
tag             Elektronik geçiş / transponder
cash            Nakit
prepaidCard     Ön ödemeli kart
creditCard      Kredi kartı
licensePlate    Plakaya faturalama
```

Her ücretli yol bütün ödeme yöntemlerini desteklemek zorunda değildir. SimpleRoute sağlayıcının döndürdüğü mevcut fiyatları gösterir.

## API örneği

```http
POST /api/route.php
Content-Type: application/json

{
  "from": "İstanbul",
  "to": "Ankara",
  "vehicle": "2AxlesAuto",
  "payment": "tag"
}
```

Yanıtta rota verilerine ek olarak:

```text
details.roads             kullanılan ana yollar
details.structures        tespit edilen köprü/tüneller
details.water_crossings   feribot / su geçişleri
tolls.total               seçilen ödeme türü için toplam ücret
tolls.available_totals    mevcut diğer ödeme toplamları
tolls.facilities          tek tek ücretli geçiş noktaları
tolls.currency            para birimi
```

bulunur.

## Multi-domain kullanım

API varsayılan olarak herkese açıktır. Sadece belirli domainlere izin vermek için:

```php
'allowed_origins' => [
    'https://example.com',
    'https://*.customer.example',
],
```

veya:

```text
SIMPLEROUTE_ALLOWED_ORIGINS=https://example.com,https://*.customer.example
```

kullanılabilir.

## Türkçe adres arama

Photon'un herkese açık API'si `lang=tr` değerini kabul etmediği için Türkçe modunda sorgu metni değiştirilmeden `lang=default` gönderilir. Böylece `Güvenevler`, `Yenişehir`, `Mersin` gibi Türkçe yer adları UTF-8 biçiminde korunur. İngilizce modunda `lang=en` kullanılır.

## SDK

PHP ve JavaScript SDK'larında `route()` çağrısı araç ve ödeme seçeneklerini kabul eder. Örnekler `examples/` klasöründedir.

## Yol, köprü, tünel ve feribot detayları

Ana yol listesi OSRM rota adımlarından oluşturulur. Feribotlar mümkün olduğunda routing mode üzerinden tespit edilir. Köprü ve tünel bilgisi rota adımlarındaki yol/tesis isimlerinden çıkarıldığı için faydalı bir rota özeti sunar ancak eksiksiz bir altyapı envanteri değildir.

Ücretli yol fiyatları bu isim analizinden üretilmez; yapılandırılmış ücret sağlayıcısının verisinden gelir.

## Lisans

MIT
