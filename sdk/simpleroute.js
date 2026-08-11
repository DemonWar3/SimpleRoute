export class SimpleRouteClient {
  constructor(baseUrl = window.location.origin) {
    this.baseUrl = baseUrl.replace(/\/$/, '');
  }

  async route(from, to, { vehicle = '2AxlesAuto', payment = 'tag' } = {}) {
    return this.#request('/api/route.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ from, to, vehicle, payment }),
    });
  }

  async geocode(query) {
    return this.#request(`/api/geocode.php?q=${encodeURIComponent(query)}`);
  }

  async search(query, { language = 'en', limit = 6 } = {}) {
    const params = new URLSearchParams({ q: query, lang: language, limit: String(limit) });
    return this.#request(`/api/search.php?${params.toString()}`);
  }

  async #request(path, options = {}) {
    const response = await fetch(`${this.baseUrl}${path}`, options);
    const data = await response.json();
    if (!response.ok || data.ok === false) {
      throw new Error(data.error || `Request failed with HTTP ${response.status}`);
    }
    return data;
  }
}
