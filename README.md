# SimpleRoute

SimpleRoute is a small PHP route-planning application for finding a practical route between two locations. It includes a responsive browser interface, a JSON API, and lightweight PHP/JavaScript SDK clients so the same routing service can be reused from another website or application.

The default setup uses Nominatim for final geocoding, Photon for type-ahead address suggestions, OSRM for routing, Leaflet for map rendering, and Font Awesome Free for interface icons. No database or API key is required for a local XAMPP demo.

> The public Nominatim, Photon, and OSRM endpoints are suitable for development and light demonstration traffic. For a public production deployment, configure your own instances or a provider whose capacity and usage terms match your traffic.

## Features

- Route calculation between two addresses, place names, or latitude/longitude pairs
- Interactive Leaflet map with start/end markers and route geometry
- Address autocomplete with selectable type-ahead results
- Street and satellite map modes with street-tile fallback for failed satellite tiles
- Click twice on the map to create a route without typing an address
- Distance, estimated driving time, and number of route alternatives compared
- Selects the shortest-distance result among the alternatives returned by OSRM
- English-first interface with an optional Turkish mode; the selected language is saved in browser local storage
- REST endpoints for autocomplete, geocoding, and routing
- PHP SDK client and browser JavaScript SDK client
- Multi-domain CORS support, including wildcard subdomains
- File cache for repeated geocoding/routing queries
- Nominatim request throttling and a simple per-IP API rate limit
- Provider URLs are configurable, so Nominatim, Photon, OSRM, and tile sources can be replaced or self-hosted
- No database required
- PHP 8.1+ and XAMPP-friendly structure
- MIT licensed

## Requirements

- PHP 8.1 or newer
- PHP cURL extension **or** `allow_url_fopen` enabled
- Apache (XAMPP is fine)
- Internet access for the default map, geocoding, and routing services

## XAMPP installation

1. Copy the project folder to your XAMPP `htdocs` directory.
2. Rename the folder to `simpleroute` if you want the examples below to work unchanged.
3. Make sure Apache is running.
4. Open `http://localhost/simpleroute/`.

There is no database installation step.

The application prefers PHP cURL when it is available and falls back to PHP streams when `allow_url_fopen` is enabled.

## Configuration

The default configuration is in `config/app.php`. Every important provider setting can also be supplied through environment variables.

### Multiple domains / CORS

The API is public by default:

```php
'allowed_origins' => ['*'],
```

To allow only selected sites:

```php
'allowed_origins' => [
    'https://example.com',
    'https://app.example.com',
    'https://*.customer.example',
],
```

The equivalent environment variable is a comma-separated list:

```text
SIMPLEROUTE_ALLOWED_ORIGINS=https://example.com,https://*.customer.example
```

### Geocoding provider

```text
SIMPLEROUTE_NOMINATIM_URL=https://nominatim.openstreetmap.org
SIMPLEROUTE_CONTACT_EMAIL=you@example.com
SIMPLEROUTE_USER_AGENT=MyRouteSite/1.0 (+https://example.com; contact: you@example.com)
```

Set a real contact email when you deploy against the public Nominatim service. The application caches successful geocoding results and throttles uncached Nominatim requests.

### Address autocomplete provider

Type-ahead address suggestions use Photon rather than the public Nominatim endpoint. The provider is configurable:

```text
SIMPLEROUTE_AUTOCOMPLETE_URL=https://photon.komoot.io
SIMPLEROUTE_AUTOCOMPLETE_PUBLIC_URL=https://photon.komoot.io
```

`SIMPLEROUTE_AUTOCOMPLETE_URL` is used by the PHP API. The browser can use `SIMPLEROUTE_AUTOCOMPLETE_PUBLIC_URL` as a fallback if the local PHP installation cannot reach the provider directly.

The public Photon instance is intended for reasonable/light usage. For a busy public deployment, point this setting at your own Photon instance or another compatible service.

For Turkish UI searches, SimpleRoute sends `lang=default` to the public Photon instance instead of the unsupported `lang=tr`. The UTF-8 query itself is unchanged, so Turkish place names such as `Güvenevler` remain searchable and Photon can return the local OpenStreetMap name. English mode uses `lang=en`.

### Map tile provider

The street view uses the standard OpenStreetMap raster tile endpoint by default. The URL is configurable instead of being fixed in the frontend:

```text
SIMPLEROUTE_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
SIMPLEROUTE_SATELLITE_TILE_URL=https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}
```

The map keeps the street layer loaded underneath satellite imagery. Failed satellite tiles are replaced by a transparent tile so the already-loaded street layer remains visible. A small local Leaflet structural stylesheet is also included so tile positioning remains intact if the external Leaflet stylesheet cannot be applied. For higher traffic deployments, switch to a suitable tile provider or self-hosted tiles and keep the required attribution visible.

### Routing provider

```text
SIMPLEROUTE_OSRM_URL=https://router.project-osrm.org
SIMPLEROUTE_OSRM_PROFILE=driving
```

A self-hosted OSRM server can be used by changing `SIMPLEROUTE_OSRM_URL`.

## REST API

### Search address suggestions

```http
GET /api/search.php?q=Istiklal%20Caddesi&lang=tr&limit=6
```

The response contains a list of labels and coordinates suitable for autocomplete controls.

### Geocode a location

```http
GET /api/geocode.php?q=Taksim%20Square%2C%20Istanbul
```

Example response:

```json
{
  "ok": true,
  "location": {
    "lat": 41.0369,
    "lon": 28.9850,
    "display_name": "...",
    "source": "nominatim"
  }
}
```

### Calculate a route

```http
POST /api/route.php
Content-Type: application/json

{
  "from": "Taksim Square, Istanbul",
  "to": "Kadikoy, Istanbul"
}
```

Coordinates can be passed instead of names:

```json
{
  "from": "41.0369, 28.9850",
  "to": "40.9909, 29.0283"
}
```

The response contains resolved endpoints, distance, duration, GeoJSON geometry, and route legs.

## PHP SDK

```php
<?php

require __DIR__ . '/sdk/SimpleRouteClient.php';

use SimpleRoute\Sdk\SimpleRouteClient;

$client = new SimpleRouteClient('http://localhost/simpleroute');
$route = $client->route('Taksim Square, Istanbul', 'Kadikoy, Istanbul');

echo $route['route']['distance_km'] . ' km';
```

A complete example is available in `examples/php-sdk.php`.

## JavaScript SDK

```html
<script type="module">
  import { SimpleRouteClient } from './sdk/simpleroute.js';

  const client = new SimpleRouteClient('https://routes.example.com');
  const result = await client.route('Istanbul', 'Ankara');
  console.log(result.route.distance_km);
</script>
```

When the SDK is used from another domain, make sure that domain is included in `allowed_origins`.

## About “shortest route”

The default OSRM route service is optimized around its routing profile and normally returns a best route plus optional alternatives. SimpleRoute asks for multiple alternatives and chooses the one with the lowest distance from that returned set. This is useful for a key-free demo, but it should not be described as a mathematical guarantee of the globally shortest possible road path.

If strict shortest-path behavior is a project requirement, point SimpleRoute at a routing backend/profile configured specifically for that objective.

## Public deployment notes

For a portfolio deployment with low traffic, the default endpoints are convenient. For a real public service:

- use a geocoding/routing provider with an SLA or self-host the services;
- keep attribution visible;
- set an identifying Nominatim contact address if you use the public server;
- keep caching enabled;
- set explicit allowed origins instead of `*` when the API is private;
- tune the API rate limit for your expected traffic.

## Project layout

```text
api/                 JSON endpoints
assets/              Frontend JavaScript and CSS
config/              Application configuration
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

SimpleRoute, iki konum arasında rota bulmak için hazırlanmış hafif bir PHP uygulamasıdır. Responsive web arayüzünün yanında JSON API, PHP SDK ve JavaScript SDK içerir. Bu sayede aynı rota altyapısı başka sitelerden veya uygulamalardan da kullanılabilir.

Varsayılan kurulumda son adres çözümleme için Nominatim, yazarken adres önerileri için Photon, rota hesabı için OSRM, harita arayüzü için Leaflet ve arayüz ikonları için Font Awesome Free kullanılır. XAMPP üzerinde yerel demo çalıştırmak için veritabanı veya API anahtarı gerekmez.

> Nominatim, Photon ve OSRM'nin herkese açık sunucuları geliştirme ve düşük trafikli demo kullanımı için uygundur. Gerçek bir üretim ortamında kendi servislerinizi barındırmanız veya trafik kapasitesi ve kullanım şartları projenize uygun bir sağlayıcı kullanmanız önerilir.

## Özellikler

- İki adres, yer adı veya enlem/boylam çifti arasında rota hesaplama
- Leaflet tabanlı canlı harita, başlangıç/varış işaretleri ve rota çizgisi
- Yazarken açılan ve seçilebilir adres önerileri
- Normal harita ve uydu görünümü; yüklenemeyen uydu karelerinde harita tile fallback desteği
- Adres yazmadan haritaya iki kez tıklayarak rota seçebilme
- Mesafe, tahmini sürüş süresi ve karşılaştırılan alternatif rota sayısı
- OSRM'nin döndürdüğü alternatifler arasından mesafesi en düşük olan rotayı seçme
- Varsayılan dili İngilizce olan, Türkçeye geçirilebilen ve seçimi tarayıcıda saklayan arayüz
- Adres önerileri, geocoding ve rota hesabı için REST API
- PHP SDK ve tarayıcı tarafında kullanılabilen JavaScript SDK
- Wildcard alt alan adları dahil çoklu domain/CORS desteği
- Tekrarlanan sorgular için dosya tabanlı önbellek
- Nominatim istek aralığı kontrolü ve IP başına basit API rate limit
- Nominatim, Photon, OSRM ve harita tile adreslerini değiştirebilme / self-hosted servis desteği
- Veritabanı gerektirmez
- PHP 8.1+ ve XAMPP uyumlu yapı
- MIT lisansı

## Gereksinimler

- PHP 8.1 veya üstü
- PHP cURL eklentisi **veya** açık `allow_url_fopen` ayarı
- Apache (XAMPP kullanılabilir)
- Varsayılan harita, geocoding ve rota servisleri için internet bağlantısı

## XAMPP kurulumu

1. Proje klasörünü XAMPP içindeki `htdocs` klasörüne kopyalayın.
2. Aşağıdaki örneklerin değişmeden çalışması için klasör adını `simpleroute` yapabilirsiniz.
3. Apache'yi çalıştırın.
4. Tarayıcıdan `http://localhost/simpleroute/` adresini açın.

Veritabanı kurulumu gerekmez.

Uygulama varsa PHP cURL kullanır; cURL kapalıysa `allow_url_fopen` açık olduğu sürece PHP stream üzerinden devam eder.

## Ayarlar

Ana ayarlar `config/app.php` dosyasındadır. Sağlayıcı ayarlarının tamamına yakını environment variable ile de verilebilir.

### Çoklu domain / CORS

API varsayılan olarak herkese açıktır:

```php
'allowed_origins' => ['*'],
```

Sadece belirli sitelere izin vermek için:

```php
'allowed_origins' => [
    'https://example.com',
    'https://app.example.com',
    'https://*.customer.example',
],
```

Environment variable karşılığı:

```text
SIMPLEROUTE_ALLOWED_ORIGINS=https://example.com,https://*.customer.example
```

### Adres çözümleme

```text
SIMPLEROUTE_NOMINATIM_URL=https://nominatim.openstreetmap.org
SIMPLEROUTE_CONTACT_EMAIL=you@example.com
SIMPLEROUTE_USER_AGENT=MyRouteSite/1.0 (+https://example.com; contact: you@example.com)
```

Herkese açık Nominatim servisini sunucuda kullanacaksanız gerçek bir iletişim e-postası girmeniz önerilir. Uygulama başarılı sonuçları önbelleğe alır ve önbellekte olmayan istekler arasında bekleme uygular.

### Adres öneri servisi

Yazarken açılan adres önerileri public Nominatim yerine Photon üzerinden alınır. Sağlayıcı değiştirilebilir:

```text
SIMPLEROUTE_AUTOCOMPLETE_URL=https://photon.komoot.io
SIMPLEROUTE_AUTOCOMPLETE_PUBLIC_URL=https://photon.komoot.io
```

`SIMPLEROUTE_AUTOCOMPLETE_URL` PHP API tarafından kullanılır. Yerel PHP kurulumu sağlayıcıya erişemezse tarayıcı `SIMPLEROUTE_AUTOCOMPLETE_PUBLIC_URL` adresini yedek olarak kullanabilir.

Public Photon sunucusu düşük ve makul kullanım içindir. Yoğun trafikte kendi Photon kurulumunuzu veya uyumlu başka bir servisi kullanın.

Türkçe arayüzde SimpleRoute, public Photon sunucusunun desteklemediği `lang=tr` yerine `lang=default` gönderir. Arama metni UTF-8 olarak aynen korunur; böylece `Güvenevler` gibi Türkçe yer adları aranabilir ve sonuçlarda OpenStreetMap içindeki yerel ad kullanılabilir. İngilizce arayüzde `lang=en` kullanılır.

### Harita tile servisi

Normal harita görünümü varsayılan olarak OpenStreetMap'in standart raster tile adresini kullanır. Adres frontend içine sabitlenmemiştir ve değiştirilebilir:

```text
SIMPLEROUTE_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
SIMPLEROUTE_SATELLITE_TILE_URL=https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}
```

Harita, uydu görünümünün altında normal harita katmanını hazır tutar. Yüklenemeyen uydu tile'ları şeffaf bir tile ile değiştirilir ve alttaki normal harita görünür kalır. Ayrıca harici Leaflet stylesheet uygulanamazsa tile konumlandırmasının bozulmaması için küçük bir yerel Leaflet yapısal CSS dosyası bulunur. Daha yüksek trafikli yayınlarda uygun bir tile sağlayıcısına veya kendi sunucunuza geçin ve gerekli attribution bilgisini görünür bırakın.

### Rota servisi

```text
SIMPLEROUTE_OSRM_URL=https://router.project-osrm.org
SIMPLEROUTE_OSRM_PROFILE=driving
```

Kendi OSRM sunucunuzu kullanmak için sadece `SIMPLEROUTE_OSRM_URL` değerini değiştirmeniz yeterlidir.

## REST API

### Adres önerisi arama

```http
GET /api/search.php?q=Istiklal%20Caddesi&lang=tr&limit=6
```

Yanıt, autocomplete alanlarında kullanılabilecek adres etiketleri ve koordinatlarını içerir.

### Konum bulma

```http
GET /api/geocode.php?q=Taksim%20Meydani%2C%20Istanbul
```

### Rota hesaplama

```http
POST /api/route.php
Content-Type: application/json

{
  "from": "Taksim Meydanı, İstanbul",
  "to": "Kadıköy, İstanbul"
}
```

Adres yerine koordinat da kullanılabilir:

```json
{
  "from": "41.0369, 28.9850",
  "to": "40.9909, 29.0283"
}
```

Yanıtta çözümlenen konumlar, mesafe, tahmini süre, GeoJSON rota geometrisi ve rota adımları bulunur.

## PHP SDK kullanımı

```php
<?php

require __DIR__ . '/sdk/SimpleRouteClient.php';

use SimpleRoute\Sdk\SimpleRouteClient;

$client = new SimpleRouteClient('http://localhost/simpleroute');
$route = $client->route('Taksim Meydanı, İstanbul', 'Kadıköy, İstanbul');

echo $route['route']['distance_km'] . ' km';
```

Tam örnek `examples/php-sdk.php` dosyasındadır.

## JavaScript SDK kullanımı

```html
<script type="module">
  import { SimpleRouteClient } from './sdk/simpleroute.js';

  const client = new SimpleRouteClient('https://routes.example.com');
  const result = await client.route('İstanbul', 'Ankara');
  console.log(result.route.distance_km);
</script>
```

SDK farklı bir domainden kullanılacaksa ilgili domainin `allowed_origins` listesine izinli olması gerekir.

## “En kısa rota” hakkında

Varsayılan OSRM rota servisi kendi sürüş profiline göre uygun rotayı ve istenirse alternatifleri üretir. SimpleRoute birden fazla alternatif ister ve bu sonuçların içinden mesafesi en düşük olanı seçer. API anahtarı gerektirmeyen bir demo için pratik bir çözümdür; ancak matematiksel olarak tüm yol ağı üzerindeki mutlak en kısa yol garantisi değildir.

Projenizde kesin shortest-path davranışı gerekiyorsa SimpleRoute'i bu amaç için yapılandırılmış bir routing backend/profiline bağlayabilirsiniz.

## Canlı sunucuya alırken

Düşük trafikli portföy demosunda varsayılan servisler yeterlidir. Gerçek kullanımda:

- SLA sunan bir geocoding/routing sağlayıcısı veya self-hosted servis kullanın;
- harita/veri attribution bilgisini görünür bırakın;
- herkese açık Nominatim kullanıyorsanız tanımlayıcı iletişim adresi ayarlayın;
- önbelleği açık bırakın;
- özel API kullanımında `*` yerine izinli domainleri tek tek tanımlayın;
- rate limit değerini beklenen trafiğe göre düzenleyin.

## Klasör yapısı

```text
api/                 JSON endpointleri
assets/              Frontend JavaScript ve CSS
config/              Uygulama ayarları
examples/            SDK örnekleri
sdk/                 PHP ve JavaScript istemcileri
src/                 Backend sınıfları
storage/cache/       Cache ve rate-limit dosyaları
index.php             Web arayüzü
```

## Lisans

MIT
