export const dynamic = 'force-static';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || 'http://localhost/mintatobbilay/api';
const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL || 'https://www.mintatobbiember.hu';

export default async function sitemap() {
  const staticPages = [
    { url: `${SITE_URL}/`,              lastModified: new Date(), changeFrequency: 'weekly',  priority: 1.0 },
    { url: `${SITE_URL}/hirek/`,        lastModified: new Date(), changeFrequency: 'weekly',  priority: 0.9 },
    { url: `${SITE_URL}/galeria/`,      lastModified: new Date(), changeFrequency: 'weekly',  priority: 0.8 },
    { url: `${SITE_URL}/programok/`,    lastModified: new Date(), changeFrequency: 'weekly',  priority: 0.8 },
    { url: `${SITE_URL}/rolunk/`,       lastModified: new Date(), changeFrequency: 'monthly', priority: 0.7 },
    { url: `${SITE_URL}/kapcsolat/`,    lastModified: new Date(), changeFrequency: 'monthly', priority: 0.7 },
    { url: `${SITE_URL}/beszamolok/`,   lastModified: new Date(), changeFrequency: 'monthly', priority: 0.6 },
    { url: `${SITE_URL}/horvath-zoli-naploja/`, lastModified: new Date(), changeFrequency: 'monthly', priority: 0.6 },
    { url: `${SITE_URL}/adatvedelmi-nyilatkozat/`, lastModified: new Date(), changeFrequency: 'yearly', priority: 0.3 },
    { url: `${SITE_URL}/impresszum/`,   lastModified: new Date(), changeFrequency: 'yearly',  priority: 0.3 },
  ];

  let newsPages = [];
  try {
    const res = await fetch(`${API_BASE}/news`);
    if (res.ok) {
      const news = await res.json();
      if (Array.isArray(news)) {
        newsPages = news.map(n => ({
          url: `${SITE_URL}/hirek/${n.slug}/`,
          lastModified: n.date_published ? new Date(n.date_published) : new Date(),
          changeFrequency: 'monthly',
          priority: 0.7,
        }));
      }
    }
  } catch {}

  let programPages = [];
  try {
    const res = await fetch(`${API_BASE}/programs`);
    if (res.ok) {
      const programs = await res.json();
      if (Array.isArray(programs)) {
        programPages = programs.map(p => ({
          url: `${SITE_URL}/programok/`,
          lastModified: p.date_start ? new Date(p.date_start) : new Date(),
          changeFrequency: 'weekly',
          priority: 0.8,
        }));
      }
    }
  } catch {}

  let reportPages = [];
  try {
    const res = await fetch(`${API_BASE}/reports`);
    if (res.ok) {
      const reports = await res.json();
      if (Array.isArray(reports)) {
        reportPages = reports.map(r => ({
          url: `${SITE_URL}/beszamolok/`,
          lastModified: new Date(),
          changeFrequency: 'yearly',
          priority: 0.5,
        }));
      }
    }
  } catch {}

  const uniqueUrls = new Map();
  [...staticPages, ...newsPages, ...(programPages.length ? [programPages[0]] : []), ...(reportPages.length ? [reportPages[0]] : [])].forEach(p => {
    if (!uniqueUrls.has(p.url)) uniqueUrls.set(p.url, p);
  });

  return [...uniqueUrls.values()];
}
