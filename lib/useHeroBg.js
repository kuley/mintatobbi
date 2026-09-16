'use client';

import { useEffect, useState } from 'react';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';

let settingsCache = null;
let settingsPromise = null;

function fetchSettings() {
  if (settingsCache) return Promise.resolve(settingsCache);
  if (settingsPromise) return settingsPromise;
  settingsPromise = fetch(`${API_BASE}/settings`)
    .then(r => r.ok ? r.json() : {})
    .then(s => { settingsCache = s; return s; })
    .catch(() => ({}));
  return settingsPromise;
}

export function useHeroBg(key) {
  const [bgUrl, setBgUrl] = useState(null);

  useEffect(() => {
    fetchSettings().then(s => {
      if (s[key]) {
        const url = s[key].startsWith('http') ? s[key] : (process.env.NEXT_PUBLIC_STATIC_BASE || '') + s[key];
        setBgUrl(url);
      }
    });
  }, [key]);

  return bgUrl;
}
