(() => {
  const translations = {
    tr: {
      eyebrow: 'Rota planlayıcı',
      title: 'Rotayı, yolları ve geçiş ücretlerini planlayın.',
      subtitle: 'İki konum girerek mesafeyi, yol detaylarını, geçişleri ve mevcut ücretli geçişleri görün.',
      fromLabel: 'Başlangıç',
      toLabel: 'Varış',
      vehicleLabel: 'Araç',
      paymentLabel: 'Geçiş ödeme türü',
      vehicleCar: 'Otomobil / SUV',
      vehicleMotorcycle: 'Motosiklet',
      vehicleLcv: 'Hafif ticari',
      vehicleTruck: '2 akslı kamyon',
      vehicleBus: '2 akslı otobüs',
      paymentTag: 'Elektronik geçiş / etiket',
      paymentCash: 'Nakit',
      paymentPrepaid: 'Ön ödemeli kart',
      paymentCard: 'Kredi kartı',
      paymentPlate: 'Plakaya faturalama',
      findRoute: 'Rotayı bul',
      mapTip: 'Adres yazarken önerilerden seçim yapabilir veya haritaya iki kez tıklayabilirsiniz.',
      distance: 'Mesafe',
      duration: 'Tahmini süre',
      tollTotal: 'Toplam geçiş',
      tollPoints: 'Ücretli geçiş',
      alternatives: 'Karşılaştırılan rota',
      mapBadge: 'OpenStreetMap verisi',
      satelliteBadge: 'Uydu görüntüsü',
      streetMap: 'Harita',
      satelliteMap: 'Uydu',
      loading: 'Konumlar bulunuyor, rota ve yol detayları hesaplanıyor…',
      failed: 'Rota hesaplanamadı.',
      start: 'Başlangıç',
      destination: 'Varış',
      minute: 'dk',
      clickStart: 'Başlangıç noktası seçildi. Şimdi varış noktasını seçin.',
      clickEnd: 'Varış noktası seçildi. Rota hesaplanıyor…',
      noSuggestions: 'Eşleşen adres bulunamadı.',
      searchUnavailable: 'Adres önerileri şu anda alınamadı.',
      satelliteFallback: 'Bazı uydu kareleri yüklenemedi; altındaki harita görünümü gösteriliyor.',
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
      tollDetailsTitle: 'Ücretli yollar ve geçişler',
      roadDetailsTitle: 'Yollar ve geçiş yapıları',
      tollConfiguredNoTolls: 'Bu rota için ücretli geçiş bulunmadı.',
      tollNotConfigured: 'Canlı geçiş ücretleri için sunucu tarafında bir TollGuru API anahtarı tanımlayın.',
      tollUnavailable: 'Geçiş ücreti servisine şu anda ulaşılamıyor. Rota bilgileri kullanılmaya devam edebilir.',
      selectedPayment: 'Seçili ödeme',
      availableTotals: 'Mevcut toplamlar',
      facilityCost: 'Bu geçiş',
      tollRoad: 'Ücretli yol / tesis',
      noFacilityDetails: 'Toplam ücret mevcut ancak sağlayıcı bu rota için ayrı geçiş noktaları döndürmedi.',
      routeRoads: 'Ana yollar',
      structures: 'Köprü ve tüneller',
      waterCrossings: 'Feribot / su geçişleri',
      noStructures: 'Rota adımlarında köprü veya tünel adı algılanmadı.',
      noWaterCrossings: 'Rota adımlarında feribot veya su geçişi bulunmadı.',
      routeAlternatives: 'alternatif',
      tollEstimateNote: 'Ücretler araç, ödeme yöntemi, saat ve sağlayıcı verisine göre değişebilir.',
      provider: 'Sağlayıcı',
      payment_tag: 'Elektronik geçiş',
      payment_cash: 'Nakit',
      payment_prepaidCard: 'Ön ödemeli kart',
      payment_creditCard: 'Kredi kartı',
      payment_licensePlate: 'Plaka',
      bridge: 'Köprü',
      tunnel: 'Tünel',
      ferry: 'Feribot',
      km: 'km',
    },
    en: {
      eyebrow: 'Route planner',
      title: 'Plan the route, roads and tolls.',
      subtitle: 'Enter two places to see distance, road details, crossings and available toll charges.',
      fromLabel: 'Start',
      toLabel: 'Destination',
      vehicleLabel: 'Vehicle',
      paymentLabel: 'Toll payment',
      vehicleCar: 'Car / SUV',
      vehicleMotorcycle: 'Motorcycle',
      vehicleLcv: 'Light commercial',
      vehicleTruck: '2-axle truck',
      vehicleBus: '2-axle bus',
      paymentTag: 'Electronic pass / tag',
      paymentCash: 'Cash',
      paymentPrepaid: 'Prepaid card',
      paymentCard: 'Credit card',
      paymentPlate: 'Plate billing',
      findRoute: 'Find route',
      mapTip: 'Choose address suggestions as you type, or click the map twice to select both points.',
      distance: 'Distance',
      duration: 'Estimated time',
      tollTotal: 'Toll total',
      tollPoints: 'Toll points',
      alternatives: 'Routes compared',
      mapBadge: 'OpenStreetMap data',
      satelliteBadge: 'Satellite imagery',
      streetMap: 'Map',
      satelliteMap: 'Satellite',
      loading: 'Finding locations and calculating the route and road details…',
      failed: 'Could not calculate a route.',
      start: 'Start',
      destination: 'Destination',
      minute: 'min',
      clickStart: 'Start point selected. Now choose the destination.',
      clickEnd: 'Destination selected. Calculating route…',
      noSuggestions: 'No matching address found.',
      searchUnavailable: 'Address suggestions are temporarily unavailable.',
      satelliteFallback: 'Some satellite tiles could not load; the map layer underneath is being shown.',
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
      tollDetailsTitle: 'Tolls and paid roads',
      roadDetailsTitle: 'Roads and crossings',
      tollConfiguredNoTolls: 'No toll charge was found for this route.',
      tollNotConfigured: 'Configure a server-side TollGuru API key to enable live toll prices.',
      tollUnavailable: 'The toll service is currently unavailable. Route information can still be used.',
      selectedPayment: 'Selected payment',
      availableTotals: 'Available totals',
      facilityCost: 'This toll',
      tollRoad: 'Toll road / facility',
      noFacilityDetails: 'A total is available, but the provider did not return separate toll facilities for this route.',
      routeRoads: 'Main roads',
      structures: 'Bridges and tunnels',
      waterCrossings: 'Ferry / water crossings',
      noStructures: 'No named bridge or tunnel was detected in the route steps.',
      noWaterCrossings: 'No ferry or water crossing was found in the route steps.',
      routeAlternatives: 'alternatives',
      tollEstimateNote: 'Charges may vary by vehicle, payment method, time and provider data.',
      provider: 'Provider',
      payment_tag: 'Electronic pass',
      payment_cash: 'Cash',
      payment_prepaidCard: 'Prepaid card',
      payment_creditCard: 'Credit card',
      payment_licensePlate: 'Plate billing',
      bridge: 'Bridge',
      tunnel: 'Tunnel',
      ferry: 'Ferry',
      km: 'km',
    },
  };

  const form = document.querySelector('#routeForm');
  const fromInput = document.querySelector('#fromInput');
  const toInput = document.querySelector('#toInput');
  const vehicleSelect = document.querySelector('#vehicleSelect');
  const paymentSelect = document.querySelector('#paymentSelect');
  const routeButton = document.querySelector('#routeButton');
  const swapButton = document.querySelector('#swapButton');
  const localeButton = document.querySelector('#localeButton');
  const status = document.querySelector('#status');
  const summary = document.querySelector('#routeSummary');
  const routeDetails = document.querySelector('#routeDetails');
  const distanceValue = document.querySelector('#distanceValue');
  const durationValue = document.querySelector('#durationValue');
  const tollTotalValue = document.querySelector('#tollTotalValue');
  const tollPointsValue = document.querySelector('#tollPointsValue');
  const tollDetailsBody = document.querySelector('#tollDetailsBody');
  const tollDetailsMeta = document.querySelector('#tollDetailsMeta');
  const roadDetailsBody = document.querySelector('#roadDetailsBody');
  const roadDetailsMeta = document.querySelector('#roadDetailsMeta');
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
  let tollMarkers = [];
  let clickPoints = [];
  let satelliteErrorNoticeShown = false;
  let lastResult = null;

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
      errorTileUrl: 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=',
    },
  );

  satelliteLayer.on('tileerror', (event) => {
    if (event?.tile) event.tile.style.visibility = 'hidden';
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
    if (lastResult) renderRouteDetails(lastResult);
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

  function tollIcon() {
    return L.divIcon({
      className: 'toll-marker-shell',
      html: '<span class="toll-marker"><i class="fa-solid fa-coins"></i></span>',
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });
  }

  function clearTollMarkers() {
    tollMarkers.forEach((marker) => map.removeLayer(marker));
    tollMarkers = [];
  }

  function drawResult(data, labels = {}) {
    lastResult = data;
    if (routeLayer) map.removeLayer(routeLayer);
    if (startMarker) map.removeLayer(startMarker);
    if (endMarker) map.removeLayer(endMarker);
    clearTollMarkers();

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

    const facilities = Array.isArray(data?.tolls?.facilities) ? data.tolls.facilities : [];
    facilities.forEach((facility) => {
      if (!Number.isFinite(Number(facility.lat)) || !Number.isFinite(Number(facility.lon))) return;
      const cost = facilityCostText(facility, data.tolls.payment, data.tolls.currency);
      const marker = L.marker([Number(facility.lat), Number(facility.lon)], { icon: tollIcon(), keyboard: false })
        .bindPopup(`<strong>${escapeHtml(facility.name || t('tollRoad'))}</strong>${facility.road ? `<br>${escapeHtml(facility.road)}` : ''}${cost ? `<br>${escapeHtml(cost)}` : ''}`)
        .addTo(map);
      tollMarkers.push(marker);
    });

    map.fitBounds(routeLayer.getBounds(), { padding: [42, 42] });
    renderRouteDetails(data);
  }

  function renderRouteDetails(data) {
    distanceValue.textContent = `${formatNumber(data.route.distance_km)} km`;
    durationValue.textContent = `${data.route.duration_min} ${t('minute')}`;

    const tolls = data.tolls || {};
    if (tolls.status === 'ok' && tolls.has_tolls === false) {
      tollTotalValue.textContent = formatMoney(0, tolls.currency);
      tollPointsValue.textContent = '0';
    } else if (tolls.status === 'ok') {
      tollTotalValue.textContent = tolls.total == null ? '—' : formatMoney(tolls.total, tolls.currency);
      tollPointsValue.textContent = String(Array.isArray(tolls.facilities) ? tolls.facilities.length : 0);
    } else {
      tollTotalValue.textContent = '—';
      tollPointsValue.textContent = '—';
    }

    renderTolls(tolls);
    renderRoads(data.details || {}, data.route || {});
    summary.classList.remove('hidden');
    routeDetails.classList.remove('hidden');
  }

  function renderTolls(tolls) {
    const facilities = Array.isArray(tolls.facilities) ? tolls.facilities : [];
    tollDetailsMeta.textContent = tolls.status === 'ok'
      ? (tolls.has_tolls ? `${facilities.length}` : '0')
      : '';

    if (tolls.status === 'not_configured') {
      tollDetailsBody.innerHTML = `
        <div class="detail-notice">
          <i class="fa-solid fa-key" aria-hidden="true"></i>
          <div><strong>${escapeHtml(t('tollNotConfigured'))}</strong><span>config/local.php · SIMPLEROUTE_TOLLGURU_API_KEY</span></div>
        </div>`;
      return;
    }

    if (tolls.status !== 'ok') {
      tollDetailsBody.innerHTML = `
        <div class="detail-notice warning">
          <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
          <div><strong>${escapeHtml(t('tollUnavailable'))}</strong>${tolls.message ? `<span>${escapeHtml(tolls.message)}</span>` : ''}</div>
        </div>`;
      return;
    }

    if (tolls.has_tolls === false) {
      tollDetailsBody.innerHTML = `
        <div class="empty-detail"><i class="fa-solid fa-circle-check"></i><span>${escapeHtml(t('tollConfiguredNoTolls'))}</span></div>`;
      return;
    }

    const totals = Object.entries(tolls.available_totals || {})
      .map(([method, amount]) => `<span class="cost-chip${method === tolls.payment ? ' selected' : ''}"><small>${escapeHtml(paymentLabel(method))}</small><strong>${escapeHtml(formatMoney(amount, tolls.currency))}</strong></span>`)
      .join('');

    const facilityHtml = facilities.length
      ? facilities.map((facility) => {
          const facilityAmount = facility?.costs?.[tolls.payment];
          const fallback = firstAvailableCost(facility?.costs || {});
          const amount = facilityAmount ?? fallback?.amount ?? null;
          const method = facilityAmount != null ? tolls.payment : fallback?.method;
          const tags = Array.isArray(facility.tags) && facility.tags.length
            ? `<div class="facility-tags">${facility.tags.slice(0, 5).map((tag) => `<span>${escapeHtml(tag)}</span>`).join('')}</div>`
            : '';
          return `
            <article class="facility-row">
              <span class="facility-icon"><i class="fa-solid fa-coins"></i></span>
              <div class="facility-copy">
                <strong>${escapeHtml(facility.name || t('tollRoad'))}</strong>
                <span>${escapeHtml([facility.road, facility.state, facility.country].filter(Boolean).join(' · '))}</span>
                ${tags}
              </div>
              <div class="facility-price">
                <small>${method ? escapeHtml(paymentLabel(method)) : escapeHtml(t('facilityCost'))}</small>
                <strong>${amount == null ? '—' : escapeHtml(formatMoney(amount, facility.currency || tolls.currency))}</strong>
              </div>
            </article>`;
        }).join('')
      : `<div class="empty-detail"><i class="fa-solid fa-circle-info"></i><span>${escapeHtml(t('noFacilityDetails'))}</span></div>`;

    tollDetailsBody.innerHTML = `
      <div class="toll-total-box">
        <div><span>${escapeHtml(t('selectedPayment'))}</span><strong>${escapeHtml(tolls.total == null ? '—' : formatMoney(tolls.total, tolls.currency))}</strong></div>
        <small>${escapeHtml(t('tollEstimateNote'))}</small>
      </div>
      ${totals ? `<div class="cost-grid"><span class="section-kicker">${escapeHtml(t('availableTotals'))}</span><div class="cost-chips">${totals}</div></div>` : ''}
      <div class="facility-list">${facilityHtml}</div>`;
  }

  function renderRoads(details, route) {
    const roads = Array.isArray(details.roads) ? details.roads : [];
    const structures = Array.isArray(details.structures) ? details.structures : [];
    const water = Array.isArray(details.water_crossings) ? details.water_crossings : [];
    roadDetailsMeta.textContent = `${route.alternatives_considered || 1} ${t('routeAlternatives')}`;

    const roadsHtml = roads.length
      ? roads.map((road) => `
          <div class="road-row">
            <span class="road-icon"><i class="fa-solid fa-road"></i></span>
            <div><strong>${escapeHtml(road.name || road.ref || t('typeRoad'))}</strong>${road.ref && road.ref !== road.name ? `<span>${escapeHtml(road.ref)}</span>` : ''}</div>
            <b>${formatNumber(road.distance_km)} km</b>
          </div>`).join('')
      : '';

    const structuresHtml = structures.length
      ? structures.map((item) => featureRow(item)).join('')
      : `<div class="mini-empty">${escapeHtml(t('noStructures'))}</div>`;

    const waterHtml = water.length
      ? water.map((item) => featureRow(item)).join('')
      : `<div class="mini-empty">${escapeHtml(t('noWaterCrossings'))}</div>`;

    roadDetailsBody.innerHTML = `
      <div class="detail-section">
        <span class="section-kicker">${escapeHtml(t('routeRoads'))}</span>
        <div class="road-list">${roadsHtml}</div>
      </div>
      <div class="detail-section compact-section">
        <span class="section-kicker">${escapeHtml(t('structures'))}</span>
        <div class="feature-list">${structuresHtml}</div>
      </div>
      <div class="detail-section compact-section">
        <span class="section-kicker">${escapeHtml(t('waterCrossings'))}</span>
        <div class="feature-list">${waterHtml}</div>
      </div>`;
  }

  function featureRow(item) {
    const icon = item.type === 'ferry' ? 'fa-ferry' : (item.type === 'tunnel' ? 'fa-archway' : 'fa-bridge');
    return `
      <div class="feature-row">
        <span><i class="fa-solid ${icon}"></i></span>
        <div><strong>${escapeHtml(item.name || t(item.type))}</strong><small>${escapeHtml(t(item.type))}</small></div>
        <b>${formatNumber(item.distance_km)} km</b>
      </div>`;
  }

  function paymentLabel(method) {
    return t(`payment_${method}`);
  }

  function firstAvailableCost(costs) {
    for (const method of ['tag', 'prepaidCard', 'cash', 'licensePlate', 'creditCard']) {
      if (costs[method] != null) return { method, amount: costs[method] };
    }
    return null;
  }

  function facilityCostText(facility, selectedPayment, currency) {
    const direct = facility?.costs?.[selectedPayment];
    if (direct != null) return `${paymentLabel(selectedPayment)}: ${formatMoney(direct, facility.currency || currency)}`;
    const fallback = firstAvailableCost(facility?.costs || {});
    return fallback ? `${paymentLabel(fallback.method)}: ${formatMoney(fallback.amount, facility.currency || currency)}` : '';
  }

  function formatMoney(value, currency) {
    if (value == null || !Number.isFinite(Number(value))) return '—';
    const amount = Number(value);
    if (!currency) return formatNumber(amount);
    try {
      return new Intl.NumberFormat(locale === 'tr' ? 'tr-TR' : 'en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
      }).format(amount);
    } catch {
      return `${formatNumber(amount)} ${currency}`;
    }
  }

  function formatNumber(value) {
    return Number(value).toLocaleString(locale === 'tr' ? 'tr-TR' : 'en-US', { maximumFractionDigits: 2 });
  }

  function escapeHtml(value) {
    return String(value ?? '')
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
    routeDetails.classList.add('hidden');

    try {
      const response = await fetch('api/route.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          from,
          to,
          vehicle: vehicleSelect.value,
          payment: paymentSelect.value,
        }),
      });
      const data = await response.json();
      if (!response.ok || data.ok === false) throw new Error(data.error || t('failed'));

      drawResult(data, labels);
      clearStatus();
    } catch (error) {
      setStatus(error instanceof Error ? error.message : t('failed'), 'error');
    } finally {
      routeButton.disabled = false;
    }
  }

  function createAutocompleteState(input, dropdown) {
    const state = { input, dropdown, timer: null, controller: null, results: [], activeIndex: -1, selected: null };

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
    input.addEventListener('blur', () => window.setTimeout(() => closeSuggestions(state), 120));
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
      if (data.degraded === true) results = await searchPhotonDirect(params, state.controller.signal);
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
    return ['en', 'de', 'fr'].includes(String(uiLocale).toLowerCase()) ? String(uiLocale).toLowerCase() : 'default';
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
      results.push({ label, lat, lon, type: String(properties.type || properties.osm_value || 'place') });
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
    if (!primary) primary = name;
    else if (name && name.toLocaleLowerCase() !== street.toLocaleLowerCase() && !primary.toLocaleLowerCase().includes(name.toLocaleLowerCase())) primary = `${name}, ${primary}`;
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
    } else if (map.hasLayer(satelliteLayer)) map.removeLayer(satelliteLayer);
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
    if (from && to) requestRoute(from, to, { from: stateDisplayLabel(fromState), to: stateDisplayLabel(toState) });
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
