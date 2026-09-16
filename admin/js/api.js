// API kliens az admin felülethez
const API_BASE = '../api';

// Statikus fájlok base URL-je — automatikusan az aktuális domain alapján
const STATIC_BASE = window.location.hostname === 'localhost'
  ? 'http://localhost/mintatobbilay/public'
  : window.location.origin + '/public';

// CSRF token tárolása memóriában (nem localStorage — XSS ellen)
let _csrfToken = null;
function setCsrfToken(token) { _csrfToken = token; }

async function apiFetch(endpoint, options = {}) {
    const url = API_BASE + endpoint;
    const config = {
        credentials: 'include',
        headers: {},
        ...options,
    };
    if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
        config.headers['Content-Type'] = 'application/json';
        config.body = JSON.stringify(options.body);
    }
    // CSRF token küldése mutáló kéréseknél
    if (['POST', 'PUT', 'DELETE'].includes((options.method || 'GET').toUpperCase()) && _csrfToken) {
        config.headers['X-CSRF-Token'] = _csrfToken;
    }
    const res = await fetch(url, config);
    const data = await res.json();
    if (!res.ok) {
        throw new Error(data.error || 'Hiba történt');
    }
    return data;
}

// Gyors elérések
const api = {
    get: (url) => apiFetch(url),
    post: (url, body) => apiFetch(url, { method: 'POST', body }),
    put: (url, body) => apiFetch(url, { method: 'PUT', body }),
    delete: (url) => apiFetch(url, { method: 'DELETE' }),
    upload: async (url, formData) => {
        const res = await fetch(API_BASE + url, {
            method: 'POST',
            credentials: 'include',
            headers: _csrfToken ? { 'X-CSRF-Token': _csrfToken } : {},
            body: formData,
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Hiba');
        return data;
    },
};
