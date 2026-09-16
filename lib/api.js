const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

async function apiFetch(url) {
  const res = await fetch(`${API_BASE}${url}`, { cache: 'no-store' });
  if (!res.ok) throw new Error(`API hiba: ${res.status}`);
  return res.json();
}

export async function fetchPage(slug) {
  return apiFetch(`/pages/${slug}`);
}

export async function fetchSettings() {
  return apiFetch('/settings');
}

export async function fetchNav() {
  return apiFetch('/nav');
}

export async function fetchNews(limit) {
  const url = limit ? `/news?limit=${limit}` : '/news';
  return apiFetch(url);
}
