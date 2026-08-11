<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use SimpleRoute\Config;

$config = new Config();
$appName = htmlspecialchars((string) $config->get('app_name', 'SimpleRoute'), ENT_QUOTES, 'UTF-8');
$defaultLocale = (string) $config->get('default_locale', 'en');
$frontendConfig = json_encode([
    'tileUrl' => (string) $config->get('map.tile_url'),
    'attribution' => (string) $config->get('map.attribution'),
    'satelliteTileUrl' => (string) $config->get('map.satellite_tile_url'),
    'satelliteAttribution' => (string) $config->get('map.satellite_attribution'),
    'autocompletePublicUrl' => (string) $config->get('autocomplete.public_url'),
    'defaultLocale' => $defaultLocale,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$autocompletePublicUrl = (string) $config->get('autocomplete.public_url', 'https://photon.komoot.io');
$autocompleteOrigin = parse_url($autocompletePublicUrl, PHP_URL_SCHEME) && parse_url($autocompletePublicUrl, PHP_URL_HOST)
    ? parse_url($autocompletePublicUrl, PHP_URL_SCHEME) . '://' . parse_url($autocompletePublicUrl, PHP_URL_HOST)
    : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="An open-source PHP route planner with route details and keyless OpenStreetMap toll discovery.">
  <title><?= $appName ?> — Route planner</title>
  <?php if ($autocompleteOrigin !== ''): ?>
  <link rel="preconnect" href="<?= htmlspecialchars($autocompleteOrigin, ENT_QUOTES, 'UTF-8') ?>" crossorigin>
  <link rel="dns-prefetch" href="//<?= htmlspecialchars((string) parse_url($autocompleteOrigin, PHP_URL_HOST), ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="stylesheet" href="assets/leaflet-structural.css?v=1.8.0">
  <link rel="stylesheet" href="assets/app.css?v=1.8.0">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="./" aria-label="SimpleRoute home"><span><?= $appName ?></span></a>
    <div class="topbar-actions">
      <button class="ghost-button" id="localeButton" type="button">TR</button>
      <a class="ghost-link" href="api/" target="_blank" rel="noreferrer">API</a>
    </div>
  </header>

  <main class="shell">
    <section class="panel">
      <div class="intro">
        <span class="eyebrow" data-i18n="eyebrow">Route planner</span>
        <h1 data-i18n="title">Plan the route, roads and tolls.</h1>
        <p data-i18n="subtitle">Enter two places to see distance, route details and toll data mapped in OpenStreetMap.</p>
      </div>

      <form id="routeForm" class="route-form">
        <label>
          <span data-i18n="fromLabel">Start</span>
          <div class="input-wrap autocomplete-wrap">
            <span class="field-icon field-icon-start" aria-hidden="true"><i class="fa-solid fa-circle-dot"></i></span>
            <input id="fromInput" name="from" autocomplete="off" aria-autocomplete="list" aria-expanded="false" aria-controls="fromSuggestions" placeholder="e.g. Taksim Square, Istanbul" required maxlength="250">
            <div class="suggestions hidden" id="fromSuggestions" role="listbox"></div>
          </div>
        </label>

        <button class="swap-button" id="swapButton" type="button" title="Swap locations" aria-label="Swap locations"><i class="fa-solid fa-right-left" aria-hidden="true"></i></button>

        <label>
          <span data-i18n="toLabel">Destination</span>
          <div class="input-wrap autocomplete-wrap">
            <span class="field-icon field-icon-end" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
            <input id="toInput" name="to" autocomplete="off" aria-autocomplete="list" aria-expanded="false" aria-controls="toSuggestions" placeholder="e.g. Kadikoy, Istanbul" required maxlength="250">
            <div class="suggestions hidden" id="toSuggestions" role="listbox"></div>
          </div>
        </label>

        <div class="trip-options">
          <div class="select-field">
            <span id="vehicleLabel" data-i18n="vehicleLabel">Vehicle</span>
            <div class="custom-select" data-custom-select>
              <select id="vehicleSelect" name="vehicle" class="native-select" tabindex="-1" aria-hidden="true" aria-labelledby="vehicleLabel">
                <option value="2AxlesAuto" data-i18n="vehicleCar">Car / SUV</option>
                <option value="2AxlesMotorcycle" data-i18n="vehicleMotorcycle">Motorcycle</option>
                <option value="2AxlesLCV" data-i18n="vehicleLcv">Light commercial</option>
                <option value="2AxlesTruck" data-i18n="vehicleTruck">2-axle truck</option>
                <option value="2AxlesBus" data-i18n="vehicleBus">2-axle bus</option>
              </select>
              <button class="custom-select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="vehicleLabel vehicleSelectValue">
                <span class="custom-select-leading"><i class="fa-solid fa-car-side" data-select-icon aria-hidden="true"></i><span id="vehicleSelectValue" data-select-value>Car / SUV</span></span>
                <i class="fa-solid fa-chevron-down custom-select-chevron" aria-hidden="true"></i>
              </button>
              <div class="custom-select-menu hidden" role="listbox">
                <button type="button" class="custom-select-option selected" data-value="2AxlesAuto" data-icon="fa-car-side" role="option" aria-selected="true"><i class="fa-solid fa-car-side"></i><span data-i18n="vehicleCar">Car / SUV</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="2AxlesMotorcycle" data-icon="fa-motorcycle" role="option" aria-selected="false"><i class="fa-solid fa-motorcycle"></i><span data-i18n="vehicleMotorcycle">Motorcycle</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="2AxlesLCV" data-icon="fa-van-shuttle" role="option" aria-selected="false"><i class="fa-solid fa-van-shuttle"></i><span data-i18n="vehicleLcv">Light commercial</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="2AxlesTruck" data-icon="fa-truck" role="option" aria-selected="false"><i class="fa-solid fa-truck"></i><span data-i18n="vehicleTruck">2-axle truck</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="2AxlesBus" data-icon="fa-bus-simple" role="option" aria-selected="false"><i class="fa-solid fa-bus-simple"></i><span data-i18n="vehicleBus">2-axle bus</span><i class="fa-solid fa-check option-check"></i></button>
              </div>
            </div>
          </div>
          <div class="select-field">
            <span id="paymentLabel" data-i18n="paymentLabel">Toll payment</span>
            <div class="custom-select" data-custom-select>
              <select id="paymentSelect" name="payment" class="native-select" tabindex="-1" aria-hidden="true" aria-labelledby="paymentLabel">
                <option value="tag" data-i18n="paymentTag">Electronic pass / tag</option>
                <option value="cash" data-i18n="paymentCash">Cash</option>
                <option value="prepaidCard" data-i18n="paymentPrepaid">Prepaid card</option>
                <option value="creditCard" data-i18n="paymentCard">Credit card</option>
                <option value="licensePlate" data-i18n="paymentPlate">Plate billing</option>
              </select>
              <button class="custom-select-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="paymentLabel paymentSelectValue">
                <span class="custom-select-leading"><i class="fa-solid fa-tower-broadcast" data-select-icon aria-hidden="true"></i><span id="paymentSelectValue" data-select-value>Electronic pass / tag</span></span>
                <i class="fa-solid fa-chevron-down custom-select-chevron" aria-hidden="true"></i>
              </button>
              <div class="custom-select-menu hidden" role="listbox">
                <button type="button" class="custom-select-option selected" data-value="tag" data-icon="fa-tower-broadcast" role="option" aria-selected="true"><i class="fa-solid fa-tower-broadcast"></i><span data-i18n="paymentTag">Electronic pass / tag</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="cash" data-icon="fa-money-bill-wave" role="option" aria-selected="false"><i class="fa-solid fa-money-bill-wave"></i><span data-i18n="paymentCash">Cash</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="prepaidCard" data-icon="fa-wallet" role="option" aria-selected="false"><i class="fa-solid fa-wallet"></i><span data-i18n="paymentPrepaid">Prepaid card</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="creditCard" data-icon="fa-credit-card" role="option" aria-selected="false"><i class="fa-solid fa-credit-card"></i><span data-i18n="paymentCard">Credit card</span><i class="fa-solid fa-check option-check"></i></button>
                <button type="button" class="custom-select-option" data-value="licensePlate" data-icon="fa-rectangle-list" role="option" aria-selected="false"><i class="fa-solid fa-rectangle-list"></i><span data-i18n="paymentPlate">Plate billing</span><i class="fa-solid fa-check option-check"></i></button>
              </div>
            </div>
          </div>
        </div>

        <button class="primary-button" id="routeButton" type="submit">
          <i class="fa-solid fa-route" aria-hidden="true"></i>
          <span data-i18n="findRoute">Find route</span>
        </button>
      </form>

      <div class="map-tip" id="mapTip" data-i18n="mapTip">Right-click the map to choose a point; on mobile, press and hold. Then assign it as start or destination.</div>
      <div class="status hidden" id="status" role="status"></div>

      <section class="route-summary hidden" id="routeSummary" aria-live="polite">
        <div>
          <span class="summary-label" data-i18n="distance">Distance</span>
          <strong id="distanceValue">—</strong>
        </div>
        <div>
          <span class="summary-label" data-i18n="duration">Estimated time</span>
          <strong id="durationValue">—</strong>
        </div>
        <div>
          <span class="summary-label" data-i18n="tollTotal">Mapped toll total</span>
          <strong id="tollTotalValue">—</strong>
        </div>
        <div>
          <span class="summary-label" data-i18n="tollPoints">Toll points</span>
          <strong id="tollPointsValue">—</strong>
        </div>
      </section>

      <section class="route-details hidden" id="routeDetails">
        <details class="detail-card" id="tollDetails" open>
          <summary>
            <span class="detail-title"><i class="fa-solid fa-coins"></i><span data-i18n="tollDetailsTitle">Tolls and paid roads</span></span>
            <span class="detail-meta" id="tollDetailsMeta"></span>
          </summary>
          <div class="detail-body" id="tollDetailsBody"></div>
        </details>

        <details class="detail-card" id="roadDetails">
          <summary>
            <span class="detail-title"><i class="fa-solid fa-road"></i><span data-i18n="roadDetailsTitle">Roads and crossings</span></span>
            <span class="detail-meta" id="roadDetailsMeta"></span>
          </summary>
          <div class="detail-body" id="roadDetailsBody"></div>
        </details>
      </section>
    </section>

    <section class="map-card" aria-label="Map">
      <div id="map"></div>
      <div class="map-style-control" role="group" aria-label="Map style">
        <button class="map-style-button active" id="streetMapButton" type="button" data-i18n="streetMap">Map</button>
        <button class="map-style-button" id="satelliteMapButton" type="button" data-i18n="satelliteMap">Satellite</button>
      </div>
      <div class="map-badge"><span id="mapBadgeText" data-i18n="mapBadge">OpenStreetMap data</span></div>
    </section>
  </main>

  <footer>
    <span><?= $appName ?></span>
    <span>OpenStreetMap · Overpass · Photon · Leaflet · OSRM</span>
  </footer>

  <script>window.SIMPLEROUTE_CONFIG = <?= $frontendConfig ?: '{}' ?>;</script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <script src="assets/app.js?v=1.8.0" defer></script>
</body>
</html>
