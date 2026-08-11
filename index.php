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
    'tollsConfigured' => trim((string) $config->get('tolls.api_key', '')) !== '',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="An open-source PHP route planner with route details and optional live toll pricing.">
  <title><?= $appName ?> — Route planner</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="stylesheet" href="assets/leaflet-structural.css?v=1.5.0">
  <link rel="stylesheet" href="assets/app.css?v=1.5.0">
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
        <p data-i18n="subtitle">Enter two places to see distance, route details, crossings and available toll charges.</p>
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
          <label class="select-field">
            <span data-i18n="vehicleLabel">Vehicle</span>
            <span class="select-wrap">
              <i class="fa-solid fa-car-side" aria-hidden="true"></i>
              <select id="vehicleSelect" name="vehicle">
                <option value="2AxlesAuto" data-i18n="vehicleCar">Car / SUV</option>
                <option value="2AxlesMotorcycle" data-i18n="vehicleMotorcycle">Motorcycle</option>
                <option value="2AxlesLCV" data-i18n="vehicleLcv">Light commercial</option>
                <option value="2AxlesTruck" data-i18n="vehicleTruck">2-axle truck</option>
                <option value="2AxlesBus" data-i18n="vehicleBus">2-axle bus</option>
              </select>
            </span>
          </label>
          <label class="select-field">
            <span data-i18n="paymentLabel">Toll payment</span>
            <span class="select-wrap">
              <i class="fa-solid fa-credit-card" aria-hidden="true"></i>
              <select id="paymentSelect" name="payment">
                <option value="tag" data-i18n="paymentTag">Electronic pass / tag</option>
                <option value="cash" data-i18n="paymentCash">Cash</option>
                <option value="prepaidCard" data-i18n="paymentPrepaid">Prepaid card</option>
                <option value="creditCard" data-i18n="paymentCard">Credit card</option>
                <option value="licensePlate" data-i18n="paymentPlate">Plate billing</option>
              </select>
            </span>
          </label>
        </div>

        <button class="primary-button" id="routeButton" type="submit">
          <i class="fa-solid fa-route" aria-hidden="true"></i>
          <span data-i18n="findRoute">Find route</span>
        </button>
      </form>

      <div class="map-tip" id="mapTip" data-i18n="mapTip">Choose address suggestions as you type, or click the map twice to select both points.</div>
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
          <span class="summary-label" data-i18n="tollTotal">Toll total</span>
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
    <span>OpenStreetMap · Photon · Leaflet · OSRM · TollGuru-ready</span>
  </footer>

  <script>window.SIMPLEROUTE_CONFIG = <?= $frontendConfig ?: '{}' ?>;</script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <script src="assets/app.js?v=1.5.0" defer></script>
</body>
</html>
