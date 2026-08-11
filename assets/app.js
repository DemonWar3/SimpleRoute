(() => {
  const translations = {
    tr: {
      eyebrow: 'Rota planlayıcı',
      title: 'İki nokta arasındaki rotayı bulun.',
      subtitle: 'Adres, yer adı veya <strong>41.0082, 28.9784</strong> biçiminde koordinat girebilirsiniz.',
      fromLabel: 'Başlangıç',
      toLabel: 'Varış',
      findRoute: 'Rotayı bul',
      mapTip: 'Adres yazarken önerilerden seçim yapabilir veya haritaya iki kez tıklayabilirsiniz.',
      distance: 'Mesafe',
      duration: 'Tahmini süre',
      alternatives: 'Karşılaştırılan rota',
      mapBadge: 'OpenStreetMap verisi',
      satelliteBadge: 'Uydu görüntüsü',
      streetMap: 'Harita',
      satelliteMap: 'Uydu',
      loading: 'Konumlar bulunuyor ve rota hesaplanıyor…',
      failed: 'Rota hesaplanamadı.',
      start: 'Başlangıç',
      destination: 'Varış',
      minute: 'dk',
      clickStart: 'Başlangıç noktası seçildi. Şimdi varış noktasını seçin.',
      clickEnd: 'Varış noktası seçildi. Rota hesaplanıyor…',
      noSuggestions: 'Eşleşen adres bulunamadı.',
      searchUnavailable: 'Adres önerileri şu anda alınamadı.',
      satelliteFallback: 'Bazı uydu döşemeleri yüklenemedi; boş alanlar harita görünümüyle tamamlanıyor.',
      fromPlaceholder: 'Örn. Taksim Meydanı, İstanbul',
      toPlaceholder: 'Örn. Kadıköy, İstanbul',
      swapLocations: 'Başlangıç ve varışı değiştir',
      typeHouse: 'Ev',
      typeRoad: 'Yol',
      typeBuilding: 'Bina',
      typeCity: 'Şehir',
      typeDistrict: 'Bölge',
      typePark: 'Park',
      typePlace: 'Konum',
    },
    en: {
      eyebrow: 'Route planner',
      title: 'Find a route between two places.',
      subtitle: 'Enter an address, place name, or coordinates such as <strong>41.0082, 28.9784</strong>.',
      fromLabel: 'Start',
      toLabel: 'Destination',
      findRoute: 'Find route',
      mapTip: 'Choose from address suggestions as you type, or click the map twice to select both points.',
      distance: 'Distance',
      duration: 'Estimated time',
      alternatives: 'Routes compared',
      mapBadge: 'OpenStreetMap data',
      satelliteBadge: 'Satellite imagery',
      streetMap: 'Map',
      satelliteMap: 'Satellite',
      loading: 'Finding locations and calculating the route…',
      failed: 'Could not calculate a route.',
      start: 'Start',
      destination: 'Destination',
      minute: 'min',
      clickStart: 'Start point selected. Now choose the destination.',
      clickEnd: 'Destination selected. Calculating route…',
      noSuggestions: 'No matching address found.',
      searchUnavailable: 'Address suggestions are temporarily unavailable.',
      satelliteFallback: 'Some satellite tiles could not load; map tiles are filling the empty areas.',
      fromPlaceholder: 'e.g. Taksim Square, Istanbul',
      toPlaceholder: 'e.g. Kadikoy, Istanbul',
      swapLocations: 'Swap start and destination',
      typeHouse: 'House',
      typeRoad: 'Road',
      typeBuilding: 'Building',
      typeCity: 'City',
      typeDistrict: 'District',
      typePark: 'Park',
      typePlace: 'Place',
    },
  };

  const form = document.querySelector('#routeForm');
  const fromInput = document.querySelector('#fromInput');
  const toInput = document.querySelector('#toInput');
  const routeButton = document.querySelector('#routeButton');
  const swapButton = document.querySelector('#swapButton');
  const localeButton = document.querySelector('#localeButton');
  const status = document.querySelector('#status');
  const summary = document.querySelector('#routeSummary');
  const distanceValue = document.querySelector('#distanceValue');
  const durationValue = document.querySelector('#durationValue');
  const alternativesValue = document.querySelector('#alternativesValue');
  const streetMapButton = document.querySelector('#streetMapButton');
  const satelliteMapButton = document.querySelector('#satelliteMapButton');
  const mapBadgeText = document.querySelector('#mapBadgeText');

  const runtimeConfig = window.SIMPLEROUTE_CONFIG || {};
  const storedLocale = localStorage.getItem('simpleroute.locale');
  let locale = storedLocale === 'tr' || storedLocale === 'en'
    ? storedLocale
    : (runtimeConfig.defaultLocale === 'tr' ? 'tr' : 'en');
  let mapMode = localStorage.getItem('simpleroute.mapMode') || 'street';
  let routeLayer = null;
  let startMarker = null;
  let endMarker = null;
  let clickPoints = [];
  let satelliteErrorNoticeShown = false;

  const map = L.map('map', { zoomControl: true, preferCanvas: true }).setView([39.0, 35.0], 6);

  const streetLayer = L.tileLayer(runtimeConfig.tileUrl || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    keepBuffer: 2,
    updateWhenIdle: true,
    updateWhenZooming: false,
    attribution: runtimeConfig.attribution || '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
  }).addTo(map);

  const satelliteLayer = L.tileLayer(
    runtimeConfig.satelliteTileUrl || 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
    {
      maxNativeZoom: 19,
      maxZoom: 19,
      keepBuffer: 2,
      updateWhenIdle: true,
      updateWhenZooming: false,
      attribution: runtimeConfig.satelliteAttribution || 'Tiles &copy; Esri',
      // A transparent local data URI prevents the browser's broken-image tile
      // from covering the street layer underneath when satellite imagery fails.
      errorTileUrl: 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=',
    },
  );

  satelliteLayer.on('tileerror', (event) => {
    // Street tiles are permanently kept underneath the satellite layer.
    // Hiding only the failed satellite image reveals that already-loaded tile
    // instead of firing a second OSM request for every failed satellite tile.
    if (event?.tile) {
      event.tile.style.visibility = 'hidden';
    }
    if (!satelliteErrorNoticeShown && mapMode === 'satellite') {
      satelliteErrorNoticeShown = true;
      setStatus(t('satelliteFallback'), 'info');
      window.setTimeout(() => {
        if (status.textContent === t('satelliteFallback')) clearStatus();
      }, 4500);
    }
  });

  const autocompleteStates = [
    createAutocompleteState(fromInput, document.querySelector('#fromSuggestions')),
    createAutocompleteState(toInput, document.querySelector('#toSuggestions')),
  ];

  function t(key) {
    return translations[locale][key] ?? key;
  }

  function applyLocale() {
    document.documentElement.lang = locale;
    document.querySelectorAll('[data-i18n]').forEach((element) => {
      const key = element.dataset.i18n;
      element.innerHTML = t(key);
    });
    fromInput.placeholder = t('fromPlaceholder');
    toInput.placeholder = t('toPlaceholder');
    localeButton.textContent = locale === 'tr' ? 'EN' : 'TR';
    swapButton.title = t('swapLocations');
    swapButton.setAttribute('aria-label', t('swapLocations'));
    updateMapStyleUI();
  }

  function setStatus(message, type = 'info') {
    status.textContent = message;
    status.className = `status ${type}`;
  }

  function clearStatus() {
    status.textContent = '';
    status.className = 'status hidden';
  }

  function pointIcon(className) {
    return L.divIcon({
      className: 'map-marker-shell',
      html: `<span class="map-marker ${className}"></span>`,
      iconSize: [20, 20],
      iconAnchor: [10, 10],
    });
  }

  function drawResult(data, labels = {}) {
    if (routeLayer) map.removeLayer(routeLayer);
    if (startMarker) map.removeLayer(startMarker);
    if (endMarker) map.removeLayer(endMarker);

    const coordinates = data.route.geometry.coordinates.map(([lon, lat]) => [lat, lon]);
    routeLayer = L.polyline(coordinates, { weight: 6, opacity: 0.88 }).addTo(map);

    const fromLabel = labels.from || data.from.display_name;
    const toLabel = labels.to || data.to.display_name;

    startMarker = L.marker([data.from.lat, data.from.lon], { icon: pointIcon('start') })
      .bindPopup(`<strong>${t('start')}</strong><br>${escapeHtml(fromLabel)}`)
      .addTo(map);
    endMarker = L.marker([data.to.lat, data.to.lon], { icon: pointIcon('end') })
      .bindPopup(`<strong>${t('destination')}</strong><br>${escapeHtml(toLabel)}`)
      .addTo(map);

    map.fitBounds(routeLayer.getBounds(), { padding: [42, 42] });
    distanceValue.textContent = `${Number(data.route.distance_km).toLocaleString(locale === 'tr' ? 'tr-TR' : 'en-US')} km`;
    durationValue.textContent = `${data.route.duration_min} ${t('minute')}`;
    alternativesValue.textContent = String(data.route.alternatives_considered);
    summary.classList.remove('hidden');
  }

  function escapeHtml(value) {
    return String(value)
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  async function requestRoute(from, to, labels = {}) {
    routeButton.disabled = true;
    closeAllSuggestions();
    setStatus(t('loading'), 'loading');
    summary.classList.add('hidden');

    try {
      const response = await fetch('api/route.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ from, to }),
      });
      const data = await response.json();
      if (!response.ok || data.ok === false) {
        throw new Error(data.error || t('failed'));
      }

      drawResult(data, labels);
      clearStatus();
    } catch (error) {
      setStatus(error instanceof Error ? error.message : t('failed'), 'error');
    } finally {
      routeButton.disabled = false;
    }
  }

  function createAutocompleteState(input, dropdown) {
    const state = {
      input,
      dropdown,
      timer: null,
      controller: null,
      results: [],
      activeIndex: -1,
      selected: null,
    };

    input.addEventListener('input', () => {
      state.selected = null;
      state.activeIndex = -1;
      if (state.timer) window.clearTimeout(state.timer);
      if (state.controller) state.controller.abort();

      const query = input.value.trim();
      if (query.length < 3 || looksLikeCoordinates(query)) {
        closeSuggestions(state);
        return;
      }

      state.timer = window.setTimeout(() => searchSuggestions(state, query), 340);
    });

    input.addEventListener('keydown', (event) => handleSuggestionKeys(event, state));
    input.addEventListener('focus', () => {
      if (state.results.length > 0 && input.value.trim().length >= 3) openSuggestions(state);
    });
    input.addEventListener('blur', () => {
      window.setTimeout(() => closeSuggestions(state), 120);
    });

    return state;
  }

  async function searchSuggestions(state, query) {
    state.controller = new AbortController();
    try {
      const params = new URLSearchParams({ q: query, lang: locale, limit: '6' });
      const response = await fetch(`api/search.php?${params.toString()}`, {
        headers: { Accept: 'application/json' },
        signal: state.controller.signal,
      });
      const data = await response.json();
      if (!response.ok || data.ok === false) throw new Error(data.error || t('searchUnavailable'));

      let results = Array.isArray(data.results) ? data.results : [];
      if (data.degraded === true) {
        results = await searchPhotonDirect(params, state.controller.signal);
      }

      if (state.input.value.trim() !== query) return;
      state.results = results;
      state.activeIndex = -1;
      renderSuggestions(state);
    } catch (error) {
      if (error?.name === 'AbortError') return;
      state.results = [];
      state.dropdown.innerHTML = `<div class="suggestion-empty">${escapeHtml(t('searchUnavailable'))}</div>`;
      openSuggestions(state);
    }
  }

  async function searchPhotonDirect(params, signal) {
    const base = String(runtimeConfig.autocompletePublicUrl || 'https://photon.komoot.io').replace(/\/$/, '');
    const directParams = new URLSearchParams(params);
    directParams.set('lang', photonLanguage(locale));
    const response = await fetch(`${base}/api?${directParams.toString()}`, {
      headers: { Accept: 'application/json' },
      mode: 'cors',
      signal,
    });
    if (!response.ok) throw new Error(t('searchUnavailable'));

    const payload = await response.json();
    return normalizePhotonResults(payload, 6);
  }


  function photonLanguage(uiLocale) {
    return ['en', 'de', 'fr'].includes(String(uiLocale).toLowerCase())
      ? String(uiLocale).toLowerCase()
      : 'default';
  }

  function normalizePhotonResults(payload, limit) {
    const features = Array.isArray(payload?.features) ? payload.features : [];
    const results = [];

    for (const feature of features) {
      const coordinates = feature?.geometry?.coordinates;
      const properties = feature?.properties;
      if (!Array.isArray(coordinates) || coordinates.length < 2 || !properties) continue;

      const lon = Number(coordinates[0]);
      const lat = Number(coordinates[1]);
      if (!Number.isFinite(lat) || !Number.isFinite(lon)) continue;

      const label = buildPhotonLabel(properties);
      if (!label) continue;

      results.push({
        label,
        lat,
        lon,
        type: String(properties.type || properties.osm_value || 'place'),
      });
      if (results.length >= limit) break;
    }

    return results;
  }

  function buildPhotonLabel(properties) {
    const clean = (value) => String(value || '').trim();
    const street = clean(properties.street);
    const number = clean(properties.housenumber);
    const name = clean(properties.name);
    const postcode = clean(properties.postcode);
    const city = clean(properties.city || properties.town || properties.village || properties.district);
    const state = clean(properties.state);
    const country = clean(properties.country);

    let primary = `${street}${number ? ` ${number}` : ''}`.trim();
    if (!primary) {
      primary = name;
    } else if (name && name.toLocaleLowerCase() !== street.toLocaleLowerCase() && !primary.toLocaleLowerCase().includes(name.toLocaleLowerCase())) {
      primary = `${name}, ${primary}`;
    }

    return [...new Set([primary, postcode, city, state, country].filter(Boolean))].join(', ');
  }

  function suggestionIconClass(type) {
    const value = String(type || '').toLowerCase();
    if (value.includes('house') || value.includes('residential')) return 'fa-house';
    if (value.includes('road') || value.includes('street') || value.includes('highway')) return 'fa-road';
    if (value.includes('building') || value.includes('office') || value.includes('commercial')) return 'fa-building';
    if (value.includes('city') || value.includes('town') || value.includes('village') || value.includes('district')) return 'fa-city';
    if (value.includes('park') || value.includes('garden')) return 'fa-tree';
    return 'fa-location-dot';
  }

  function suggestionTypeLabel(type) {
    const value = String(type || '').toLowerCase();
    if (value.includes('house') || value.includes('residential')) return t('typeHouse');
    if (value.includes('road') || value.includes('street') || value.includes('highway')) return t('typeRoad');
    if (value.includes('building') || value.includes('office') || value.includes('commercial')) return t('typeBuilding');
    if (value.includes('district') || value.includes('locality') || value.includes('county') || value.includes('state')) return t('typeDistrict');
    if (value.includes('city') || value.includes('town') || value.includes('village')) return t('typeCity');
    if (value.includes('park') || value.includes('garden')) return t('typePark');
    return t('typePlace');
  }

  function renderSuggestions(state) {
    state.dropdown.innerHTML = '';
    if (state.results.length === 0) {
      state.dropdown.innerHTML = `<div class="suggestion-empty">${escapeHtml(t('noSuggestions'))}</div>`;
      openSuggestions(state);
      return;
    }

    state.results.forEach((result, index) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'suggestion-item';
      button.setAttribute('role', 'option');
      button.setAttribute('aria-selected', 'false');
      const iconClass = suggestionIconClass(result.type);
      button.innerHTML = `
        <span class="suggestion-pin" aria-hidden="true"><i class="fa-solid ${iconClass}"></i></span>
        <span class="suggestion-copy">
          <span class="suggestion-label">${escapeHtml(result.label)}</span>
          <span class="suggestion-type">${escapeHtml(suggestionTypeLabel(result.type))}</span>
        </span>`;
      button.addEventListener('mousedown', (event) => event.preventDefault());
      button.addEventListener('click', () => selectSuggestion(state, index));
      state.dropdown.appendChild(button);
    });

    openSuggestions(state);
  }

  function handleSuggestionKeys(event, state) {
    if (state.dropdown.classList.contains('hidden')) {
      if (event.key === 'ArrowDown' && state.results.length > 0) {
        openSuggestions(state);
        setActiveSuggestion(state, 0);
        event.preventDefault();
      }
      return;
    }

    if (event.key === 'ArrowDown') {
      setActiveSuggestion(state, Math.min(state.activeIndex + 1, state.results.length - 1));
      event.preventDefault();
    } else if (event.key === 'ArrowUp') {
      setActiveSuggestion(state, Math.max(state.activeIndex - 1, 0));
      event.preventDefault();
    } else if (event.key === 'Enter' && state.activeIndex >= 0) {
      selectSuggestion(state, state.activeIndex);
      event.preventDefault();
    } else if (event.key === 'Escape') {
      closeSuggestions(state);
      event.preventDefault();
    }
  }

  function setActiveSuggestion(state, index) {
    state.activeIndex = index;
    const items = [...state.dropdown.querySelectorAll('.suggestion-item')];
    items.forEach((item, itemIndex) => {
      const active = itemIndex === index;
      item.classList.toggle('active', active);
      item.setAttribute('aria-selected', active ? 'true' : 'false');
      if (active) item.scrollIntoView({ block: 'nearest' });
    });
  }

  function selectSuggestion(state, index) {
    const selected = state.results[index];
    if (!selected) return;
    state.selected = selected;
    state.input.value = selected.label;
    state.activeIndex = -1;
    closeSuggestions(state);
  }

  function openSuggestions(state) {
    state.dropdown.classList.remove('hidden');
    state.input.setAttribute('aria-expanded', 'true');
  }

  function closeSuggestions(state) {
    state.dropdown.classList.add('hidden');
    state.input.setAttribute('aria-expanded', 'false');
    state.activeIndex = -1;
  }

  function closeAllSuggestions() {
    autocompleteStates.forEach(closeSuggestions);
  }

  function looksLikeCoordinates(value) {
    return /^\s*-?\d+(?:\.\d+)?\s*[,;]\s*-?\d+(?:\.\d+)?\s*$/.test(value);
  }

  function stateRouteValue(state) {
    if (state.selected) return `${Number(state.selected.lat).toFixed(7)}, ${Number(state.selected.lon).toFixed(7)}`;
    return state.input.value.trim();
  }

  function stateDisplayLabel(state) {
    return state.selected?.label || state.input.value.trim();
  }

  function setMapMode(mode) {
    mapMode = mode === 'satellite' ? 'satellite' : 'street';
    localStorage.setItem('simpleroute.mapMode', mapMode);

    if (mapMode === 'satellite') {
      if (!map.hasLayer(satelliteLayer)) satelliteLayer.addTo(map);
    } else if (map.hasLayer(satelliteLayer)) {
      map.removeLayer(satelliteLayer);
    }

    updateMapStyleUI();
  }

  function updateMapStyleUI() {
    streetMapButton.classList.toggle('active', mapMode === 'street');
    satelliteMapButton.classList.toggle('active', mapMode === 'satellite');
    streetMapButton.setAttribute('aria-pressed', mapMode === 'street' ? 'true' : 'false');
    satelliteMapButton.setAttribute('aria-pressed', mapMode === 'satellite' ? 'true' : 'false');
    mapBadgeText.textContent = mapMode === 'satellite' ? t('satelliteBadge') : t('mapBadge');
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const fromState = autocompleteStates[0];
    const toState = autocompleteStates[1];
    const from = stateRouteValue(fromState);
    const to = stateRouteValue(toState);
    if (from && to) {
      requestRoute(from, to, { from: stateDisplayLabel(fromState), to: stateDisplayLabel(toState) });
    }
  });

  swapButton.addEventListener('click', () => {
    const fromState = autocompleteStates[0];
    const toState = autocompleteStates[1];
    const previousValue = fromInput.value;
    const previousSelected = fromState.selected;
    fromInput.value = toInput.value;
    toInput.value = previousValue;
    fromState.selected = toState.selected;
    toState.selected = previousSelected;
    closeAllSuggestions();
  });

  localeButton.addEventListener('click', () => {
    locale = locale === 'tr' ? 'en' : 'tr';
    localStorage.setItem('simpleroute.locale', locale);
    autocompleteStates.forEach((state) => {
      state.results = [];
      closeSuggestions(state);
    });
    applyLocale();
  });

  streetMapButton.addEventListener('click', () => setMapMode('street'));
  satelliteMapButton.addEventListener('click', () => setMapMode('satellite'));

  map.on('click', (event) => {
    closeAllSuggestions();
    clickPoints.push(event.latlng);
    if (clickPoints.length === 1) {
      autocompleteStates[0].selected = null;
      fromInput.value = `${event.latlng.lat.toFixed(6)}, ${event.latlng.lng.toFixed(6)}`;
      setStatus(t('clickStart'), 'info');
      return;
    }

    const destination = clickPoints[1];
    autocompleteStates[1].selected = null;
    toInput.value = `${destination.lat.toFixed(6)}, ${destination.lng.toFixed(6)}`;
    clickPoints = [];
    setStatus(t('clickEnd'), 'loading');
    requestRoute(fromInput.value, toInput.value, { from: fromInput.value, to: toInput.value });
  });

  document.addEventListener('click', (event) => {
    if (!event.target.closest('.autocomplete-wrap')) closeAllSuggestions();
  });

  applyLocale();
  setMapMode(mapMode);
})();
